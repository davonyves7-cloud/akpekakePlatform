<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderService;
use App\Services\RiskAnalyzer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTenants;
use Tests\TestCase;

class RiskAnalyzerTest extends TestCase
{
    use RefreshDatabase, CreatesTenants;

    protected function setUp(): void { parent::setUp(); $this->seedReference(); }

    public function test_incomplete_order_is_high_risk_with_explainable_reasons(): void
    {
        [$u, $b] = $this->makeShop();
        $o = $this->inShop($b, fn () => app(OrderService::class)->create($this->orderPayload(['customer_phone' => '9012']), $u));
        $this->assertSame('high', $o->risk_level);
        $codes = array_column($o->risk_reasons, 'code');
        $this->assertContains('phone_incomplete', $codes);
        $this->assertContains('missing_landmark', $codes);
    }

    public function test_complete_order_is_low_risk(): void
    {
        [$u, $b] = $this->makeShop();
        $o = $this->inShop($b, fn () => app(OrderService::class)->create($this->orderPayload(['district' => 'Tokoin', 'landmark' => 'Marché', 'availability' => 'evening', 'address' => 'Rue 12']), $u));
        $this->assertSame('low', $o->risk_level);
    }

    public function test_single_failed_delivery_does_not_penalize_customer(): void
    {
        [$u, $b] = $this->makeShop();
        $res = $this->inShop($b, function () use ($u) {
            $svc = app(OrderService::class);
            $o = $svc->create($this->orderPayload(['district' => 'T', 'landmark' => 'Marché', 'availability' => 'evening']), $u);
            $courier = \App\Models\Courier::create(['user_id' => $u->id, 'name' => 'X']);
            \App\Models\Delivery::create(['order_id' => $o->id, 'courier_id' => $courier->id, 'status' => 'failed']);
            return app(RiskAnalyzer::class)->evaluate($o->fresh());
        });
        $this->assertSame('low', $res['level']);
        $this->assertSame(0, $res['score']);
    }

    public function test_thresholds_are_configurable(): void
    {
        [$u, $b, $t] = $this->makeShop();
        $this->as($t)->putJson('/api/v1/settings/risk-rules', ['weights' => ['missing_district' => 5]])->assertOk();
        $id = $this->as($t)->postJson('/api/v1/orders', $this->orderPayload(['landmark' => 'Marché', 'availability' => 'evening', 'address' => 'Rue 1']))->json('id');
        $this->assertSame('high', $this->inShop($b, fn () => Order::find($id)->risk_level));
    }
}
