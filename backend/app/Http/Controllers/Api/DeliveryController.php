<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\DeliveryService;
use Illuminate\Http\Request;

/** Côté vendeur : suivi des livraisons. */
class DeliveryController extends Controller
{
    public function __construct(private DeliveryService $svc) {}

    public function index(Request $r)
    {
        $q = Delivery::with(['order:id,reference,customer_name,district,landmark,amount_due', 'courier:id,name'])->latest('id');
        if ($s = $r->query('status')) $q->where('status', $s);
        if ($s = $r->query('courier_id')) $q->where('courier_id', $s);
        return $q->paginate(20);
    }

    public function show(int $id) { return Delivery::with(['order.items', 'courier', 'events'])->findOrFail($id); }

    public function vendorConfirm(Request $r, int $id)
    {
        return $this->svc->vendorConfirm(Delivery::findOrFail($id), $r->user(), $r->input('comment'));
    }

    public function returnToVendor(Request $r, int $id)
    {
        return $this->svc->returnToVendor(Delivery::findOrFail($id), $r->user());
    }

    public function resolveIncident(Request $r, int $id)
    {
        return $this->svc->resolveIncident(Delivery::findOrFail($id), $r->user());
    }
}
