<?php

namespace App\Support;

use App\Models\ActivityLog;

class ActivityLogger
{
    public static function log(string $action, $subject = null, array $meta = [], $user = null): void
    {
        $req = request();
        $user ??= $req?->user();
        ActivityLog::create([
            'business_id' => Tenant::id() ?? ($subject->business_id ?? null),
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject->id ?? null,
            'ip' => $req?->ip(),
            'meta' => $meta ?: null,
        ]);
    }
}
