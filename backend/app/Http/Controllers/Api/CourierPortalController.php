<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\DeliveryService;
use Illuminate\Http\Request;

/**
 * Espace livreur. Toutes les requêtes sont filtrées sur le livreur connecté :
 * il ne voit ni les autres commandes, ni les montants globaux, ni les données de la boutique.
 */
class CourierPortalController extends Controller
{
    public function __construct(private DeliveryService $svc) {}

    private function mine(Request $r)
    {
        return Delivery::query()->where('courier_id', $r->attributes->get('courier')->id);
    }

    private function present(Delivery $d): array
    {
        $o = $d->order;
        return [
            'id' => $d->id, 'status' => $d->status, 'failure_reason' => $d->failure_reason, 'delivered_at' => $d->delivered_at,
            'order' => ['reference' => $o->reference, 'customer_name' => $o->customer_name, 'customer_phone' => $o->customer_phone,
                'address' => $o->address, 'district' => $o->district, 'landmark' => $o->landmark, 'availability' => $o->availability,
                'amount_due' => $o->amount_due, 'latitude' => $o->gps_consent ? $o->latitude : null, 'longitude' => $o->gps_consent ? $o->longitude : null,
                'items' => $o->items->map(fn ($i) => ['name' => $i->name, 'quantity' => $i->quantity])],
        ];
    }

    public function index(Request $r)
    {
        $scope = $r->query('scope', 'active');
        $q = $this->mine($r)->with('order.items')->latest('id');
        $scope === 'history' ? $q->whereIn('status', ['delivered', 'failed', 'returned']) : $q->whereIn('status', ['assigned', 'out_for_delivery']);
        $rows = $q->limit(100)->get();
        return ['data' => $rows->map(fn ($d) => $this->present($d)),
            'stats' => $scope === 'active' ? null : null];
    }

    public function stats(Request $r)
    {
        $q = $this->mine($r);
        return ['active' => (clone $q)->whereIn('status', ['assigned', 'out_for_delivery'])->count(),
            'delivered_today' => (clone $q)->where('status', 'delivered')->whereDate('delivered_at', today())->count(),
            'failed_today' => (clone $q)->where('status', 'failed')->whereDate('updated_at', today())->count()];
    }

    public function show(Request $r, int $id) { return $this->present($this->mine($r)->with('order.items')->findOrFail($id)); }

    public function start(Request $r, int $id)
    {
        return $this->present($this->svc->start($this->mine($r)->findOrFail($id), $r->user())->load('order.items'));
    }

    public function deliver(Request $r, int $id)
    {
        $d = $r->validate(['otp' => 'required|digits:4', 'comment' => 'nullable|string|max:500', 'photo_consent' => 'nullable|boolean']);
        return $this->present($this->svc->deliver($this->mine($r)->findOrFail($id), $d['otp'], $r->user(), $d['comment'] ?? null, (bool) ($d['photo_consent'] ?? false))->load('order.items'));
    }

    public function fail(Request $r, int $id)
    {
        $d = $r->validate(['reason' => 'required|in:courier_absent,bad_address,absent,refused,loading_problem,other', 'comment' => 'nullable|string|max:500']);
        return $this->present($this->svc->fail($this->mine($r)->findOrFail($id), $d['reason'], $d['comment'] ?? null, $r->user())->load('order.items'));
    }
}
