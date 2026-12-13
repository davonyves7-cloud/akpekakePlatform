<?php

namespace App\Http\Middleware;

use App\Models\BusinessMember;
use App\Models\Courier;
use App\Support\ActivityLogger;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

class ResolveBusiness
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        $business = null;
        if (in_array($u->role, ['owner', 'manager'], true)) {
            $m = BusinessMember::with('business')->where('user_id', $u->id)->where('is_active', true)->first();
            $business = $m?->business;
            $request->attributes->set('member', $m);
        } elseif ($u->role === 'courier') {
            $c = Courier::withoutGlobalScopes()->with('business')->where('user_id', $u->id)->where('is_active', true)->first();
            $business = $c?->business;
            $request->attributes->set('courier', $c);
        }
        if (! $business) {
            ActivityLogger::log('security.business_access_denied', null, ['path' => $request->path(), 'method' => $request->method()], $u);
            abort(403, 'Aucune boutique associée à ce compte.');
        }
        if ($business->status !== 'active') {
            ActivityLogger::log('security.suspended_business_access', $business, ['path' => $request->path(), 'method' => $request->method()], $u);
            abort(403, 'Cette boutique est suspendue.');
        }
        Tenant::set($business);
        try {
            return $next($request);
        } finally {
            Tenant::forget();
        }
    }
}
