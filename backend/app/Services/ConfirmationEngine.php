<?php

namespace App\Services;

use App\Models\AutomationScenario;
use App\Models\ConfirmationSession;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Order;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Phone;
use App\Support\Tenant;
use Illuminate\Support\Str;

class ConfirmationEngine
{
    public const DEFAULT_STEPS = [
        'confirm' => "Bonjour {client}.\nVous avez commandé chez {boutique}.\nRécapitulatif :\n{produits}\nMontant total : {total} FCFA\n\nSouhaitez-vous confirmer cette commande ?",
        'district' => "Merci pour votre confirmation.\nVeuillez vérifier votre adresse de livraison.\nQuel est votre quartier ?",
        'landmark' => "Quel est le point de repère le plus proche de votre domicile ?\nExemple : pharmacie, école, station-service, marché, carrefour.",
        'availability' => "À quel moment serez-vous disponible pour recevoir votre commande ?",
        'done' => "Merci. Votre commande est maintenant confirmée.\nLa boutique organisera votre livraison.",
    ];
    private const ORDER = ['confirm', 'district', 'landmark', 'availability'];

    public function __construct(private Messenger $messenger, private OrderService $orders, private RiskAnalyzer $risk) {}

    public static function ensureScenario(): AutomationScenario
    {
        $defaults = ['reminder_delay_minutes' => 120, 'max_reminders' => 2, 'address_verification_enabled' => true,
            'availability_enabled' => true, 'reminders_enabled' => false];
        $s = AutomationScenario::firstOrCreate(['key' => 'confirmation'], ['name' => 'Confirmation de commande', 'is_active' => true,
            'config' => $defaults]);
        $config = $s->config ?? [];
        $changed = false;
        foreach ($defaults as $key => $value) {
            if (! array_key_exists($key, $config)) {
                $config[$key] = $value;
                $changed = true;
            }
        }
        if ($changed) {
            $s->config = $config;
            $s->save();
        }
        $pos = 1;
        foreach (self::DEFAULT_STEPS as $key => $tpl) {
            $s->steps()->firstOrCreate(['key' => $key], ['position' => $pos++, 'template' => $tpl]);
        }
        return $s;
    }

    private function scenario(): ?AutomationScenario
    {
        return AutomationScenario::with('steps')->where('key', 'confirmation')->first();
    }

    private function render(string $key, Order $o): string
    {
        $tpl = $this->scenario()?->steps->firstWhere('key', $key)?->template ?? self::DEFAULT_STEPS[$key];
        $lines = $o->items()->get()->map(fn ($i) => "• {$i->name} × {$i->quantity}")->implode("\n");
        return strtr($tpl, ['{client}' => $o->customer_name, '{boutique}' => Tenant::business()->name, '{produits}' => $lines,
            '{total}' => number_format($o->amount_due, 0, ',', ' ')]);
    }

    private function buttons(string $step): array
    {
        return match ($step) {
            'confirm' => [['id' => 'confirm', 'title' => 'Confirmer'], ['id' => 'modify', 'title' => 'Modifier'], ['id' => 'cancel', 'title' => 'Annuler']],
            'availability' => [['id' => 'morning', 'title' => 'Matin'], ['id' => 'afternoon', 'title' => 'Après-midi'], ['id' => 'evening', 'title' => 'Soir']],
            default => [],
        };
    }

    public function conversationFor(Order $o): Conversation
    {
        $c = Conversation::firstOrCreate(['contact_phone' => $o->customer_phone, 'channel' => 'whatsapp'], ['customer_id' => $o->customer_id]);
        $c->update(['order_id' => $o->id]);
        return $c;
    }

    public function start(Order $o, ?User $by = null): ConfirmationSession
    {
        $s = $this->scenario();
        if (! $s || ! $s->is_active) abort(422, 'Le scénario de confirmation est désactivé.');
        if (in_array($o->confirmation_status, ['confirmed', 'cancelled'], true)) abort(422, 'Commande déjà confirmée ou annulée.');
        if ($existing = ConfirmationSession::where('order_id', $o->id)->where('status', 'active')->first()) { // pas de doublon
            if (! $existing->last_step_sent) $this->sendStep($existing, 'confirm'); // 1er envoi avait échoué : on retente
            return $existing->fresh();
        }

        $conv = $this->conversationFor($o);
        $session = ConfirmationSession::create(['order_id' => $o->id, 'conversation_id' => $conv->id, 'step' => 'confirm']);
        $this->sendStep($session, 'confirm');
        return $session->fresh();
    }

    private function sendStep(ConfirmationSession $s, string $step, string $prefix = '', bool $reminder = false): bool
    {
        if (! $prefix && $s->last_step_sent === $step) return true; // dédoublonnage
        $o = Order::find($s->order_id);
        $body = $prefix.$this->render($step, $o);
        $tplName = config('services.whatsapp.confirmation_template');
        $template = ($step === 'confirm' && $tplName && ! $prefix)
            ? ['name' => $tplName, 'params' => [$o->customer_name, Tenant::business()->name, $o->amount_due]] : null;

        $msg = $this->messenger->send($s->conversation, $body, $step, $this->buttons($step), $template);
        ActivityLogger::log($reminder ? 'automation.reminder' : 'automation.message', $o, [
            'step' => $step,
            'result' => $msg->status,
            'simulated' => $msg->simulated,
        ]);
        if ($msg->status === 'failed') return false; // la session reste active, le vendeur est notifié, rien n'est affirmé

        $config = $this->scenario()?->config ?? [];
        $delay = (int) ($config['reminder_delay_minutes'] ?? 120);
        $nextReminder = ($config['reminders_enabled'] ?? false) ? now()->addMinutes($delay) : null;
        $s->update(['step' => $step, 'last_step_sent' => $step, 'next_reminder_at' => $nextReminder]);
        if ($step === 'confirm' && $o->confirmation_status === 'pending') {
            $this->orders->setConfirmation($o, 'message_sent', null, $msg->simulated ? 'Message simulé (WhatsApp non connecté)' : 'Message envoyé');
        }
        return true;
    }

    private function logResponse(Order $o, string $step, string $result): void
    {
        ActivityLogger::log('automation.response', $o, ['step' => $step, 'result' => $result]);
    }

    private function continueAfterConfirmation(ConfirmationSession $s, Order $o): void
    {
        $config = $this->scenario()?->config ?? [];
        if ($config['address_verification_enabled'] ?? true) {
            $this->sendStep($s, 'district');
        } elseif ($config['availability_enabled'] ?? true) {
            $this->sendStep($s, 'availability');
        } else {
            $this->complete($s, $o);
        }
    }

    private function complete(ConfirmationSession $s, Order $o): void
    {
        $this->orders->setConfirmation($o, 'confirmed', null, 'Confirmée par le client');
        $s->update(['status' => 'completed', 'completed_at' => now(), 'next_reminder_at' => null]);
        $this->risk->apply($o->fresh());
        $this->messenger->send($s->conversation, $this->render('done', $o), 'done');
        $this->logResponse($o, $s->step, 'confirmed_by_customer');
        Notifier::push('order_confirmed', "Commande confirmée : {$o->reference}", "{$o->customer_name} a confirmé sa commande.");
    }

    private function norm(string $t): string { return Str::of(Str::ascii(mb_strtolower(trim($t))))->replaceMatches('/[^a-z0-9 \-]/', '')->toString(); }

    /** Traite une réponse client entrante (webhook). Le contexte Tenant doit être défini. */
    public function handleIncoming(string $phone, string $text, ?string $externalId = null, ?string $buttonId = null): void
    {
        $phone = Phone::normalize($phone);
        if ($externalId && Message::where('external_id', $externalId)->exists()) return; // doublon webhook
        $conv = Conversation::firstOrCreate(['contact_phone' => $phone, 'channel' => 'whatsapp'],
            ['customer_id' => Customer::where('phone', $phone)->value('id')]);
        Message::create(['conversation_id' => $conv->id, 'direction' => 'in', 'body' => $text, 'status' => 'received', 'external_id' => $externalId, 'sent_at' => now()]);
        $conv->update(['last_message_at' => now()]);

        $s = ConfirmationSession::where('conversation_id', $conv->id)->where('status', 'active')->latest('id')->first();
        if (! $s) return;
        if (! $this->scenario()?->is_active) return;
        $o = Order::find($s->order_id);
        $in = $buttonId ?: $this->norm($text);
        $step = $s->step;

        if ($step === 'confirm') {
            if (in_array($in, ['confirm', 'confirmer', 'oui', 'ok', 'yes'], true)) {
                $this->logResponse($o, $step, 'confirmation_received');
                $this->continueAfterConfirmation($s, $o);
                return;
            }
            if (in_array($in, ['modify', 'modifier'], true)) {
                $o->increment('change_count');
                $s->update(['status' => 'manual']);
                $this->orders->setConfirmation($o, 'to_verify', null, 'Le client demande une modification');
                $this->risk->apply($o->fresh());
                $this->logResponse($o, $step, 'modification_requested');
                Notifier::push('order_change_requested', "Modification demandée : {$o->reference}", "{$o->customer_name} souhaite modifier sa commande.");
                $this->messenger->send($conv, "Bien reçu. La boutique va vous contacter pour modifier votre commande.", 'ack');
                return;
            }
            if (in_array($in, ['cancel', 'annuler', 'non'], true)) {
                $this->orders->cancel($o, null, 'Annulée par le client');
                $this->logResponse($o, $step, 'cancelled_by_customer');
                Notifier::push('order_cancelled', "Commande annulée : {$o->reference}", "{$o->customer_name} a annulé sa commande.");
                $this->messenger->send($conv, "Votre commande est annulée. Merci.", 'ack');
                return;
            }
            $this->logResponse($o, $step, 'unrecognized_response');
            $this->sendStep($s, 'confirm', 'Merci de répondre par Confirmer, Modifier ou Annuler.'."\n\n");
            return;
        }

        if ($step === 'district' || $step === 'landmark') {
            if (! ($this->scenario()?->config['address_verification_enabled'] ?? true)) {
                $this->logResponse($o, $step, 'address_verification_skipped');
                if ($this->scenario()?->config['availability_enabled'] ?? true) $this->sendStep($s, 'availability');
                else $this->complete($s, $o);
                return;
            }
            $val = trim(mb_substr($text, 0, 120));
            if (mb_strlen($val) < 2) {
                $this->logResponse($o, $step, 'invalid_address_response');
                $this->sendStep($s, $step, "Je n’ai pas compris.\n");
                return;
            }
            $col = $step === 'district' ? 'district' : 'landmark';
            $o->update([$col => $val]);
            $o->customer?->update([$col => $val]);
            $this->logResponse($o, $step, $step === 'district' ? 'district_saved' : 'landmark_saved');
            if ($step === 'district') {
                $this->sendStep($s, 'landmark');
            } elseif ($this->scenario()?->config['availability_enabled'] ?? true) {
                $this->sendStep($s, 'availability');
            } else {
                $this->complete($s, $o);
            }
            return;
        }

        if ($step === 'availability') {
            if (! ($this->scenario()?->config['availability_enabled'] ?? true)) {
                $this->logResponse($o, $step, 'availability_skipped');
                $this->complete($s, $o);
                return;
            }
            $map = ['morning' => 'morning', 'matin' => 'morning', 'afternoon' => 'afternoon', 'apres-midi' => 'afternoon', 'apres midi' => 'afternoon',
                'evening' => 'evening', 'soir' => 'evening', 'other' => 'other', 'autre' => 'other', 'autre moment' => 'other'];
            if (! isset($map[$in])) {
                $this->logResponse($o, $step, 'invalid_availability_response');
                $this->sendStep($s, 'availability', "Choisissez Matin, Après-midi, Soir ou Autre.\n\n");
                return;
            }
            $o->update(['availability' => $map[$in]]);
            $this->logResponse($o, $step, 'availability_saved');
            $this->complete($s, $o);
        }
    }

    /** Relances : appelé par la commande planifiée pour toutes les boutiques actives. */
    public function runReminders(): int
    {
        $n = 0;
        $due = ConfirmationSession::withoutGlobalScopes()->where('status', 'active')->whereNotNull('next_reminder_at')->where('next_reminder_at', '<=', now())->get();
        foreach ($due as $s) {
            $business = \App\Models\Business::find($s->business_id);
            if (! $business || $business->status !== 'active') continue;
            Tenant::run($business, function () use ($s, &$n) {
                $s = ConfirmationSession::find($s->id);
                $o = Order::find($s->order_id);
                if (! $s || $s->status !== 'active' || in_array($o->confirmation_status, ['confirmed', 'cancelled'], true)) {
                    $s?->update(['status' => 'cancelled', 'next_reminder_at' => null]);
                    return;
                }
                $sc = $this->scenario();
                $max = (int) ($sc?->config['max_reminders'] ?? 2);
                if (! $sc || ! $sc->is_active || ! ($sc->config['reminders_enabled'] ?? false)) {
                    $s->update(['next_reminder_at' => null]);
                    return;
                }
                if ($s->reminders_sent < $max) {
                    if ($this->sendStep($s->load('conversation'), $s->step, "Rappel : ", true)) {
                        $s->increment('reminders_sent');
                        $n++;
                    }
                    else { $s->update(['next_reminder_at' => now()->addMinutes(30)]); }
                } else {
                    $s->update(['status' => 'expired', 'next_reminder_at' => null]);
                    $this->orders->setConfirmation($o, 'expired', null, 'Aucune réponse après les relances');
                    $this->risk->apply($o->fresh());
                    Notifier::push('order_expired', "Sans réponse : {$o->reference}", "{$o->customer_name} n’a pas répondu. Contactez-le manuellement.");
                }
            });
        }
        return $n;
    }
}
