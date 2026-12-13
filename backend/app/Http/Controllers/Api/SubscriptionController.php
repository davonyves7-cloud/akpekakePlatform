<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\Subscription;
use App\Support\Tenant;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function plans() { return SubscriptionPlan::where('is_active', true)->orderBy('position')->get(); }

    public function current(Request $r)
    {
        $r->validate(['page' => 'nullable|integer|min:1']);
        $business = Tenant::business();
        $active = $business->activeSubscription();
        $sub = $active ?: Subscription::withoutGlobalScopes()->with('plan')
            ->where('business_id', $business->id)->latest('starts_at')->first();
        $status = $active ? 'active' : match ($sub?->status) {
            'pending' => 'pending',
            'cancelled' => 'cancelled',
            default => $sub ? 'expired' : 'none',
        };

        return [
            'subscription' => $sub,
            'active' => (bool) $active,
            'subscription_status' => $status,
            'business_status' => $business->status,
            'payments' => Payment::with('plan:id,name')->latest('id')->paginate(10),
            // The provider configuration flag alone does not mean an adapter can process payments.
            'mobile_money_available' => false,
        ];
    }

    /**
     * Paiement Mobile Money : volontairement NON simulé. Tant qu'aucun prestataire réel n'est contractualisé et
     * qu'un adaptateur n'est pas écrit (voir docs/SERVICES_EXTERNES.md), la demande est refusée honnêtement.
     */
    public function checkout(Request $r)
    {
        $r->validate(['plan_id' => 'required|integer', 'provider' => 'required|in:flooz,tmoney']);
        if (! config('services.mobile_money.enabled')) {
            return response()->json(['message' => 'Le paiement Mobile Money n’est pas encore activé. Contactez l’administrateur pour régler par un autre moyen ; il enregistrera le paiement.', 'code' => 'payment_provider_unavailable'], 503);
        }
        return response()->json(['message' => 'Adaptateur du prestataire non implémenté.', 'code' => 'payment_adapter_missing'], 501);
    }
}
