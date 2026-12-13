<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/** Abonnement expiré : lecture seule (GET autorisé), écritures refusées. Aucune donnée n'est supprimée. */
class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->isMethodSafe() && ! Tenant::business()?->activeSubscription()) {
            return response()->json(['message' => 'Votre abonnement a expiré. Renouvelez-le pour modifier vos données.', 'code' => 'subscription_expired'], 402);
        }
        return $next($request);
    }
}
