<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\Order;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTenants;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase, CreatesTenants;

    protected function setUp(): void { parent::setUp(); $this->seedReference(); }

    public function test_scenario8_shop_cannot_access_another_shops_orders(): void
    {
        [, , $ta] = $this->makeShop('business', 'A');
        [, , $tb] = $this->makeShop('business', 'B');
        $id = $this->as($ta)->postJson('/api/v1/orders', $this->orderPayload())->assertCreated()->json('id');
        $this->as($tb)->getJson("/api/v1/orders/$id")->assertNotFound();
        $this->as($tb)->putJson("/api/v1/orders/$id", ['notes' => 'hack'])->assertNotFound();
        $this->as($tb)->postJson("/api/v1/orders/$id/cancel")->assertNotFound();
        $this->as($tb)->getJson('/api/v1/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->as($ta)->getJson("/api/v1/orders/$id")->assertOk();
    }

    public function test_scenario7_manager_without_permission_is_forbidden(): void
    {
        [, , $t] = $this->makeShop('equipe');
        $this->as($t)->postJson('/api/v1/team', ['name' => 'Gest', 'email' => 'g@t.test', 'password' => 'Password123', 'permissions' => ['orders.view']])->assertCreated();
        $mt = $this->postJson('/api/v1/auth/login', ['email' => 'g@t.test', 'password' => 'Password123'])->json('token');
        $this->as($mt)->getJson('/api/v1/orders')->assertOk();
        $this->as($mt)->postJson('/api/v1/orders', $this->orderPayload())->assertForbidden();
        $this->as($mt)->getJson('/api/v1/team')->assertForbidden();
        $this->as($mt)->getJson('/api/v1/subscription')->assertForbidden();
    }

    public function test_scenario10_expired_subscription_is_read_only(): void
    {
        [, $b, $t] = $this->makeShop('starter');
        $id = $this->as($t)->postJson('/api/v1/orders', $this->orderPayload())->assertCreated()->json('id');
        Subscription::withoutGlobalScopes()->where('business_id', $b->id)->update(['status' => 'active', 'ends_at' => now()->subDay()]);
        $this->as($t)->postJson('/api/v1/orders', $this->orderPayload())->assertStatus(402)->assertJsonPath('code', 'subscription_expired');
        $this->as($t)->getJson("/api/v1/orders/$id")->assertOk(); // lecture conservée
        $this->as($t)->getJson('/api/v1/subscription')->assertOk()
            ->assertJsonPath('active', false)->assertJsonPath('subscription_status', 'expired')
            ->assertJsonStructure(['payments' => ['data', 'current_page', 'last_page']]);
    }

    public function test_features_are_gated_by_plan(): void
    {
        [, , $t] = $this->makeShop('decouverte');
        $id = $this->as($t)->postJson('/api/v1/orders', $this->orderPayload())->json('id');
        $this->as($t)->postJson("/api/v1/orders/$id/start-confirmation")->assertForbidden()->assertJsonPath('code', 'feature_locked');
        $this->as($t)->getJson('/api/v1/couriers')->assertForbidden();
    }

    public function test_discovery_plan_order_quota(): void
    {
        [, $b, $t] = $this->makeShop('decouverte');
        for ($i = 0; $i < 30; $i++) $this->as($t)->postJson('/api/v1/orders', $this->orderPayload())->assertCreated();
        $this->as($t)->postJson('/api/v1/orders', $this->orderPayload())->assertForbidden()->assertJsonPath('code', 'quota_reached');
    }

    public function test_admin_cannot_read_vendor_conversations_and_vendor_cannot_use_admin(): void
    {
        [$owner, , $t] = $this->makeShop();
        $admin = \App\Models\User::create(['name' => 'A', 'email' => 'a@t.test', 'password' => 'Password123', 'role' => 'admin']);
        $at = $admin->createToken('t')->plainTextToken;
        $this->as($at)->getJson('/api/v1/conversations')->assertForbidden();
        $this->as($at)->getJson('/api/v1/orders')->assertForbidden();
        $this->as($at)->getJson('/api/v1/admin/stats')->assertOk();
        $this->as($t)->getJson('/api/v1/admin/stats')->assertForbidden();
        $this->assertDatabaseHas('activity_logs', ['user_id' => $owner->id, 'action' => 'security.access_denied']);
    }

    public function test_admin_security_logs_support_type_and_date_filters(): void
    {
        [$owner, , $ownerToken] = $this->makeShop();
        $this->postJson('/api/v1/auth/login', ['email' => $owner->email, 'password' => 'incorrect'])->assertStatus(422);
        $admin = \App\Models\User::create(['name' => 'Admin', 'email' => 'admin-logs@t.test', 'password' => 'Password123', 'role' => 'admin']);
        $token = $admin->createToken('t')->plainTextToken;
        $this->as($ownerToken)->getJson('/api/v1/admin/stats')->assertForbidden();

        $today = now()->toDateString();
        $this->as($token)->getJson("/api/v1/admin/logs?type=security.&date_from=$today&date_to=$today&per_page=10")
            ->assertOk()->assertJsonFragment(['action' => 'security.access_denied']);
        $this->as($token)->getJson("/api/v1/admin/logs?type=auth.&date_from=$today&date_to=$today&per_page=1")
            ->assertOk()->assertJsonPath('data.0.action', 'auth.failed');
    }

    public function test_login_is_rate_limited_and_suspended_shop_is_blocked(): void
    {
        [$o, $b, $t] = $this->makeShop();
        for ($i = 0; $i < 5; $i++) $this->postJson('/api/v1/auth/login', ['email' => $o->email, 'password' => 'bad'])->assertStatus(422);
        $this->postJson('/api/v1/auth/login', ['email' => $o->email, 'password' => 'bad'])->assertStatus(429);
        $b->update(['status' => 'suspended']);
        $this->as($t)->getJson('/api/v1/orders')->assertForbidden();
    }

    private function signedPost(array $payload, ?string $sig = null)
    {
        config(['services.whatsapp.app_secret' => 'secret']);
        $raw = json_encode($payload);
        $sig ??= 'sha256='.hash_hmac('sha256', $raw, 'secret');
        return $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => $sig, 'CONTENT_TYPE' => 'application/json'], $raw);
    }

    private function incoming(string $text, string $id): array
    {
        return ['entry' => [['changes' => [['value' => ['metadata' => ['phone_number_id' => 'PNID'],
            'messages' => [['from' => '22890123456', 'id' => $id, 'type' => 'text', 'text' => ['body' => $text]]]]]]]]];
    }

    public function test_webhook_rejects_invalid_signature_and_processes_valid_one_once(): void
    {
        [, $b, $t] = $this->makeShop();
        $this->inShop($b, fn () => ChannelConnection::first()->update(['phone_number_id' => 'PNID']));
        $id = $this->as($t)->postJson('/api/v1/orders', $this->orderPayload(['start_confirmation' => true]))->json('id');

        $this->signedPost($this->incoming('confirmer', 'wamid.1'), 'sha256=bad')->assertForbidden();
        $this->assertSame('message_sent', $this->inShop($b, fn () => Order::find($id)->confirmation_status));

        $p = $this->incoming('confirmer', 'wamid.1');
        $this->signedPost($p)->assertOk();
        $this->signedPost($p)->assertOk()->assertJsonPath('duplicate', true); // idempotent
        $this->assertSame(1, $this->inShop($b, fn () => \App\Models\Message::where('direction', 'in')->count()));
    }

    public function test_webhook_without_configured_secret_is_rejected(): void
    {
        config(['services.whatsapp.app_secret' => null]);
        $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{}')->assertForbidden();
    }

    public function test_api_secrets_are_never_returned(): void
    {
        [, , $t] = $this->makeShop();
        $this->as($t)->putJson('/api/v1/channels/whatsapp', ['status' => 'connected', 'phone_number_id' => 'PNID', 'access_token' => 'SUPERSECRET'])->assertOk();
        $this->assertStringNotContainsString('SUPERSECRET', $this->as($t)->getJson('/api/v1/channels')->getContent());
        $this->assertStringNotContainsString('SUPERSECRET', $this->as($t)->putJson('/api/v1/channels/whatsapp', ['status' => 'connected'])->getContent());
    }

    public function test_mobile_money_is_not_simulated(): void
    {
        [, , $t] = $this->makeShop();
        $plan = \App\Models\SubscriptionPlan::where('slug', 'starter')->first();
        $this->as($t)->postJson('/api/v1/subscription/checkout', ['plan_id' => $plan->id, 'provider' => 'flooz'])->assertStatus(503);

        config(['services.mobile_money.enabled' => true]);
        $this->as($t)->getJson('/api/v1/subscription')->assertOk()->assertJsonPath('mobile_money_available', false);
        $this->as($t)->postJson('/api/v1/subscription/checkout', ['plan_id' => $plan->id, 'provider' => 'flooz'])
            ->assertStatus(501)->assertJsonPath('code', 'payment_adapter_missing');
        $this->assertSame(0, \App\Models\Payment::withoutGlobalScopes()->count());
    }
}
