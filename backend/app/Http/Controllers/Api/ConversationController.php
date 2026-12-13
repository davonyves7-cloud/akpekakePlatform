<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfirmationSession;
use App\Models\Conversation;
use App\Services\Messenger;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index()
    {
        return Conversation::with(['customer:id,name', 'order:id,reference,confirmation_status'])->withCount('messages')->latest('last_message_at')->paginate(30);
    }

    public function show(int $id)
    {
        $c = Conversation::with(['customer:id,name', 'order:id,reference,confirmation_status'])->findOrFail($id);
        return ['conversation' => $c, 'messages' => $c->messages()->orderBy('id')->get(),
            'session' => ConfirmationSession::where('conversation_id', $c->id)->latest('id')->first()];
    }

    /** Message manuel du vendeur ; prend la main sur l'automatisation. */
    public function send(Request $r, int $id)
    {
        $d = $r->validate(['body' => 'required|string|max:1000']);
        $c = Conversation::findOrFail($id);
        ConfirmationSession::where('conversation_id', $c->id)->where('status', 'active')->update(['status' => 'manual']);
        return response()->json(app(Messenger::class)->send($c, $d['body'], 'manual'), 201);
    }

    public function takeOver(int $id)
    {
        $n = ConfirmationSession::where('conversation_id', Conversation::findOrFail($id)->id)->where('status', 'active')->update(['status' => 'manual', 'next_reminder_at' => null]);
        return ['stopped' => $n];
    }
}
