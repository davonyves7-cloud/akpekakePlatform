<?php

namespace Tests\Support;

use App\Models\Business;
use App\Models\User;
use App\Services\BusinessProvisioner;
use App\Support\Tenant;
use Database\Seeders\ReferenceSeeder;

trait CreatesTenants
{
    protected int $n = 0;

    protected function seedReference(): void { $this->seed(ReferenceSeeder::class); }

    /** @return array{0:User,1:Business,2:string} propriétaire, boutique, jeton */
    protected function makeShop(string $plan = 'business', string $name = 'Boutique'): array
    {
        $this->n++;
        $owner = User::create(['name' => "Owner $this->n", 'email' => "owner{$this->n}-".uniqid().'@t.test', 'password' => 'Password123', 'role' => 'owner']);
        $b = app(BusinessProvisioner::class)->create($owner, $name, '+22890000000', $plan);
        return [$owner, $b, $owner->createToken('t')->plainTextToken];
    }

    protected function as(string $token) { return $this->withHeader('Authorization', 'Bearer '.$token); }

    protected function inShop(Business $b, callable $fn) { return Tenant::run($b, $fn); }

    protected function orderPayload(array $over = []): array
    {
        return array_merge(['customer_name' => 'Kofi', 'customer_phone' => '90 12 34 56', 'channel' => 'whatsapp',
            'items' => [['name' => 'Robe', 'quantity' => 2, 'unit_price' => 5000]], 'delivery_fee' => 1000], $over);
    }
}
