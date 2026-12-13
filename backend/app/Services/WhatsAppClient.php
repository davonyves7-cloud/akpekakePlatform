<?php

namespace App\Services;

use App\Models\ChannelConnection;
use App\Models\SocialChannel;
use Illuminate\Support\Facades\Http;

/**
 * Client officiel WhatsApp Business Cloud API (Meta). Aucune automatisation de WhatsApp Web.
 * Mode simulation : si la boutique n'a pas de connexion "connected", rien n'est envoyé et le résultat est marqué simulated.
 * Un message n'est jamais déclaré "sent" sans identifiant renvoyé par l'API.
 */
class WhatsAppClient
{
    public function connection(): ?ChannelConnection
    {
        $ch = SocialChannel::where('key', 'whatsapp')->first();
        return $ch ? ChannelConnection::where('social_channel_id', $ch->id)->first() : null;
    }

    /** @return array{ok:bool,simulated:bool,external_id:?string,error:?string} */
    public function sendText(string $toDigits, string $body, array $buttons = []): array
    {
        $c = $this->connection();
        if (! $c || $c->status !== 'connected' || ! $c->phone_number_id || ! $c->access_token) {
            return ['ok' => true, 'simulated' => true, 'external_id' => null, 'error' => null];
        }

        $payload = ['messaging_product' => 'whatsapp', 'to' => $toDigits];
        if ($buttons) {
            $payload += ['type' => 'interactive', 'interactive' => [
                'type' => 'button', 'body' => ['text' => $body],
                'action' => ['buttons' => array_map(fn ($b) => ['type' => 'reply', 'reply' => ['id' => $b['id'], 'title' => mb_substr($b['title'], 0, 20)]], array_slice($buttons, 0, 3))],
            ]];
        } else {
            $payload += ['type' => 'text', 'text' => ['body' => $body]];
        }
        return $this->post($c, $payload);
    }

    /** Modèle approuvé : obligatoire pour initier une conversation hors fenêtre de 24 h. */
    public function sendTemplate(string $toDigits, string $template, array $params = []): array
    {
        $c = $this->connection();
        if (! $c || $c->status !== 'connected' || ! $c->phone_number_id || ! $c->access_token) {
            return ['ok' => true, 'simulated' => true, 'external_id' => null, 'error' => null];
        }
        $payload = ['messaging_product' => 'whatsapp', 'to' => $toDigits, 'type' => 'template', 'template' => [
            'name' => $template, 'language' => ['code' => config('services.whatsapp.template_lang', 'fr')],
            'components' => $params ? [['type' => 'body', 'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], $params)]] : [],
        ]];
        return $this->post($c, $payload);
    }

    private function post(ChannelConnection $c, array $payload): array
    {
        try {
            $res = Http::withToken($c->access_token)->timeout(15)
                ->post(rtrim(config('services.whatsapp.graph_url'), '/')."/{$c->phone_number_id}/messages", $payload);
            if ($res->successful() && ($id = $res->json('messages.0.id'))) {
                return ['ok' => true, 'simulated' => false, 'external_id' => $id, 'error' => null];
            }
            return ['ok' => false, 'simulated' => false, 'external_id' => null, 'error' => 'API '.$res->status().' : '.($res->json('error.message') ?? $res->body())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'simulated' => false, 'external_id' => null, 'error' => 'Erreur réseau : '.$e->getMessage()];
        }
    }
}
