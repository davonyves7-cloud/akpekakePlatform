<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function owner() { return $this->belongsTo(User::class, 'owner_id'); }
    public function members() { return $this->hasMany(BusinessMember::class); }
    public function subscriptions() { return $this->hasMany(Subscription::class)->withoutGlobalScopes(); }

    /** Abonnement actif et non expiré, ou null. */
    public function activeSubscription(): ?Subscription
    {
        return Subscription::withoutGlobalScopes()->with('plan')
            ->where('business_id', $this->id)->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->latest('starts_at')->first();
    }

    public function hasFeature(string $feature): bool
    {
        $plan = $this->activeSubscription()?->plan;
        return $plan && in_array($feature, $plan->features ?? [], true);
    }
}
