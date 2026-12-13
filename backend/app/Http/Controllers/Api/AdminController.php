<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AutomationScenario;
use App\Models\ChannelConnection;
use App\Models\Claim;
use App\Models\ClaimMessage;
use App\Models\Message;
use App\Models\WebhookEvent;
use App\Services\Notifier;
use App\Support\Tenant;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Administration de la plateforme. Volontairement AUCUN accès au contenu des conversations ni aux clients des boutiques :
 * seulement des agrégats (compteurs) et la gestion des comptes, offres et paiements.
 */
class AdminController extends Controller
{
    public function stats()
    {
        return [
            'businesses' => Business::count(), 'active_businesses' => Business::where('status', 'active')->count(),
            'suspended_businesses' => Business::where('status', 'suspended')->count(),
            'paid_subscriptions' => Subscription::withoutGlobalScopes()->where('status', 'active')->where('activation_type', 'paid')
                ->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->count(),
            'orders_total' => Order::withoutGlobalScopes()->count(),
            'revenue_xof' => (int) Payment::withoutGlobalScopes()->where('status', 'paid')->sum('amount'),
            'pending_payments' => Payment::withoutGlobalScopes()->where('status', 'pending')->count(),
        ];
    }

    public function businesses(Request $r)
    {
        $q = Business::with('owner:id,name,email')->latest('id');
        if ($s = trim((string) $r->query('q'))) {
            $q->where(function ($query) use ($s) {
                $query->where('name', 'like', "%$s%")
                    ->orWhereHas('owner', fn ($owner) => $owner->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%"));
            });
        }
        if ($status = $r->query('status')) {
            $r->validate(['status' => 'in:active,suspended']);
            $q->where('status', $status);
        }
        return $q->paginate(20)->through(function ($b) {
            $sub = $b->activeSubscription();
            return $b->setAttribute('plan', $sub?->plan?->name)->setAttribute('subscription_ends_at', $sub?->ends_at)
                ->setAttribute('orders_count', Order::withoutGlobalScopes()->where('business_id', $b->id)->count());
        });
    }

    public function setStatus(Request $r, int $id)
    {
        $d = $r->validate(['status' => 'required|in:active,suspended']);
        $b = Business::findOrFail($id);
        $b->update($d);
        ActivityLogger::log('admin.business_'.$d['status'], $b);
        return $b;
    }

    public function plans() { return SubscriptionPlan::orderBy('position')->get(); }

    public function savePlan(Request $r, ?int $id = null)
    {
        $d = $r->validate(['slug' => 'required_without:id|string|max:40', 'name' => 'required|string|max:80',
            'description' => 'nullable|string|max:500', 'price_xof' => 'required|integer|min:0',
            'duration_days' => 'sometimes|integer|min:1|max:3650', 'max_orders_per_month' => 'nullable|integer|min:1',
            'features' => 'array', 'features.*' => 'string|max:40', 'is_active' => 'boolean', 'position' => 'integer']);
        $plan = $id ? tap(SubscriptionPlan::findOrFail($id))->update($d) : SubscriptionPlan::create($d);
        ActivityLogger::log('admin.plan_saved', $plan);
        return $plan;
    }

    public function payments(Request $r)
    {
        $d = $r->validate(['business_id' => 'nullable|integer|exists:businesses,id']);
        $q = Payment::withoutGlobalScopes()->with(['plan:id,name'])->latest('id');
        if (! empty($d['business_id'])) $q->where('business_id', $d['business_id']);
        return $q->paginate(30)->through(fn ($p) => $p->setAttribute('business_name', Business::find($p->business_id)?->name));
    }

    /** Enregistre un paiement REÇU HORS PLATEFORME (espèces, virement, Mobile Money manuel). Aucun paiement n'est simulé. */
    public function recordPayment(Request $r)
    {
        $d = $r->validate(['business_id' => 'required|integer|exists:businesses,id', 'plan_id' => 'required|integer|exists:subscription_plans,id',
            'provider' => 'required|in:flooz,tmoney,manual', 'provider_ref' => 'required|string|max:120', 'months' => 'integer|min:1|max:24']);
        $plan = SubscriptionPlan::findOrFail($d['plan_id']);
        if ($plan->price_xof < 1) abort(422, 'Un forfait gratuit ne peut pas être enregistré comme un paiement.');
        return DB::transaction(function () use ($d, $plan) {
            Business::whereKey($d['business_id'])->lockForUpdate()->firstOrFail();
            $months = $d['months'] ?? 1;
            $startsAt = now();
            Subscription::withoutGlobalScopes()->where('business_id', $d['business_id'])->where('status', 'active')->update(['status' => 'cancelled']);
            $sub = Subscription::withoutGlobalScopes()->create(['business_id' => $d['business_id'], 'plan_id' => $plan->id, 'status' => 'active',
                'activation_type' => 'paid', 'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addDays($plan->duration_days * $months)]);
            $p = Payment::withoutGlobalScopes()->create(['business_id' => $d['business_id'], 'plan_id' => $plan->id, 'subscription_id' => $sub->id,
                'amount' => $plan->price_xof * $months, 'provider' => $d['provider'], 'provider_ref' => $d['provider_ref'], 'status' => 'paid', 'paid_at' => now(),
                'meta' => ['recorded_manually_by' => request()->user()->id]]);
            ActivityLogger::log('admin.payment_recorded', $p);
            return response()->json($p, 201);
        });
    }

    public function updatePayment(Request $r, int $id)
    {
        $d = $r->validate(['status' => 'required|in:pending,paid,failed,expired,refunded']);
        $p = Payment::withoutGlobalScopes()->findOrFail($id);
        $p->update($d);
        ActivityLogger::log('admin.payment_'.$d['status'], $p);
        return $p;
    }

    public function logs(Request $r)
    {
        $d = $r->validate([
            'q' => 'nullable|string|max:120',
            'type' => 'nullable|string|max:80',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);
        $q = ActivityLog::with('user:id,name,email')->latest('id');
        if (! empty($d['type'])) $q->where('action', 'like', $d['type'].'%');
        if (! empty($d['date_from'])) $q->whereDate('created_at', '>=', $d['date_from']);
        if (! empty($d['date_to'])) $q->whereDate('created_at', '<=', $d['date_to']);
        if (! empty($d['q'])) {
            $search = $d['q'];
            $q->where(function ($query) use ($search) {
                $query->where('action', 'like', "%$search%")
                    ->orWhere('subject_type', 'like', "%$search%")
                    ->orWhere('subject_id', 'like', "%$search%")
                    ->orWhere('business_id', 'like', "%$search%")
                    ->orWhere('ip', 'like', "%$search%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%"));
            });
        }
        return $q->paginate($d['per_page'] ?? 50);
    }

    public function users(Request $r)
    {
        $q = User::latest('id');
        if ($s = $r->query('role')) $q->where('role', $s);
        return $q->paginate(30, ['id', 'name', 'email', 'role', 'is_active', 'created_at']);
    }

    public function setUserActive(Request $r, int $id)
    {
        $d = $r->validate(['is_active' => 'required|boolean']);
        $u = User::findOrFail($id);
        if ($u->id === $r->user()->id) abort(422, 'Vous ne pouvez pas désactiver votre propre compte.');
        $u->update($d);
        if (! $d['is_active']) $u->tokens()->delete();
        ActivityLogger::log($d['is_active'] ? 'admin.user_reactivated' : 'admin.user_suspended', $u);
        return $u->only(['id', 'name', 'is_active']);
    }

    /** État de configuration des services externes. Ne renvoie JAMAIS de secret. */
    public function services()
    {
        return [
            ['key' => 'whatsapp_app_secret', 'label' => 'WhatsApp — secret de l’application Meta', 'configured' => (bool) config('services.whatsapp.app_secret')],
            ['key' => 'whatsapp_verify_token', 'label' => 'WhatsApp — jeton de vérification du webhook', 'configured' => (bool) config('services.whatsapp.verify_token')],
            ['key' => 'whatsapp_template', 'label' => 'WhatsApp — modèle de confirmation approuvé', 'configured' => (bool) config('services.whatsapp.confirmation_template')],
            ['key' => 'mobile_money', 'label' => 'Mobile Money (Flooz / TMoney)', 'configured' => false, 'message' => 'Aucun adaptateur de paiement Mobile Money n’est disponible. Aucun paiement ne peut être lancé en ligne.'],
            ['key' => 'mail', 'label' => 'Email (réinitialisation mot de passe)', 'configured' => config('mail.default') !== 'log'],
        ];
    }

    /** Pilotage global : uniquement des compteurs. Aucun contenu de message, aucun client. */
    public function messagesOverview()
    {
        $m = fn (array $st) => Message::withoutGlobalScopes()->whereIn('status', $st)->count();
        return [
            'messages' => ['sent' => $m(['sent', 'delivered', 'read']), 'failed' => $m(['failed']), 'simulated' => $m(['simulated']), 'received' => $m(['received'])],
            'active_scenarios' => AutomationScenario::withoutGlobalScopes()->where('is_active', true)->count(),
            'connections' => ChannelConnection::withoutGlobalScopes()->with('business:id,name')->get()->map(fn ($c) => ['business' => $c->business?->name, 'status' => $c->status]),
            'webhooks' => ['valid' => WebhookEvent::where('signature_valid', true)->count(),
                'invalid' => ActivityLog::where('action', 'webhook.invalid_signature')->count(), 'errors' => WebhookEvent::whereNotNull('error')->count()],
        ];
    }

    public function subscriptions(Request $r)
    {
        $d = $r->validate([
            'status' => 'nullable|in:active,expired,pending,manual,paid',
            'q' => 'nullable|string|max:120',
            'plan_id' => 'nullable|integer|exists:subscription_plans,id',
            'ends_from' => 'nullable|date_format:Y-m-d',
            'ends_to' => 'nullable|date_format:Y-m-d|after_or_equal:ends_from',
        ]);
        $filter = $d['status'] ?? null;
        $search = trim((string) ($d['q'] ?? ''));
        $planId = $d['plan_id'] ?? null;
        $endsFrom = $d['ends_from'] ?? null;
        $endsTo = $d['ends_to'] ?? null;
        $rows = Business::with('owner:id,name,email')->latest('id')->get()->map(function ($b) {
            $active = $b->activeSubscription();
            $last = $active ?: Subscription::withoutGlobalScopes()->with('plan')->where('business_id', $b->id)->latest('starts_at')->first();
            $pendingPayment = Payment::withoutGlobalScopes()->where('business_id', $b->id)->where('status', 'pending')->exists();
            $subscriptionStatus = $active ? 'active' : (
                $pendingPayment || ! $last || $last->status === 'pending' ? 'pending' :
                ($last->status === 'cancelled' ? 'cancelled' : 'expired')
            );
            return ['business_id' => $b->id, 'business_slug' => $b->slug, 'business' => $b->name,
                'owner' => $b->owner?->name, 'owner_email' => $b->owner?->email, 'business_status' => $b->status,
                'subscription_id' => $last?->id, 'plan_id' => $last?->plan_id, 'plan' => $last?->plan?->name,
                'activation_type' => $last?->activation_type ?? 'none', 'subscription_status' => $subscriptionStatus,
                'state' => $subscriptionStatus === 'active' ? 'active' : ($subscriptionStatus === 'pending' ? 'pending' : 'expired'),
                'starts_at' => $last?->starts_at, 'ends_at' => $last?->ends_at, 'limit' => $last?->plan?->max_orders_per_month,
                'orders_this_month' => Order::withoutGlobalScopes()->where('business_id', $b->id)->where('created_at', '>=', now()->startOfMonth())->count()];
        })->filter(function ($row) use ($filter, $search, $planId, $endsFrom, $endsTo) {
            $matchesStatus = match ($filter) {
                'active', 'expired', 'pending' => $row['subscription_status'] === $filter,
                'manual', 'paid' => $row['activation_type'] === $filter,
                default => true,
            };
            if (! $matchesStatus) return false;
            if ($planId && (int) $row['plan_id'] !== (int) $planId) return false;
            $endsAt = $row['ends_at']?->toDateString();
            if ($endsFrom && (! $endsAt || $endsAt < $endsFrom)) return false;
            if ($endsTo && (! $endsAt || $endsAt > $endsTo)) return false;
            if ($search === '') return true;
            foreach ([$row['business'], $row['business_slug'], $row['business_id'], $row['owner'], $row['owner_email']] as $value) {
                if ($value !== null && stripos((string) $value, $search) !== false) return true;
            }
            return false;
        })->values();
        $page = max(1, (int) $r->query('page', 1));
        return new LengthAwarePaginator($rows->forPage($page, 20)->values(), $rows->count(), 20, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $r->query(),
        ]);
    }

    public function manualSubscription(Request $r, int $businessId)
    {
        $d = $r->validate([
            'action' => 'required|in:activate,extend,change,deactivate',
            'plan_id' => 'required_if:action,activate,change|integer|exists:subscription_plans,id',
            'duration_days' => 'required_unless:action,deactivate|integer|min:1|max:3650',
            'reason' => 'nullable|in:trial,promotion,partnership,complimentary,other',
            'reason_details' => 'required_if:reason,other|nullable|string|max:160',
            'comment' => 'nullable|string|max:2000',
        ]);

        return DB::transaction(function () use ($r, $businessId, $d) {
            $business = Business::whereKey($businessId)->lockForUpdate()->firstOrFail();
            $now = now();

            if ($d['action'] === 'deactivate') {
                $subscription = Subscription::withoutGlobalScopes()
                    ->where('business_id', $business->id)->where('status', 'active')
                    ->where('starts_at', '<=', $now)
                    ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $now))
                    ->lockForUpdate()->latest('starts_at')->first();
                if (! $subscription) abort(422, 'Cette boutique n’a pas d’abonnement actif à désactiver.');
                $subscription->update(['status' => 'cancelled']);
                $event = $this->recordSubscriptionEvent($business, $subscription, $r->user(), 'deactivated', $d);
                ActivityLogger::log('admin.subscription_deactivated', $event);
                return response()->json(['subscription' => $subscription->load('plan'), 'event' => $event]);
            }

            if ($d['action'] === 'extend') {
                $subscription = Subscription::withoutGlobalScopes()
                    ->where('business_id', $business->id)->where('status', 'active')
                    ->where('activation_type', 'manual')->where('starts_at', '<=', $now)
                    ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $now))
                    ->lockForUpdate()->latest('starts_at')->first();
                if (! $subscription) abort(422, 'Seul un abonnement manuel actif peut être prolongé.');
                $end = $subscription->ends_at && $subscription->ends_at->greaterThan($now)
                    ? $subscription->ends_at->copy() : $now->copy();
                $subscription->update(['ends_at' => $end->addDays((int) $d['duration_days'])]);
                $event = $this->recordSubscriptionEvent($business, $subscription, $r->user(), 'extended', $d);
                ActivityLogger::log('admin.subscription_extended', $event, ['duration_days' => (int) $d['duration_days']]);
                return response()->json(['subscription' => $subscription->load('plan'), 'event' => $event]);
            }

            $plan = SubscriptionPlan::whereKey($d['plan_id'])->where('is_active', true)->first();
            if (! $plan) abort(422, 'Ce forfait est inactif ou indisponible.');

            $action = $d['action'] === 'change' ? 'changed' : 'activated';
            Subscription::withoutGlobalScopes()
                ->where('business_id', $business->id)->where('status', 'active')
                ->update(['status' => 'cancelled']);
            $subscription = Subscription::withoutGlobalScopes()->create([
                'business_id' => $business->id, 'plan_id' => $plan->id, 'status' => 'active',
                'activation_type' => 'manual', 'starts_at' => $now,
                'ends_at' => $now->copy()->addDays((int) $d['duration_days']),
            ]);
            $event = $this->recordSubscriptionEvent($business, $subscription, $r->user(), $action, $d);
            ActivityLogger::log('admin.subscription_'.$action, $event, ['duration_days' => (int) $d['duration_days']]);
            return response()->json(['subscription' => $subscription->load('plan'), 'event' => $event], 201);
        });
    }

    public function subscriptionHistory(int $businessId)
    {
        Business::findOrFail($businessId);
        return SubscriptionEvent::with(['plan:id,name', 'admin:id,name'])
            ->where('business_id', $businessId)->latest('id')->paginate(30);
    }

    private function recordSubscriptionEvent(Business $business, Subscription $subscription, User $admin, string $action, array $data): SubscriptionEvent
    {
        return SubscriptionEvent::create([
            'business_id' => $business->id, 'subscription_id' => $subscription->id, 'plan_id' => $subscription->plan_id,
            'admin_id' => $admin->id, 'action' => $action, 'activation_type' => $subscription->activation_type,
            'starts_at' => $subscription->starts_at, 'ends_at' => $subscription->ends_at,
            'reason' => $data['reason'] ?? null, 'reason_details' => $data['reason_details'] ?? null,
            'comment' => $data['comment'] ?? null,
        ]);
    }

    public function claims(Request $r)
    {
        $q = Claim::withoutGlobalScopes()->with('business:id,name')->withCount('messages')->latest('id');
        if ($s = $r->query('status')) $q->where('status', $s);
        return $q->paginate(20);
    }

    public function claimShow(int $id)
    {
        return Claim::withoutGlobalScopes()->with(['business:id,name', 'messages' => fn ($q) => $q->withoutGlobalScopes()->orderBy('id'), 'messages.user:id,name'])->findOrFail($id);
    }

    public function claimReply(Request $r, int $id)
    {
        $d = $r->validate(['body' => 'required|string|max:3000']);
        $c = Claim::withoutGlobalScopes()->findOrFail($id);
        ClaimMessage::withoutGlobalScopes()->create(['business_id' => $c->business_id, 'claim_id' => $c->id, 'user_id' => $r->user()->id, 'author_role' => 'admin', 'body' => $d['body']]);
        if ($c->status === 'open') $c->update(['status' => 'in_progress']);
        $this->notifyClaim($c, 'Réponse à votre réclamation');
        ActivityLogger::log('admin.claim_replied', $c);
        return $this->claimShow($id);
    }

    public function claimStatus(Request $r, int $id)
    {
        $d = $r->validate(['status' => 'required|in:open,in_progress,resolved']);
        $c = Claim::withoutGlobalScopes()->findOrFail($id);
        $c->update(['status' => $d['status'], 'resolved_at' => $d['status'] === 'resolved' ? now() : null]);
        $this->notifyClaim($c, 'Statut de votre réclamation mis à jour');
        ActivityLogger::log('admin.claim_status_'.$d['status'], $c);
        return $this->claimShow($id);
    }

    private function notifyClaim(Claim $c, string $title): void
    {
        $b = Business::find($c->business_id);
        if ($b) Tenant::run($b, fn () => Notifier::push('claim_updated', $title, "{$c->number} · {$c->subject}"));
    }
}
