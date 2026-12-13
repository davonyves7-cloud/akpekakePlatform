<?php

namespace App\Http\Middleware;

use App\Support\ActivityLogger;
use Closure;
use Illuminate\Http\Request;

class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $u = $request->user();
        $m = $request->attributes->get('member');
        $any = explode('|', $permission); // "a|b" = au moins une des permissions
        $ok = $u->role === 'owner' || ($u->role === 'manager' && $m && array_intersect($any, $m->permissions ?? []));
        if (! $ok) {
            ActivityLogger::log('security.access_denied', null, [
                'path' => $request->path(), 'method' => $request->method(),
                'required_permissions' => $any, 'actual_role' => $u->role,
            ], $u);
            abort(403, "Permission manquante : $permission");
        }
        return $next($request);
    }
}
