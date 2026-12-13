<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTenants;
use Tests\TestCase;

class ClaimsAdminTest extends TestCase
{
    use RefreshDatabase, CreatesTenants;

    protected function setUp(): void { parent::setUp(); $this->seedReference(); }

    private function adminToken(): string
    {
        return User::create(['name' => 'Admin', 'email' => 'adm'.uniqid().'@t.test', 'password' => 'Password123', 'role' => 'admin'])->createToken('t')->plainTextToken;
    }

    public function test_vendor_creates_claim_admin_replies_and_vendor_is_notified(): void
    {
        [, $b, $t] = $this->makeShop();
        $at = $this->adminToken();
        $id = $this->as($t)->postJson('/api/v1/claims', ['category' => 'payment', 'subject' => 'Paiement non pris en compte', 'body' => 'Payé hier'])->assertCreated()->json('id');
        $this->as($at)->getJson('/api/v1/admin/claims')->assertOk()->assertJsonPath('data.0.number', 'REC-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT));
        $this->as($at)->postJson("/api/v1/admin/claims/$id/messages", ['body' => 'Nous vérifions'])->assertOk()->assertJsonPath('status', 'in_progress');
        $this->as($at)->putJson("/api/v1/admin/claims/$id/status", ['status' => 'resolved'])->assertOk()->assertJsonPath('status', 'resolved');
        $this->assertSame(2, $this->inShop($b, fn () => AppNotification::where('type', 'claim_updated')->count()));
        $this->as($t)->postJson("/api/v1/claims/$id/messages", ['body' => 'Toujours pas'])->assertOk()->assertJsonPath('status', 'open'); // une réponse rouvre
    }

    public function test_claims_are_isolated_between_shops(): void
    {
        [, , $ta] = $this->makeShop('business', 'A');
        [, , $tb] = $this->makeShop('business', 'B');
        $id = $this->as($ta)->postJson('/api/v1/claims', ['category' => 'technical', 'subject' => 'Bug', 'body' => 'x'])->json('id');
        $this->as($tb)->getJson("/api/v1/claims/$id")->assertNotFound();
        $this->as($tb)->getJson('/api/v1/claims')->assertJsonCount(0, 'data');
    }

    public function test_claims_work_even_when_subscription_is_expired(): void
    {
        [, $b, $t] = $this->makeShop('starter');
        \App\Models\Subscription::withoutGlobalScopes()->where('business_id', $b->id)->update(['ends_at' => now()->subDay()]);
        $this->as($t)->postJson('/api/v1/claims', ['category' => 'subscription', 'subject' => 'Expiré', 'body' => 'Aide'])->assertCreated();
    }

    public function test_admin_overview_exposes_only_counters_never_message_content(): void
    {
        [, $b, $t] = $this->makeShop();
        $this->as($t)->postJson('/api/v1/orders', $this->orderPayload(['customer_name' => 'SecretClient', 'start_confirmation' => true]))->assertCreated();
        $at = $this->adminToken();
        $res = $this->as($at)->getJson('/api/v1/admin/messages-overview')->assertOk();
        $res->assertJsonPath('messages.simulated', 1);
        $raw = $res->getContent();
        $this->assertStringNotContainsString('SecretClient', $raw);
        $this->assertStringNotContainsString('Souhaitez-vous', $raw);
        $this->as($at)->getJson('/api/v1/conversations')->assertForbidden();
    }

    public function test_admin_subscriptions_list_and_filter(): void
    {
        [, $b1] = $this->makeShop('business', 'Active');
        [, $b2] = $this->makeShop('starter', 'Expirée');
        \App\Models\Subscription::withoutGlobalScopes()->where('business_id', $b2->id)->update(['ends_at' => now()->subDay()]);
        $at = $this->adminToken();
        $this->as($at)->getJson('/api/v1/admin/subscriptions?status=expired')->assertOk()->assertJsonPath('data.0.business', 'Expirée')->assertJsonCount(1, 'data');
        $this->as($at)->getJson('/api/v1/admin/subscriptions?status=active')->assertJsonPath('data.0.business', 'Active');
    }

    public function test_expired_shop_data_is_kept(): void
    {
        [, $b, $t] = $this->makeShop('starter');
        $id = $this->as($t)->postJson('/api/v1/orders', $this->orderPayload())->json('id');
        \App\Models\Subscription::withoutGlobalScopes()->where('business_id', $b->id)->update(['ends_at' => now()->subDay()]);
        $this->artisan('subscriptions:expire')->assertSuccessful();
        $this->as($t)->getJson("/api/v1/orders/$id")->assertOk();
    }

    public function test_contact_form_is_stored_and_validated(): void
    {
        $this->postJson('/api/v1/public/contact', ['name' => 'A', 'email' => 'a@b.co', 'message' => 'Bonjour'])->assertCreated();
        $this->assertDatabaseHas('contact_messages', ['email' => 'a@b.co']);
        $this->postJson('/api/v1/public/contact', ['name' => 'A', 'email' => 'nom@', 'message' => 'x'])->assertStatus(422);
    }
}
