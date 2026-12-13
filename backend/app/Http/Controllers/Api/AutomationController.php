<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AutomationScenario;
use App\Models\ConfirmationSession;
use App\Services\ConfirmationEngine;
use App\Support\ActivityLogger;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AutomationController extends Controller
{
    public function index()
    {
        ConfirmationEngine::ensureScenario();
        return AutomationScenario::with('steps')->get();
    }

    public function history()
    {
        return ActivityLog::query()
            ->where('business_id', Tenant::id())
            ->where('action', 'like', 'automation.%')
            ->with('user:id,name')
            ->latest('id')
            ->limit(50)
            ->get(['id', 'user_id', 'action', 'subject_type', 'subject_id', 'meta', 'created_at']);
    }

    public function update(Request $r, int $id)
    {
        $s = AutomationScenario::findOrFail($id);
        $d = $r->validate(['is_active' => 'sometimes|boolean', 'config.reminder_delay_minutes' => 'sometimes|integer|min:5|max:10080',
            'config.max_reminders' => 'sometimes|integer|min:0|max:5', 'config.address_verification_enabled' => 'sometimes|boolean',
            'config.availability_enabled' => 'sometimes|boolean', 'config.reminders_enabled' => 'sometimes|boolean',
            'steps' => 'sometimes|array', 'steps.*.key' => 'required_with:steps|string',
            'steps.*.template' => 'required_with:steps|string|max:1500']);
        DB::transaction(function () use ($d, $s) {
            if (isset($d['is_active'])) $s->is_active = $d['is_active'];
            if (isset($d['config'])) $s->config = array_merge($s->config ?? [], $d['config']);
            $s->save();
            foreach ($d['steps'] ?? [] as $st) $s->steps()->where('key', $st['key'])->update(['template' => $st['template']]);

            $configChanged = $d['config'] ?? [];
            $delayChanged = array_key_exists('reminder_delay_minutes', $configChanged);
            if (array_key_exists('is_active', $d)
                || array_key_exists('reminders_enabled', $configChanged)
                || $delayChanged) {
                $enabled = (bool) ($s->config['reminders_enabled'] ?? false) && $s->is_active;
                $sessions = ConfirmationSession::where('status', 'active');
                if ($enabled) {
                    if ($delayChanged) {
                        $sessions->update([
                            'next_reminder_at' => now()->addMinutes((int) ($s->config['reminder_delay_minutes'] ?? 120)),
                        ]);
                    } else {
                        $sessions->whereNull('next_reminder_at')->update([
                            'next_reminder_at' => now()->addMinutes((int) ($s->config['reminder_delay_minutes'] ?? 120)),
                        ]);
                    }
                } else {
                    $sessions->update(['next_reminder_at' => null]);
                }
            }
        });
        ActivityLogger::log('automation.updated', $s, ['fields' => array_keys($d)]);
        return $s->fresh('steps');
    }
}
