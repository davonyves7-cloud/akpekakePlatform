<?php

namespace App\Http\Middleware;

use App\Support\ActivityLogger;
use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $u = $request->user();
        if (! $u || ! $u->is_active) {
            if ($u) ActivityLogger::log('security.inactive_account_access', null, ['path' => $request->path(), 'method' => $request->method()], $u);
            abort(403, 'Compte désactivé.');
        }
        if (! in_array($u->role, $roles, true)) {
            ActivityLogger::log('security.access_denied', null, [
                'path' => $request->path(), 'method' => $request->method(),
                'required_roles' => $roles, 'actual_role' => $u->role,
            ], $u);
            abort(403, 'Accès interdit pour votre rôle.');
        }
        return $next($request);
    }
}
