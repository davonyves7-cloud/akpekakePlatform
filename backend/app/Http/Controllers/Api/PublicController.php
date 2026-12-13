<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function plans() { return SubscriptionPlan::where('is_active', true)->orderBy('position')->get(); }

    public function contact(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email', 'message' => 'required|string|max:3000']);
        \App\Models\ContactMessage::create($d + ['ip' => $r->ip()]);
        ActivityLogger::log('public.contact');
        return response()->json(['message' => 'Message reçu. Nous vous répondrons rapidement.'], 201);
    }
}
