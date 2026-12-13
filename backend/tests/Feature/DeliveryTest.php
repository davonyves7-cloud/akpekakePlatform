<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTenants;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase, CreatesTenants;

    protected function setUp(): void { parent::setUp(); $this->seedReference(); }

    private function courierToken(string $ownerToken, string $email): array
    {
        $phone = '91'.str_pad((string) (abs(crc32($email)) % 1000000), 6, '0', STR_PAD_LEFT);
        $cid = $this->as($ownerToken)->postJson('/api/v1/couriers', ['name' => 'Livreur', 'email' => $email, 'password' => 'Password123', 'phone' => $phone])->assertCreated()->json('id');
        $tok = $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'Password123'])->assertOk()->json('token');
        return [$cid, $tok];
    }

    private function confirmedAssigned(string $t, int $courierId): array
    {
        $id = $this->as($t)->postJson('/api/v1/orders', $this->orderPayload())->json('id');
        $this->as($t)->postJson("/api/v1/orders/$id/validate")->assertOk();
        $did = $this->as($t)->postJson("/api/v1/orders/$id/assign", ['courier_id' => $courierId])->assertOk()->json('id');
        return [$id, $did];
    }

    public function test_scenario6_courier_delivers_with_otp(): void
    {
        [, $b, $t] = $this->makeShop();
        [$cid, $ct] = $this->courierToken($t, 'c1@t.test');
        [$oid, $did] = $this->confirmedAssigned($t, $cid);

        $this->as($ct)->postJson("/api/v1/courier/deliveries/$did/start")->assertOk();
        $body = $this->inShop($b, fn () => Message::where('step_key', 'otp')->latest('id')->first()->body);
        preg_match('/(\d{4})/', $body, $m);

        $wrong = $m[1] === '1234' ? '4321' : '1234';
        $this->as($ct)->postJson("/api/v1/courier/deliveries/$did/deliver", ['otp' => $wrong])->assertStatus(422);
        $this->assertSame('out_for_delivery', $this->inShop($b, fn () => Order::find($oid)->delivery_status));

        $this->as($ct)->postJson("/api/v1/courier/deliveries/$did/deliver", ['otp' => $m[1], 'comment' => 'RAS'])->assertOk()->assertJsonPath('status', 'delivered');
        $this->assertSame('delivered', $this->inShop($b, fn () => Order::find($oid)->delivery_status));
    }

    public function test_scenario5_client_confirmed_but_delivery_fails(): void
    {
        [, $b, $t] = $this->makeShop();
        [$cid, $ct] = $this->courierToken($t, 'c2@t.test');
        [$oid, $did] = $this->confirmedAssigned($t, $cid);
        $this->as($ct)->postJson("/api/v1/courier/deliveries/$did/fail", ['reason' => 'absent', 'comment' => 'Téléphone éteint'])->assertOk();
        $o = $this->inShop($b, fn () => Order::find($oid));
        $this->assertSame('confirmed', $o->confirmation_status); // confirmation ≠ livraison
        $this->assertSame('failed', $o->delivery_status);
    }

    public function test_courier_sees_only_own_deliveries(): void
    {
        [, , $t] = $this->makeShop();
        [$c1] = $this->courierToken($t, 'c3@t.test');
        [, $ct2] = $this->courierToken($t, 'c4@t.test');
        [, $did] = $this->confirmedAssigned($t, $c1);
        $this->as($ct2)->getJson("/api/v1/courier/deliveries/$did")->assertNotFound();
        $this->as($ct2)->getJson('/api/v1/courier/deliveries')->assertOk()->assertJsonCount(0, 'data');
        $this->as($ct2)->getJson('/api/v1/orders')->assertForbidden(); // aucune route vendeur
        $this->as($ct2)->getJson('/api/v1/dashboard')->assertForbidden();
    }

    public function test_unconfirmed_order_cannot_be_assigned(): void
    {
        [, , $t] = $this->makeShop();
        [$cid] = $this->courierToken($t, 'c5@t.test');
        $id = $this->as($t)->postJson('/api/v1/orders', $this->orderPayload())->json('id');
        $this->as($t)->postJson("/api/v1/orders/$id/assign", ['courier_id' => $cid])->assertStatus(422);
    }

    public function test_assignable_orders_only_lists_confirmed_orders(): void
    {
        [, , $token] = $this->makeShop();
        $this->as($token)->postJson('/api/v1/orders', $this->orderPayload())->assertCreated();
        $confirmedId = $this->as($token)->postJson('/api/v1/orders', $this->orderPayload())->assertCreated()->json('id');
        $this->as($token)->postJson("/api/v1/orders/$confirmedId/validate")->assertOk();

        $orders = $this->as($token)->getJson('/api/v1/couriers/assignable-orders')->assertOk()->json();

        $this->assertCount(1, $orders);
        $this->assertSame($confirmedId, $orders[0]['id']);
    }

    public function test_otp_attempts_are_limited(): void
    {
        [, $b, $t] = $this->makeShop();
        [$cid, $ct] = $this->courierToken($t, 'c6@t.test');
        [, $did] = $this->confirmedAssigned($t, $cid);
        $this->as($ct)->postJson("/api/v1/courier/deliveries/$did/start")->assertOk();
        for ($i = 0; $i < 5; $i++) $this->as($ct)->postJson("/api/v1/courier/deliveries/$did/deliver", ['otp' => '0000']);
        $this->as($ct)->postJson("/api/v1/courier/deliveries/$did/deliver", ['otp' => '0000'])->assertStatus(429);
    }

    public function test_courier_phone_is_validated_and_unique_after_normalization(): void
    {
        [, , $token] = $this->makeShop();
        $base = ['name' => 'Livreur', 'email' => 'phone-test@example.test', 'password' => 'Password123'];

        $this->as($token)->postJson('/api/v1/couriers', $base + ['phone' => 'pas un numéro'])->assertJsonValidationErrors('phone');
        $this->as($token)->postJson('/api/v1/couriers', $base + ['phone' => '91000000'])->assertCreated();
        $this->as($token)->postJson('/api/v1/couriers', [
            'name' => 'Autre livreur',
            'email' => 'phone-test-2@example.test',
            'password' => 'Password123',
            'phone' => '+228 91 000 000',
        ])->assertJsonValidationErrors('phone');
    }

    public function test_incidents_can_be_reviewed_and_marked_as_resolved(): void
    {
        [, , $token] = $this->makeShop();
        [$courierId, $courierToken] = $this->courierToken($token, 'incident-courier@example.test');
        [, $deliveryId] = $this->confirmedAssigned($token, $courierId);

        $this->as($courierToken)->postJson("/api/v1/courier/deliveries/$deliveryId/fail", [
            'reason' => 'loading_problem',
            'comment' => 'Colis endommagé au chargement',
        ])->assertOk();
        $incident = $this->as($token)->getJson('/api/v1/couriers/incidents')->assertOk()->json('0');
        $this->assertSame('loading_problem', $incident['failure_reason']);
        $this->assertFalse($incident['incident_resolved']);

        $this->as($token)->postJson("/api/v1/deliveries/$deliveryId/resolve-incident")->assertOk();
        $this->as($token)->postJson("/api/v1/deliveries/$deliveryId/resolve-incident")->assertStatus(422);
        $this->assertTrue($this->as($token)->getJson('/api/v1/couriers/incidents')->assertOk()->json('0.incident_resolved'));
    }

    public function test_deactivated_courier_cannot_access_or_receive_new_deliveries(): void
    {
        [, , $token] = $this->makeShop();
        [$courierId, $courierToken] = $this->courierToken($token, 'disabled-courier@example.test');
        [, $deliveryId] = $this->confirmedAssigned($token, $courierId);

        $this->as($token)->putJson("/api/v1/couriers/$courierId", ['is_active' => false])->assertOk();
        $this->as($courierToken)->getJson('/api/v1/courier/deliveries')->assertUnauthorized();
        $orderId = $this->as($token)->postJson('/api/v1/orders', $this->orderPayload())->assertCreated()->json('id');
        $this->as($token)->postJson("/api/v1/orders/$orderId/validate")->assertOk();
        $this->as($token)->postJson("/api/v1/orders/$orderId/assign", ['courier_id' => $courierId])->assertStatus(422);
        $this->assertDatabaseHas('deliveries', ['id' => $deliveryId]);
    }
}
