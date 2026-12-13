<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $u = $request->user();
        if (! $u || ! $u->is_active) abort(403, 'Compte désactivé.');
        if (! in_array($u->role, $roles, true)) abort(403, 'Accès interdit pour votre rôle.');
        return $next($request);
    }
}
