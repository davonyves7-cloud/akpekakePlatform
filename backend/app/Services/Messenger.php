<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;

/** Envoi + enregistrement. Statut "sent" uniquement si l'API a renvoyé un identifiant ; "simulated" sinon ; "failed" en cas d'erreur. */
class Messenger
{
    public function __construct(private WhatsAppClient $wa) {}

    public function send(Conversation $conv, string $body, ?string $step = null, array $buttons = [], ?array $template = null): Message
    {
        $to = preg_replace('/\D+/', '', $conv->contact_phone);
        $res = $template
            ? $this->wa->sendTemplate($to, $template['name'], $template['params'] ?? [])
            : $this->wa->sendText($to, $body, $buttons);

        $status = ! $res['ok'] ? 'failed' : ($res['simulated'] ? 'simulated' : 'sent');
        $msg = Message::create([
            'conversation_id' => $conv->id, 'direction' => 'out', 'body' => $body, 'status' => $status,
            'external_id' => $res['external_id'], 'error' => $res['error'], 'simulated' => $res['simulated'],
            'step_key' => $step, 'sent_at' => $res['ok'] ? now() : null,
        ]);
        $conv->update(['last_message_at' => now()]);
        if ($status === 'failed') {
            Notifier::push('message_failed', 'Message non distribué', "Échec d'envoi vers {$conv->contact_phone} : {$res['error']}");
        }
        return $msg;
    }
}
