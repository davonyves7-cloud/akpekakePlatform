<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessMember;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Statuses;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TeamController extends Controller
{
    public function index()
    {
        return ['members' => BusinessMember::with('user:id,name,email,phone')->where('business_id', Tenant::id())->get(), 'catalog' => Statuses::PERMISSIONS];
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|unique:users,email', 'phone' => 'nullable|string|max:32',
            'password' => ['required', Password::min(8)->letters()->numbers()], 'permissions' => 'array', 'permissions.*' => Rule::in(array_keys(Statuses::PERMISSIONS))]);
        $m = DB::transaction(function () use ($d) {
            $u = User::create(['name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'] ?? null, 'password' => $d['password'], 'role' => 'manager']);
            return BusinessMember::create(['business_id' => Tenant::id(), 'user_id' => $u->id, 'role' => 'manager', 'permissions' => $d['permissions'] ?? []]);
        });
        ActivityLogger::log('team.member_added', $m);
        return response()->json($m->load('user:id,name,email'), 201);
    }

    public function update(Request $r, int $id)
    {
        $m = BusinessMember::where('business_id', Tenant::id())->where('role', 'manager')->findOrFail($id);
        $d = $r->validate(['permissions' => 'sometimes|array', 'permissions.*' => Rule::in(array_keys(Statuses::PERMISSIONS)), 'is_active' => 'sometimes|boolean']);
        $m->update($d);
        if (isset($d['is_active']) && ! $d['is_active']) $m->user->tokens()->delete();
        ActivityLogger::log('team.member_updated', $m, $d);
        return $m->load('user:id,name,email');
    }
}
