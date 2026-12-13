<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessMember;
use App\Models\ChannelConnection;
use App\Models\SocialChannel;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Support\Str;

class BusinessProvisioner
{
    public function create(User $owner, string $name, ?string $phone = null, string $planSlug = 'decouverte'): Business
    {
        $b = Business::create(['name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)), 'owner_id' => $owner->id, 'phone' => $phone]);
        BusinessMember::create(['business_id' => $b->id, 'user_id' => $owner->id, 'role' => 'owner', 'permissions' => null]);
        $plan = SubscriptionPlan::where('slug', $planSlug)->first();
        if ($plan) Subscription::create(['business_id' => $b->id, 'plan_id' => $plan->id, 'status' => 'active', 'activation_type' => 'registration', 'starts_at' => now(), 'ends_at' => null]);
        Tenant::run($b, function () use ($b) {
            ConfirmationEngine::ensureScenario();
            if ($wa = SocialChannel::where('key', 'whatsapp')->first()) {
                ChannelConnection::create(['social_channel_id' => $wa->id, 'status' => 'simulation']);
            }
        });
        return $b;
    }
}
