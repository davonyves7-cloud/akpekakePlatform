<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;

class NotificationController extends Controller
{
    public function index()
    {
        return ['unread' => AppNotification::whereNull('read_at')->count(), 'data' => AppNotification::latest('id')->limit(50)->get()];
    }

    public function read(?int $id = null)
    {
        $q = AppNotification::whereNull('read_at');
        if ($id) $q->where('id', $id);
        $q->update(['read_at' => now()]);
        return response()->noContent();
    }
}
