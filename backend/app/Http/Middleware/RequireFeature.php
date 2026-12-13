<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

class RequireFeature
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        if (! Tenant::business()?->hasFeature($feature)) {
            return response()->json(['message' => "Fonctionnalité non incluse dans votre offre ($feature).", 'code' => 'feature_locked'], 403);
        }
        return $next($request);
    }
}
