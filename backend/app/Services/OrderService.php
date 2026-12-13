<?php

namespace App\Services;

use App\Models\ConfirmationSession;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryAddress;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Phone;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private RiskAnalyzer $risk) {}

    public function history(Order $o, string $type, ?string $from, ?string $to, ?User $u, ?string $note = null): void
    {
        OrderStatusHistory::create(['order_id' => $o->id, 'type' => $type, 'from_status' => $from, 'to_status' => $to, 'user_id' => $u?->id, 'note' => $note]);
    }

    public function create(array $d, ?User $u): Order
    {
        $b = Tenant::business();
        $plan = $b->activeSubscription()?->plan;
        if ($plan?->max_orders_per_month) {
            $count = Order::where('created_at', '>=', now()->startOfMonth())->count();
            if ($count >= $plan->max_orders_per_month) {
                abort(response()->json(['message' => "Limite de {$plan->max_orders_per_month} commandes/mois atteinte pour votre offre.", 'code' => 'quota_reached'], 403));
            }
        }

        return DB::transaction(function () use ($d, $u) {
            $phone = Phone::normalize($d['customer_phone']);
            $customer = Customer::firstOrNew(['phone' => $phone]);
            $customer->fill(['name' => $d['customer_name'] ?? $customer->name ?? 'Client']);
            foreach (['address', 'district', 'landmark'] as $f) {
                if (! empty($d[$f])) $customer->{$f} = $d[$f];
            }
            $customer->last_order_at = now();
            $customer->save();

            [$items, $subtotal] = $this->buildItems($d['items']);
            $fee = (int) ($d['delivery_fee'] ?? 0);
            $total = $subtotal + $fee;
            $seq = ((int) Order::max('seq')) + 1;

            $o = Order::create([
                'seq' => $seq, 'reference' => 'AK-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
                'customer_id' => $customer->id, 'customer_name' => $customer->name, 'customer_phone' => $phone,
                'channel' => $d['channel'] ?? 'manual', 'subtotal' => $subtotal, 'delivery_fee' => $fee, 'total' => $total,
                'amount_due' => $d['amount_due'] ?? $total, 'address' => $d['address'] ?? null, 'district' => $d['district'] ?? null,
                'landmark' => $d['landmark'] ?? null, 'latitude' => $d['latitude'] ?? null, 'longitude' => $d['longitude'] ?? null,
                'gps_consent' => (bool) ($d['gps_consent'] ?? false), 'desired_delivery_at' => $d['desired_delivery_at'] ?? null,
                'availability' => $d['availability'] ?? null, 'notes' => $d['notes'] ?? null, 'created_by' => $u?->id,
            ]);
            $o->items()->createMany($items);
            DeliveryAddress::create(['order_id' => $o->id, 'address' => $o->address, 'district' => $o->district, 'landmark' => $o->landmark,
                'latitude' => $o->latitude, 'longitude' => $o->longitude, 'gps_consent' => $o->gps_consent]);
            $this->history($o, 'confirmation', null, 'pending', $u, 'Commande créée');
            $this->history($o, 'delivery', null, 'not_prepared', $u);
            $this->risk->apply($o);
            ActivityLogger::log('order.created', $o, [], $u);
            return $o->load('items');
        });
    }

    public function update(Order $o, array $d, ?User $u): Order
    {
        if (in_array($o->delivery_status, ['out_for_delivery', 'delivered'], true)) {
            abort(422, 'Cette commande ne peut plus être modifiée (livraison en cours ou terminée).');
        }
        return DB::transaction(function () use ($o, $d, $u) {
            $changes = [];
            foreach (['customer_name', 'address', 'district', 'landmark', 'availability', 'notes', 'desired_delivery_at', 'channel', 'latitude', 'longitude', 'gps_consent'] as $f) {
                if (array_key_exists($f, $d) && $d[$f] != $o->{$f}) { $changes[] = $f; $o->{$f} = $d[$f]; }
            }
            if (array_key_exists('customer_phone', $d)) {
                $p = Phone::normalize($d['customer_phone']);
                if ($p !== $o->customer_phone) { $changes[] = 'customer_phone'; $o->customer_phone = $p; }
            }
            if (isset($d['items'])) {
                [$items, $subtotal] = $this->buildItems($d['items']);
                $o->items()->delete();
                $o->items()->createMany($items);
                $o->subtotal = $subtotal;
                $changes[] = 'items';
            }
            if (array_key_exists('delivery_fee', $d)) { $o->delivery_fee = (int) $d['delivery_fee']; $changes[] = 'delivery_fee'; }
            $o->total = $o->subtotal + $o->delivery_fee;
            $o->amount_due = $d['amount_due'] ?? $o->total;
            if ($changes) {
                $o->change_count++;
                $this->history($o, 'edit', null, null, $u, 'Modifié : '.implode(', ', $changes));
            }
            $o->save();
            $this->risk->apply($o);
            return $o->load('items');
        });
    }

    private function buildItems(array $rows): array
    {
        $items = []; $subtotal = 0;
        foreach ($rows as $r) {
            $p = ! empty($r['product_id']) ? Product::find($r['product_id']) : null;
            $qty = max(1, (int) $r['quantity']);
            $unit = (int) ($r['unit_price'] ?? $p?->price ?? 0);
            $name = $r['name'] ?? $p?->name ?? 'Article';
            $line = $qty * $unit;
            $items[] = ['product_id' => $p?->id, 'name' => $name, 'quantity' => $qty, 'unit_price' => $unit, 'line_total' => $line];
            $subtotal += $line;
        }
        return [$items, $subtotal];
    }

    public function setConfirmation(Order $o, string $to, ?User $u, ?string $note = null): Order
    {
        $from = $o->confirmation_status;
        if ($from === $to) return $o;
        $o->confirmation_status = $to;
        $o->save();
        $this->history($o, 'confirmation', $from, $to, $u, $note);
        return $o;
    }

    public function setDelivery(Order $o, string $to, ?User $u, ?string $note = null): Order
    {
        $from = $o->delivery_status;
        if ($from === $to) return $o;
        $o->delivery_status = $to;
        $o->save();
        $this->history($o, 'delivery', $from, $to, $u, $note);
        return $o;
    }

    public function cancel(Order $o, ?User $u, ?string $note = null): Order
    {
        if (in_array($o->delivery_status, ['out_for_delivery', 'delivered'], true)) abort(422, 'Livraison en cours ou terminée : annulation impossible.');
        ConfirmationSession::where('order_id', $o->id)->where('status', 'active')->update(['status' => 'cancelled']); // stoppe les relances
        return $this->setConfirmation($o, 'cancelled', $u, $note);
    }

    /** Validation humaine : le vendeur confirme lui-même (ex. confirmation par téléphone). */
    public function validateManually(Order $o, ?User $u, ?string $note = null): Order
    {
        ConfirmationSession::where('order_id', $o->id)->where('status', 'active')->update(['status' => 'manual']);
        return $this->setConfirmation($o, 'confirmed', $u, $note ?: 'Validée manuellement par le vendeur');
    }

    public function assign(Order $o, Courier $c, ?User $u): Delivery
    {
        return DB::transaction(function () use ($o, $c, $u) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            $c = Courier::lockForUpdate()->findOrFail($c->id);
            if ($o->confirmation_status !== 'confirmed') abort(422, 'Seule une commande confirmée peut être attribuée à un livreur.');
            if (! $c->is_active) abort(422, 'Livreur désactivé.');
            if (in_array($o->delivery_status, ['out_for_delivery', 'delivered'], true)) abort(422, 'Livraison déjà en cours ou terminée.');
            $d = Delivery::where('order_id', $o->id)->whereIn('status', ['assigned', 'failed'])->latest()->first();
            $d = $d && $d->status === 'assigned' ? tap($d)->update(['courier_id' => $c->id]) : Delivery::create(['order_id' => $o->id, 'courier_id' => $c->id, 'status' => 'assigned']);
            $o->courier_id = $c->id;
            $o->save();
            $this->setDelivery($o, 'assigned', $u, "Affectée à {$c->name}");
            ActivityLogger::log('order.assigned', $o, ['courier' => $c->id], $u);
            return $d;
        });
    }
}
