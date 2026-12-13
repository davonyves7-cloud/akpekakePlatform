<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTenants;
use Tests\TestCase;

class ManualSubscriptionTest extends TestCase
{
    use RefreshDatabase, CreatesTenants;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    private function adminToken(): string
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@t.test',
            'password' => 'Password123',
            'role' => 'admin',
        ])->createToken('t')->plainTextToken;
    }

    private function asToken(string $token)
    {
        $this->app['auth']->forgetGuards();
        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_registration_without_payment_keeps_the_free_registration_plan(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Owner',
            'email' => 'new-owner@t.test',
            'business_name' => 'Nouvelle boutique',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertCreated();

        $this->assertDatabaseHas('subscriptions', ['activation_type' => 'registration', 'status' => 'active']);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_grants_and_extends_manual_access_without_creating_a_payment(): void
    {
        $this->travelTo(now()->startOfSecond());
        [, $business, $ownerToken] = $this->makeShop('decouverte', 'Boutique aidée');
        $adminToken = $this->adminToken();
        $businessPlan = SubscriptionPlan::where('slug', 'business')->firstOrFail();

        $this->asToken($adminToken)->postJson("/api/v1/admin/businesses/$business->id/subscription-activation", [
            'action' => 'activate',
            'plan_id' => $businessPlan->id,
            'duration_days' => 7,
            'reason' => 'partnership',
            'comment' => 'Accès offert',
        ])->assertCreated()
            ->assertJsonPath('subscription.activation_type', 'manual')
            ->assertJsonPath('event.reason', 'partnership')
            ->assertJsonPath('event.comment', 'Accès offert');

        $this->assertDatabaseHas('subscriptions', [
            'business_id' => $business->id,
            'plan_id' => $businessPlan->id,
            'activation_type' => 'manual',
            'status' => 'active',
        ]);
        $this->assertDatabaseCount('payments', 0);
        $this->assertTrue($business->fresh()->hasFeature('reports'));
        $this->asToken($ownerToken)->getJson('/api/v1/reports')->assertOk();
        $this->asToken($adminToken)->getJson('/api/v1/admin/stats')
            ->assertOk()->assertJsonPath('paid_subscriptions', 0)->assertJsonPath('revenue_xof', 0);
        $this->asToken($adminToken)->putJson("/api/v1/admin/businesses/$business->id/status", ['status' => 'suspended'])->assertOk();
        $this->assertDatabaseHas('businesses', ['id' => $business->id, 'status' => 'suspended']);
        $this->assertDatabaseHas('subscriptions', ['business_id' => $business->id, 'activation_type' => 'manual', 'status' => 'active']);
        $this->asToken($adminToken)->putJson("/api/v1/admin/businesses/$business->id/status", ['status' => 'active'])->assertOk();

        $subscription = Subscription::withoutGlobalScopes()->where('business_id', $business->id)->where('activation_type', 'manual')->firstOrFail();
        $firstEnd = $subscription->ends_at->copy();
        $this->asToken($adminToken)->postJson("/api/v1/admin/businesses/$business->id/subscription-activation", [
            'action' => 'extend',
            'duration_days' => 7,
            'reason' => 'trial',
        ])->assertOk();
        $this->assertTrue($subscription->fresh()->ends_at->equalTo($firstEnd->addDays(7)));

        $this->asToken($adminToken)->getJson("/api/v1/admin/subscriptions?status=manual&q=Boutique aidée")
            ->assertOk()->assertJsonPath('data.0.activation_type', 'manual')
            ->assertJsonPath('data.0.business_status', 'active');
        $this->asToken($adminToken)->getJson("/api/v1/admin/subscriptions/$business->id/history")
            ->assertOk()->assertJsonCount(2, 'data');

        $this->asToken($adminToken)->postJson("/api/v1/admin/businesses/$business->id/subscription-activation", [
            'action' => 'deactivate',
            'reason' => 'other',
            'reason_details' => 'Fin de l’essai',
        ])->assertOk();
        $this->assertDatabaseHas('subscriptions', ['id' => $subscription->id, 'status' => 'cancelled']);
        $this->asToken($ownerToken)->postJson('/api/v1/orders', $this->orderPayload())
            ->assertStatus(402)->assertJsonPath('code', 'subscription_expired');
    }

    public function test_shop_cannot_grant_itself_a_subscription_and_free_plan_is_not_a_payment(): void
    {
        [, $business, $ownerToken] = $this->makeShop('decouverte');
        $businessPlan = SubscriptionPlan::where('slug', 'business')->firstOrFail();

        $this->asToken($ownerToken)->postJson("/api/v1/admin/businesses/$business->id/subscription-activation", [
            'action' => 'activate',
            'plan_id' => $businessPlan->id,
            'duration_days' => 30,
        ])->assertForbidden();

        $this->asToken($this->adminToken())->postJson('/api/v1/admin/payments', [
            'business_id' => $business->id,
            'plan_id' => SubscriptionPlan::where('slug', 'decouverte')->value('id'),
            'provider' => 'manual',
            'provider_ref' => 'gratuit',
            'months' => 1,
        ])->assertStatus(422);

        $this->assertDatabaseCount('subscription_events', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_plan_edits_are_returned_by_the_public_plans_api(): void
    {
        $adminToken = $this->adminToken();
        $plan = SubscriptionPlan::where('slug', 'business')->firstOrFail();

        $this->asToken($adminToken)->putJson("/api/v1/admin/plans/$plan->id", [
            'slug' => 'business',
            'name' => 'Business',
            'description' => 'Description actualisée',
            'price_xof' => 12500,
            'duration_days' => 45,
            'max_orders_per_month' => null,
            'features' => ['confirmation', 'couriers', 'reports'],
            'is_active' => true,
            'position' => 3,
        ])->assertOk();

        $this->getJson('/api/v1/public/plans')->assertOk()
            ->assertJsonPath('2.description', 'Description actualisée')
            ->assertJsonPath('2.price_xof', 12500)
            ->assertJsonPath('2.duration_days', 45);
    }

    public function test_confirmed_payment_stays_separate_from_manual_grants(): void
    {
        $now = now()->startOfSecond();
        $this->travelTo($now);
        [, $business] = $this->makeShop('decouverte');
        $adminToken = $this->adminToken();
        $plan = SubscriptionPlan::where('slug', 'starter')->firstOrFail();

        $this->asToken($adminToken)->postJson('/api/v1/admin/payments', [
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'provider' => 'manual',
            'provider_ref' => 'receipt-123',
            'months' => 2,
        ])->assertCreated()->assertJsonPath('amount', 10000)->assertJsonPath('status', 'paid');

        $this->assertDatabaseHas('subscriptions', [
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'activation_type' => 'paid',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('payments', [
            'business_id' => $business->id,
            'provider_ref' => 'receipt-123',
            'amount' => 10000,
            'status' => 'paid',
        ]);
        $subscription = Subscription::withoutGlobalScopes()->where('business_id', $business->id)->where('activation_type', 'paid')->firstOrFail();
        $this->assertTrue($subscription->ends_at->equalTo($now->copy()->addDays(60)));
        $this->asToken($adminToken)->getJson('/api/v1/admin/stats')
            ->assertOk()->assertJsonPath('paid_subscriptions', 1)->assertJsonPath('revenue_xof', 10000);
        $this->asToken($adminToken)->getJson("/api/v1/admin/payments?business_id=$business->id")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.business_id', $business->id);
        $subscription->update(['ends_at' => now()->subSecond()]);
        $this->asToken($adminToken)->getJson('/api/v1/admin/stats')
            ->assertOk()->assertJsonPath('paid_subscriptions', 0)->assertJsonPath('revenue_xof', 10000);
    }

    public function test_manual_subscription_expires_and_remains_read_only(): void
    {
        [, $business, $ownerToken] = $this->makeShop('decouverte');
        $adminToken = $this->adminToken();
        $plan = SubscriptionPlan::where('slug', 'business')->firstOrFail();

        $this->asToken($adminToken)->postJson("/api/v1/admin/businesses/$business->id/subscription-activation", [
            'action' => 'activate',
            'plan_id' => $plan->id,
            'duration_days' => 7,
            'reason' => 'trial',
        ])->assertCreated();

        Subscription::withoutGlobalScopes()->where('business_id', $business->id)->where('activation_type', 'manual')
            ->update(['ends_at' => now()->subSecond()]);
        $this->artisan('subscriptions:expire')->assertSuccessful();
        $this->assertDatabaseHas('subscriptions', ['business_id' => $business->id, 'activation_type' => 'manual', 'status' => 'expired']);
        $this->asToken($ownerToken)->postJson('/api/v1/orders', $this->orderPayload())
            ->assertStatus(402)->assertJsonPath('code', 'subscription_expired');
    }
}
