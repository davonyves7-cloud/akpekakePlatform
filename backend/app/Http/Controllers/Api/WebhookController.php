<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChannelConnection;
use App\Models\Business;
use App\Models\Message;
use App\Models\Order;
use App\Models\WebhookEvent;
use App\Services\ConfirmationEngine;
use App\Services\OrderService;
use App\Support\Tenant;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    /** Vérification d'abonnement par Meta (GET). */
    public function verify(Request $r)
    {
        $token = config('services.whatsapp.verify_token');
        if ($token && $r->query('hub_mode') === 'subscribe' && hash_equals($token, (string) $r->query('hub_verify_token'))) {
            return response((string) $r->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
        }
        return response('Forbidden', 403);
    }

    /** Réception (POST). La signature HMAC-SHA256 est vérifiée sur le corps brut avant tout traitement. */
    public function receive(Request $r)
    {
        $secret = config('services.whatsapp.app_secret');
        $raw = $r->getContent();
        $sig = (string) $r->header('X-Hub-Signature-256');
        $valid = $secret && $sig && hash_equals('sha256='.hash_hmac('sha256', $raw, $secret), $sig);
        if (! $valid) {
            \App\Support\ActivityLogger::log('webhook.invalid_signature', null, ['provider' => 'whatsapp']);
            return response()->json(['message' => 'Signature invalide'], 403);
        }

        $payload = json_decode($raw, true) ?: [];
        $hash = hash('sha256', $raw);
        if (WebhookEvent::where('event_hash', $hash)->exists()) return response()->json(['ok' => true, 'duplicate' => true]); // idempotence
        $evt = WebhookEvent::create(['provider' => 'whatsapp', 'event_hash' => $hash, 'signature_valid' => true, 'payload' => $payload]);

        try {
            foreach ($payload['entry'] ?? [] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $v = $change['value'] ?? [];
                    $pnid = $v['metadata']['phone_number_id'] ?? null;
                    $conn = $pnid ? ChannelConnection::withoutGlobalScopes()->where('phone_number_id', $pnid)->first() : null;
                    $business = $conn ? Business::find($conn->business_id) : null;
                    if (! $business || $business->status !== 'active') continue;
                    $evt->update(['business_id' => $business->id]);
                    Tenant::run($business, function () use ($v) {
                        foreach ($v['messages'] ?? [] as $m) {
                            $text = $m['text']['body'] ?? ($m['interactive']['button_reply']['title'] ?? ($m['button']['text'] ?? ''));
                            $btn = $m['interactive']['button_reply']['id'] ?? null;
                            app(ConfirmationEngine::class)->handleIncoming('+'.($m['from'] ?? ''), $text, $m['id'] ?? null, $btn);
                        }
                        foreach ($v['statuses'] ?? [] as $s) {
                            $msg = Message::where('external_id', $s['id'] ?? '')->first();
                            if (! $msg) continue;
                            $map = ['sent' => 'sent', 'delivered' => 'delivered', 'read' => 'read', 'failed' => 'failed'];
                            if (isset($map[$s['status'] ?? ''])) {
                                $msg->update(['status' => $map[$s['status']], 'error' => $s['status'] === 'failed' ? json_encode($s['errors'] ?? []) : $msg->error]);
                                if (in_array($s['status'], ['delivered', 'read'], true) && $msg->step_key === 'confirm') {
                                    $o = Order::where('id', $msg->conversation?->order_id)->first();
                                    if ($o && $o->confirmation_status === 'message_sent') app(OrderService::class)->setConfirmation($o, 'awaiting_reply', null, 'Message délivré');
                                }
                            }
                        }
                    });
                }
            }
            $evt->update(['processed_at' => now()]);
        } catch (\Throwable $e) {
            $evt->update(['error' => $e->getMessage()]);
            report($e);
        }
        return response()->json(['ok' => true]); // Meta attend toujours un 200 rapide
    }
}
