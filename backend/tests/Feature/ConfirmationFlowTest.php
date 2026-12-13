<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\ConfirmationSession;
use App\Models\Message;
use App\Models\Order;
use App\Services\ConfirmationEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesTenants;
use Tests\TestCase;

class ConfirmationFlowTest extends TestCase
{
    use RefreshDatabase, CreatesTenants;

    protected function setUp(): void { parent::setUp(); $this->seedReference(); }

    private function startedOrder(string $token, $b): int
    {
        return $this->as($token)->postJson('/api/v1/orders', $this->orderPayload(['start_confirmation' => true]))->assertCreated()->json('id');
    }

    private function say($b, string $text, ?string $btn = null): void
    {
        $this->inShop($b, fn () => app(ConfirmationEngine::class)->handleIncoming('+22890123456', $text, null, $btn));
    }

    private function orderConfirmationStatus($b, int $id): string
    {
        return $this->inShop($b, fn () => Order::find($id)->confirmation_status);
    }

    public function test_scenario1_client_confirms_step_by_step_and_is_confirmed_only_at_the_end(): void
    {
        [, $b, $t] = $this->makeShop();
        $id = $this->startedOrder($t, $b);
        $this->assertSame('message_sent', $this->orderConfirmationStatus($b, $id));
        $this->assertTrue($this->inShop($b, fn () => Message::where('direction', 'out')->first()->simulated)); // jamais "sent" en simulation

        $this->say($b, 'Confirmer');
        $this->assertNotSame('confirmed', $this->orderConfirmationStatus($b, $id));
        $this->say($b, 'Tokoin');
        $this->assertNotSame('confirmed', $this->orderConfirmationStatus($b, $id));
        $this->say($b, 'Près de la pharmacie');
        $this->assertNotSame('confirmed', $this->orderConfirmationStatus($b, $id));
        $this->say($b, 'Soir');

        $this->assertSame('confirmed', $this->orderConfirmationStatus($b, $id));
        $o = $this->inShop($b, fn () => Order::find($id));
        $this->assertSame('Tokoin', $o->district);
        $this->assertSame('evening', $o->availability);
        $this->assertSame(0, $this->inShop($b, fn () => app(ConfirmationEngine::class)->runReminders())); // relances stoppées
    }

    public function test_scenario2_no_reply_sends_limited_reminders_then_expires_never_confirmed(): void
    {
        [, $b, $t] = $this->makeShop();
        $id = $this->startedOrder($t, $b);
        $scenarioId = $this->as($t)->getJson('/api/v1/automations')->assertOk()->json('0.id');
        $this->as($t)->putJson("/api/v1/automations/$scenarioId", ['config' => ['reminders_enabled' => true]])->assertOk();
        $sent = 0;
        for ($i = 0; $i < 5; $i++) {
            $this->inShop($b, fn () => ConfirmationSession::query()->update(['next_reminder_at' => now()->subMinute()]));
            $sent += $this->inShop($b, fn () => app(ConfirmationEngine::class)->runReminders());
        }
        $this->assertSame(2, $sent); // max_reminders par défaut
        $this->assertSame('expired', $this->orderConfirmationStatus($b, $id));
        $this->assertNotSame('confirmed', $this->orderConfirmationStatus($b, $id));
    }

    public function test_scenario3_client_asks_for_modification(): void
    {
        [, $b, $t] = $this->makeShop();
        $id = $this->startedOrder($t, $b);
        $this->say($b, 'Modifier');
        $this->assertSame('to_verify', $this->orderConfirmationStatus($b, $id));
        $this->assertSame('manual', $this->inShop($b, fn () => ConfirmationSession::first()->status));
    }

    public function test_scenario4_client_cancels_and_reminders_stop(): void
    {
        [, $b, $t] = $this->makeShop();
        $id = $this->startedOrder($t, $b);
        $this->say($b, 'Annuler');
        $this->assertSame('cancelled', $this->orderConfirmationStatus($b, $id));
        $this->inShop($b, fn () => ConfirmationSession::query()->update(['next_reminder_at' => now()->subMinute()]));
        $this->assertSame(0, $this->inShop($b, fn () => app(ConfirmationEngine::class)->runReminders()));
    }

    public function test_scenario9_whatsapp_send_failure_is_recorded_and_not_claimed_as_sent(): void
    {
        [, $b, $t] = $this->makeShop();
        $this->inShop($b, fn () => ChannelConnection::first()->update(['status' => 'connected', 'phone_number_id' => 'PNID', 'access_token' => 'tok']));
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'boom']], 500)]);
        $id = $this->startedOrder($t, $b);
        $this->assertSame('pending', $this->orderConfirmationStatus($b, $id)); // pas "message_sent"
        $m = $this->inShop($b, fn () => Message::first());
        $this->assertSame('failed', $m->status);
        $this->assertNull($m->sent_at);
    }

    public function test_real_mode_marks_sent_only_with_api_message_id(): void
    {
        [, $b, $t] = $this->makeShop();
        $this->inShop($b, fn () => ChannelConnection::first()->update(['status' => 'connected', 'phone_number_id' => 'PNID', 'access_token' => 'tok']));
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.ABC']]], 200)]);
        $this->startedOrder($t, $b);
        $m = $this->inShop($b, fn () => Message::first());
        $this->assertSame('sent', $m->status);
        $this->assertSame('wamid.ABC', $m->external_id);
    }

    public function test_duplicate_start_does_not_create_two_sessions(): void
    {
        [, $b, $t] = $this->makeShop();
        $id = $this->startedOrder($t, $b);
        $this->as($t)->postJson("/api/v1/orders/$id/start-confirmation")->assertOk();
        $this->assertSame(1, $this->inShop($b, fn () => ConfirmationSession::count()));
        $this->assertSame(1, $this->inShop($b, fn () => Message::where('direction', 'out')->count()));
    }
}
