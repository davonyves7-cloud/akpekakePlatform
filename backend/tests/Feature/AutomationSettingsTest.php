<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ConfirmationSession;
use App\Models\Message;
use App\Models\Order;
use App\Services\ConfirmationEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTenants;
use Tests\TestCase;

class AutomationSettingsTest extends TestCase
{
    use RefreshDatabase, CreatesTenants;

    protected function setUp(): void { parent::setUp(); $this->seedReference(); }

    private function scenarioId(string $token): int
    {
        return $this->as($token)->getJson('/api/v1/automations')->assertOk()->json('0.id');
    }

    public function test_reminders_are_opt_in_by_default(): void
    {
        [, , $token] = $this->makeShop();

        $this->as($token)->getJson('/api/v1/automations')
            ->assertOk()
            ->assertJsonPath('0.config.reminders_enabled', false);
    }

    public function test_optional_confirmation_steps_can_be_disabled_after_explicit_confirmation(): void
    {
        [, $business, $token] = $this->makeShop();
        $scenarioId = $this->scenarioId($token);
        $this->as($token)->putJson("/api/v1/automations/$scenarioId", ['config' => [
            'address_verification_enabled' => false,
            'availability_enabled' => false,
        ]])->assertOk();

        $orderId = $this->as($token)->postJson('/api/v1/orders', $this->orderPayload(['start_confirmation' => true]))
            ->assertCreated()->json('id');
        $this->inShop($business, fn () => app(ConfirmationEngine::class)->handleIncoming('+22890123456', 'Confirmer'));

        $this->assertSame('confirmed', $this->inShop($business, fn () => Order::find($orderId)->confirmation_status));
        $this->assertSame(['confirm', 'done'], $this->inShop($business, fn () => Message::orderBy('id')->pluck('step_key')->all()));
        $this->assertSame('completed', $this->inShop($business, fn () => ConfirmationSession::first()->status));
    }

    public function test_disabled_reminders_do_not_send_or_expire_a_waiting_order(): void
    {
        [, $business, $token] = $this->makeShop();
        $scenarioId = $this->scenarioId($token);
        $this->as($token)->putJson("/api/v1/automations/$scenarioId", ['config' => ['reminders_enabled' => false]])->assertOk();
        $orderId = $this->as($token)->postJson('/api/v1/orders', $this->orderPayload(['start_confirmation' => true]))
            ->assertCreated()->json('id');
        $this->inShop($business, fn () => ConfirmationSession::query()->update(['next_reminder_at' => now()->subMinute()]));

        $sent = $this->inShop($business, fn () => app(ConfirmationEngine::class)->runReminders());

        $this->assertSame(0, $sent);
        $this->assertSame('message_sent', $this->inShop($business, fn () => Order::find($orderId)->confirmation_status));
        $this->assertNull($this->inShop($business, fn () => ConfirmationSession::first()->next_reminder_at));
        $history = $this->as($token)->getJson('/api/v1/automations/history')->assertOk()->json();
        $this->assertContains('automation.message', array_column($history, 'action'));
        $this->assertContains('automation.updated', array_column($history, 'action'));
    }

    public function test_disabling_confirmation_stops_an_active_session_from_sending_more_steps(): void
    {
        [, $business, $token] = $this->makeShop();
        $scenarioId = $this->scenarioId($token);
        $orderId = $this->as($token)->postJson('/api/v1/orders', $this->orderPayload(['start_confirmation' => true]))
            ->assertCreated()->json('id');
        $this->as($token)->putJson("/api/v1/automations/$scenarioId", ['is_active' => false])->assertOk();

        $this->inShop($business, fn () => app(ConfirmationEngine::class)->handleIncoming('+22890123456', 'Confirmer'));

        $this->assertSame('message_sent', $this->inShop($business, fn () => Order::find($orderId)->confirmation_status));
        $this->assertSame(1, $this->inShop($business, fn () => Message::where('direction', 'out')->count()));
        $this->assertSame('active', $this->inShop($business, fn () => ConfirmationSession::first()->status));
    }

    public function test_automation_history_is_scoped_to_the_current_business(): void
    {
        [, , $firstToken] = $this->makeShop();
        [, , $secondToken] = $this->makeShop();
        $scenarioId = $this->scenarioId($firstToken);
        $this->as($firstToken)->putJson("/api/v1/automations/$scenarioId", ['is_active' => false])->assertOk();

        $firstHistory = $this->as($firstToken)->getJson('/api/v1/automations/history')->assertOk()->json();
        $secondHistory = $this->as($secondToken)->getJson('/api/v1/automations/history')->assertOk()->json();
        $this->assertCount(1, $firstHistory);
        $this->assertCount(0, $secondHistory);
        $this->assertSame(1, ActivityLog::where('action', 'automation.updated')->count());
    }
}
