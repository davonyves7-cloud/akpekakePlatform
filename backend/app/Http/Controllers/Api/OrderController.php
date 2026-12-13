<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\Order;
use App\Services\ConfirmationEngine;
use App\Services\OrderService;
use App\Support\Statuses;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private OrderService $svc) {}

    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';
        return [
            'customer_name' => "$req|string|max:120", 'customer_phone' => "$req|string|max:32",
            'channel' => ['sometimes', Rule::in(Statuses::CHANNELS)],
            'items' => "$req|array|min:1", 'items.*.quantity' => 'required|integer|min:1|max:10000',
            'items.*.name' => 'nullable|string|max:190', 'items.*.product_id' => 'nullable|integer', 'items.*.unit_price' => 'nullable|integer|min:0',
            'delivery_fee' => 'nullable|integer|min:0', 'amount_due' => 'nullable|integer|min:0',
            'address' => 'nullable|string|max:255', 'district' => 'nullable|string|max:120', 'landmark' => 'nullable|string|max:190',
            'latitude' => 'nullable|numeric|between:-90,90', 'longitude' => 'nullable|numeric|between:-180,180', 'gps_consent' => 'nullable|boolean',
            'desired_delivery_at' => 'nullable|date', 'availability' => ['nullable', Rule::in(['morning', 'afternoon', 'evening', 'other'])],
            'notes' => 'nullable|string|max:2000', 'start_confirmation' => 'nullable|boolean',
        ];
    }

    public function index(Request $r)
    {
        $q = Order::query()->with('courier:id,name')->latest('id');
        if ($s = $r->query('confirmation_status')) $q->where('confirmation_status', $s);
        if ($s = $r->query('delivery_status')) $q->where('delivery_status', $s);
        if ($s = $r->query('channel')) $q->where('channel', $s);
        if ($s = $r->query('risk')) $q->where('risk_level', $s);
        if ($s = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('reference', 'like', "%$s%")->orWhere('customer_name', 'like', "%$s%")->orWhere('customer_phone', 'like', "%$s%"));
        return $q->paginate(min((int) $r->query('per_page', 20), 100));
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules(true));
        $o = $this->svc->create($d, $r->user());
        $warning = null;
        if (! empty($d['start_confirmation'])) {
            if (! \App\Support\Tenant::business()->hasFeature('confirmation')) {
                $warning = 'Assistant de confirmation non inclus dans votre offre : commande enregistrée sans envoi.';
            } else {
                app(ConfirmationEngine::class)->start($o, $r->user());
            }
        }
        return response()->json($o->fresh(['items'])->toArray() + ['warning' => $warning], 201);
    }

    public function show(int $id)
    {
        return Order::with(['items', 'histories.user:id,name', 'delivery.events', 'courier:id,name,phone', 'customer'])->findOrFail($id);
    }

    public function update(Request $r, int $id)
    {
        $o = Order::findOrFail($id);
        return $this->svc->update($o, $r->validate($this->rules(false)), $r->user());
    }

    public function startConfirmation(Request $r, int $id)
    {
        $o = Order::findOrFail($id);
        $s = app(ConfirmationEngine::class)->start($o, $r->user());
        return ['session' => $s, 'order' => $o->fresh()];
    }

    public function validateOrder(Request $r, int $id)
    {
        return $this->svc->validateManually(Order::findOrFail($id), $r->user(), $r->input('note'));
    }

    public function cancel(Request $r, int $id)
    {
        return $this->svc->cancel(Order::findOrFail($id), $r->user(), $r->input('note'));
    }

    public function ready(Request $r, int $id)
    {
        $o = Order::findOrFail($id);
        if ($o->confirmation_status !== 'confirmed') abort(422, 'La commande doit d’abord être confirmée.');
        return $this->svc->setDelivery($o, 'ready', $r->user());
    }

    public function assign(Request $r, int $id)
    {
        $d = $r->validate(['courier_id' => 'required|integer']);
        $courier = Courier::findOrFail($d['courier_id']); // portée boutique : un livreur d'une autre boutique = 404
        return $this->svc->assign(Order::findOrFail($id), $courier, $r->user())->load('courier');
    }
}
