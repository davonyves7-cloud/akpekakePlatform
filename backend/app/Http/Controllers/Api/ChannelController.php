<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChannelConnection;
use App\Models\SocialChannel;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChannelController extends Controller
{
    public function index()
    {
        $conn = ChannelConnection::all()->keyBy('social_channel_id');
        return SocialChannel::orderBy('id')->get()->map(fn ($c) => [
            'key' => $c->key, 'name' => $c->name, 'supports_messaging' => $c->supports_messaging,
            'status' => $c->supports_messaging ? ($conn[$c->id]->status ?? 'disconnected') : 'not_available',
            'phone_number_id' => $conn[$c->id]->phone_number_id ?? null,
            'has_token' => (bool) ($conn[$c->id]->getRawOriginal('access_token') ?? false), // le jeton n'est jamais renvoyé
        ]);
    }

    public function updateWhatsapp(Request $r)
    {
        $d = $r->validate(['status' => ['required', Rule::in(['simulation', 'connected', 'disconnected'])], 'phone_number_id' => 'nullable|string|max:64',
            'waba_id' => 'nullable|string|max:64', 'access_token' => 'nullable|string|max:1000']);
        $ch = SocialChannel::where('key', 'whatsapp')->firstOrFail();
        $c = ChannelConnection::firstOrNew(['social_channel_id' => $ch->id]);
        if ($d['status'] === 'connected' && (empty($d['phone_number_id'] ?? $c->phone_number_id) || (empty($d['access_token'] ?? null) && ! $c->getRawOriginal('access_token')))) {
            return response()->json(['message' => 'Numéro (phone_number_id) et jeton d’accès requis pour passer en mode réel.'], 422);
        }
        $c->status = $d['status'];
        foreach (['phone_number_id', 'waba_id'] as $f) if (array_key_exists($f, $d)) $c->{$f} = $d[$f] ?: null;
        if (! empty($d['access_token'])) $c->access_token = $d['access_token']; // chiffré par le cast
        $c->save();
        ActivityLogger::log('channel.whatsapp.updated', $c, ['status' => $c->status]);
        return ['status' => $c->status, 'phone_number_id' => $c->phone_number_id, 'has_token' => (bool) $c->getRawOriginal('access_token')];
    }
}
