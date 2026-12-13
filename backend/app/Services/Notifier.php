<?php

namespace App\Services;

use App\Models\AppNotification;

class Notifier
{
    public static function push(string $type, string $title, ?string $body = null): void
    {
        AppNotification::create(['type' => $type, 'title' => $title, 'body' => $body]);
    }
}
