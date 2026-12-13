<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\DeliveryEvent;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DeliveryService
{
    public function __construct(private OrderService $orders, private ConfirmationEngine $engine, private Messenger $messenger, private RiskAnalyzer $risk) {}

    public function event(Delivery $d, string $type, ?User $u, ?string $note = null): void
    {
        DeliveryEvent::create(['delivery_id' => $d->id, 'type' => $type, 'user_id' => $u?->id, 'note' => $note]);
    }

    /** Départ en livraison : génère un code OTP et l'envoie au CLIENT (jamais affiché au livreur). */
    public function start(Delivery $d, ?User $u): Delivery
    {
        if ($d->status !== 'assigned') abort(422, 'Cette livraison ne peut pas être démarrée.');
        $otp = (string) random_int(1000, 9999);
        $d->update(['status' => 'out_for_delivery', 'otp_hash' => Hash::make($otp), 'otp_expires_at' => now()->addHours(24), 'otp_attempts' => 0]);
        $o = Order::find($d->order_id);
        $this->orders->setDelivery($o, 'out_for_delivery', $u);
        $conv = $this->engine->conversationFor($o);
        $this->messenger->send($conv, "Votre commande {$o->reference} est en route. Code de livraison : {$otp}. Ne le donnez au livreur qu’à la réception.", 'otp');
        $this->event($d, 'started', $u);
        return $d->fresh();
    }

    public function deliver(Delivery $d, string $otp, ?User $u, ?string $comment = null, bool $photoConsent = false): Delivery
    {
        if ($d->status !== 'out_for_delivery') abort(422, 'La livraison doit être en cours.');
        if ($d->otp_attempts >= 5) abort(429, 'Trop de tentatives. Contactez le vendeur.');
        if (! $d->otp_hash || ($d->otp_expires_at && $d->otp_expires_at->isPast())) abort(422, 'Code expiré. Contactez le vendeur.');
        if (! Hash::check($otp, $d->otp_hash)) {
            $d->increment('otp_attempts');
            $this->event($d, 'otp_wrong', $u);
            abort(422, 'Code incorrect.');
        }
        return $this->markDelivered($d, 'otp', $u, $comment, $photoConsent);
    }

    public function vendorConfirm(Delivery $d, ?User $u, ?string $comment = null): Delivery
    {
        if (! in_array($d->status, ['assigned', 'out_for_delivery'], true)) abort(422, 'Livraison non confirmable.');
        return $this->markDelivered($d, 'vendor', $u, $comment);
    }

    private function markDelivered(Delivery $d, string $by, ?User $u, ?string $comment, bool $photo = false): Delivery
    {
        return DB::transaction(function () use ($d, $by, $u, $comment, $photo) {
            $d->update(['status' => 'delivered', 'delivered_at' => now(), 'confirmed_by' => $by, 'comment' => $comment, 'photo_consent' => $photo, 'otp_hash' => null]);
            $this->orders->setDelivery(Order::find($d->order_id), 'delivered', $u, "Livrée (preuve : $by)");
            $this->event($d, 'delivered', $u, $comment);
            return $d->fresh();
        });
    }

    public function fail(Delivery $d, string $reason, ?string $comment, ?User $u): Delivery
    {
        if (! in_array($d->status, ['assigned', 'out_for_delivery'], true)) abort(422, 'Livraison non modifiable.');
        return DB::transaction(function () use ($d, $reason, $comment, $u) {
            $d->update(['status' => 'failed', 'failure_reason' => $reason, 'comment' => $comment, 'otp_hash' => null]);
            $o = Order::find($d->order_id);
            $this->orders->setDelivery($o, 'failed', $u, "Échec : $reason");
            $this->event($d, 'failed', $u, "$reason — $comment");
            $this->risk->apply($o->fresh());
            Notifier::push('delivery_failed', "Livraison échouée : {$o->reference}", "Motif : $reason");
            return $d->fresh();
        });
    }

    public function returnToVendor(Delivery $d, ?User $u): Delivery
    {
        if ($d->status !== 'failed') abort(422, 'Seule une livraison échouée peut être retournée.');
        $d->update(['status' => 'returned']);
        $this->orders->setDelivery(Order::find($d->order_id), 'returned', $u, 'Colis retourné au vendeur');
        $this->event($d, 'returned', $u);
        return $d->fresh();
    }

    public function resolveIncident(Delivery $d, ?User $u): Delivery
    {
        return DB::transaction(function () use ($d, $u) {
            $d = Delivery::lockForUpdate()->findOrFail($d->id);
            if ($d->status !== 'failed') abort(422, 'Seule une livraison échouée peut être traitée comme incident.');
            if ($d->events()->where('type', 'incident_resolved')->exists()) {
                abort(422, 'Cet incident a déjà été traité.');
            }
            $this->event($d, 'incident_resolved', $u, 'Incident traité par le vendeur');
            return $d->fresh();
        });
    }
}
