<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Phone;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;

class CourierController extends Controller
{
    public function index()
    {
        return Courier::withCount(['deliveries as active_deliveries' => fn ($q) => $q->whereIn('status', ['assigned', 'out_for_delivery'])])->orderBy('name')->get()
            ->map(fn ($c) => $c->setAttribute('email', $c->user?->email));
    }

    public function store(Request $r)
    {
        $phone = Phone::normalize($r->input('phone'));
        if (! Phone::isValid($phone)) {
            throw ValidationException::withMessages(['phone' => 'Saisissez un numéro de téléphone valide.']);
        }
        $r->merge(['phone' => $phone]);
        $d = $r->validate(['name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:32', Rule::unique('couriers', 'phone')->where(fn ($q) => $q->where('business_id', Tenant::id()))],
            'email' => 'required|email|unique:users,email',
            'password' => ['required', Password::min(8)->letters()->numbers()]]);
        $c = DB::transaction(function () use ($d) {
            $u = User::create(['name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'] ?? null, 'password' => $d['password'], 'role' => 'courier']);
            return Courier::create(['user_id' => $u->id, 'name' => $d['name'], 'phone' => isset($d['phone']) ? Phone::normalize($d['phone']) : null]);
        });
        ActivityLogger::log('courier.created', $c);
        return response()->json($c, 201);
    }

    public function update(Request $r, int $id)
    {
        $c = Courier::findOrFail($id);
        if (array_key_exists('phone', $r->all()) && $r->input('phone') !== null) {
            $phone = Phone::normalize($r->input('phone'));
            if (! Phone::isValid($phone)) {
                throw ValidationException::withMessages(['phone' => 'Saisissez un numéro de téléphone valide.']);
            }
            $r->merge(['phone' => $phone]);
        }
        $d = $r->validate(['name' => 'sometimes|string|max:120',
            'phone' => ['sometimes', 'nullable', 'string', 'max:32', Rule::unique('couriers', 'phone')
                ->where(fn ($q) => $q->where('business_id', Tenant::id()))->ignore($c->id)],
            'is_active' => 'sometimes|boolean']);
        return DB::transaction(function () use ($c, $d) {
            $c = Courier::lockForUpdate()->findOrFail($c->id);
            $c->update($d);
            if (array_key_exists('is_active', $d)) {
                $c->user->update(['is_active' => $d['is_active']]);
                if (! $d['is_active']) $c->user->tokens()->delete();
                ActivityLogger::log($d['is_active'] ? 'courier.activated' : 'courier.deactivated', $c);
            }
            return $c;
        });
    }

    public function deliveries(int $id)
    {
        return Delivery::with('order:id,reference,customer_name,district')->where('courier_id', Courier::findOrFail($id)->id)->latest('id')->limit(100)->get();
    }

    public function assignableOrders()
    {
        return Order::query()
            ->where('confirmation_status', 'confirmed')
            ->whereIn('delivery_status', ['not_prepared', 'ready', 'assigned', 'failed', 'returned'])
            ->latest('id')
            ->limit(100)
            ->get(['id', 'reference', 'customer_name', 'customer_phone', 'address', 'district', 'landmark', 'availability', 'amount_due', 'delivery_status']);
    }

    public function incidents()
    {
        return Delivery::with([
            'order:id,reference,customer_name',
            'courier:id,name',
            'events' => fn ($q) => $q->whereIn('type', ['failed', 'incident_resolved'])->latest('id'),
        ])
            ->withCount(['events as incident_resolved_count' => fn ($q) => $q->where('type', 'incident_resolved')])
            ->whereIn('status', ['failed', 'returned'])
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(function (Delivery $d) {
                $failedEvent = $d->events->firstWhere('type', 'failed');
                return $d->setAttribute('incident_at', $failedEvent?->created_at ?? $d->created_at)
                    ->setAttribute('incident_resolved', $d->status === 'returned' || $d->incident_resolved_count > 0);
            });
    }
}
