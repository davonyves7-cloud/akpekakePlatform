<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\ClaimMessage;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Réclamations côté vendeur. Elles ne contiennent jamais les conversations privées avec les clients. */
class ClaimController extends Controller
{
    public const CATEGORIES = ['payment', 'whatsapp', 'subscription', 'technical', 'other'];

    public function index(Request $r)
    {
        $q = Claim::query()->withCount('messages')->latest('id');
        if ($s = $r->query('status')) $q->where('status', $s);
        return $q->paginate(20);
    }

    public function show(int $id) { return Claim::with('messages.user:id,name')->findOrFail($id); }

    public function store(Request $r)
    {
        $d = $r->validate(['category' => 'required|in:'.implode(',', self::CATEGORIES), 'subject' => 'required|string|max:190', 'body' => 'required|string|max:3000']);
        $claim = DB::transaction(function () use ($d, $r) {
            $c = Claim::create(['user_id' => $r->user()->id, 'category' => $d['category'], 'subject' => $d['subject']]);
            $c->update(['number' => 'REC-'.str_pad((string) $c->id, 5, '0', STR_PAD_LEFT)]);
            ClaimMessage::create(['claim_id' => $c->id, 'user_id' => $r->user()->id, 'author_role' => 'vendor', 'body' => $d['body']]);
            return $c;
        });
        ActivityLogger::log('claim.created', $claim);
        return response()->json($claim->load('messages.user:id,name'), 201);
    }

    public function reply(Request $r, int $id)
    {
        $d = $r->validate(['body' => 'required|string|max:3000']);
        $c = Claim::findOrFail($id);
        ClaimMessage::create(['claim_id' => $c->id, 'user_id' => $r->user()->id, 'author_role' => 'vendor', 'body' => $d['body']]);
        if ($c->status === 'resolved') $c->update(['status' => 'open', 'resolved_at' => null]); // une réponse rouvre la réclamation
        return $c->load('messages.user:id,name');
    }
}
