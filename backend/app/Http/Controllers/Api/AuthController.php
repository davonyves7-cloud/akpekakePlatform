<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessMember;
use App\Models\User;
use App\Services\BusinessProvisioner;
use App\Support\ActivityLogger;
use App\Support\Statuses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public static function payload(User $u): array
    {
        $out = ['user' => $u->only(['id', 'name', 'email', 'phone', 'role']), 'business' => null, 'permissions' => [], 'plan' => null];
        if (in_array($u->role, ['owner', 'manager'], true)) {
            $m = BusinessMember::with('business')->where('user_id', $u->id)->where('is_active', true)->first();
            if ($m) {
                $out['business'] = $m->business->only(['id', 'name', 'phone', 'address', 'country', 'currency', 'timezone', 'status']);
                $out['permissions'] = $u->role === 'owner' ? array_keys(Statuses::PERMISSIONS) : ($m->permissions ?? []);
                $sub = $m->business->activeSubscription();
                $out['plan'] = $sub ? ['slug' => $sub->plan->slug, 'name' => $sub->plan->name, 'features' => $sub->plan->features, 'ends_at' => $sub->ends_at, 'max_orders_per_month' => $sub->plan->max_orders_per_month] : null;
                $out['subscription_active'] = (bool) $sub;
            }
        }
        return $out;
    }

    public function register(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190|unique:users,email',
            'phone' => 'nullable|string|max:32', 'business_name' => 'required|string|max:120',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);
        $u = User::create(['name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'] ?? null, 'password' => $d['password'], 'role' => 'owner']);
        $b = app(BusinessProvisioner::class)->create($u, $d['business_name'], $d['phone'] ?? null);
        ActivityLogger::log('auth.register', $b, [], $u);
        return response()->json(['token' => $u->createToken('spa')->plainTextToken] + self::payload($u), 201);
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'login:'.Str::lower($d['email']).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.'], 429);
        }
        $u = User::where('email', $d['email'])->first();
        if (! $u || ! Hash::check($d['password'], $u->password)) {
            RateLimiter::hit($key, 60);
            ActivityLogger::log('auth.failed', null, ['email' => $d['email']], $u);
            return response()->json(['message' => 'Email ou mot de passe incorrect.'], 422);
        }
        if (! $u->is_active) {
            ActivityLogger::log('auth.disabled_account_login', null, [], $u);
            return response()->json(['message' => 'Compte désactivé. Contactez l’administrateur.'], 403);
        }
        RateLimiter::clear($key);
        ActivityLogger::log('auth.login', null, [], $u);
        return response()->json(['token' => $u->createToken('spa')->plainTextToken] + self::payload($u));
    }

    public function me(Request $r) { return self::payload($r->user()); }

    public function logout(Request $r)
    {
        ActivityLogger::log('auth.logout');
        $r->user()->currentAccessToken()?->delete();
        return response()->noContent();
    }

    public function forgot(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        Password::sendResetLink($r->only('email')); // réponse identique, ne révèle pas si le compte existe
        return ['message' => 'Si ce compte existe, un lien de réinitialisation a été envoyé.'];
    }

    public function reset(Request $r)
    {
        $d = $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()]]);
        $status = Password::reset($d, function (User $u, string $pwd) {
            $u->forceFill(['password' => $pwd])->save();
            $u->tokens()->delete();
        });
        return $status === Password::PASSWORD_RESET ? ['message' => 'Mot de passe modifié.'] : response()->json(['message' => 'Lien invalide ou expiré.'], 422);
    }
}
