<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\ConfirmationSession;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private function period(Request $r): array
    {
        $p = $r->query('period', '7d');
        $days = ['today' => 1, '7d' => 7, '30d' => 30][$p] ?? 7;
        return [Carbon::now()->startOfDay()->subDays($days - 1), $days];
    }

    /** Toutes les valeurs sont calculées depuis la base. "estimates" est clairement séparé de "measured". */
    public function summary(Request $r)
    {
        [$from, $days] = $this->period($r);
        $orders = Order::where('created_at', '>=', $from)->get(['id', 'created_at', 'confirmation_status', 'delivery_status', 'amount_due', 'risk_level']);
        $by = fn ($f, $v) => $orders->where($f, $v)->count();
        $total = $orders->count();
        $confirmed = $by('confirmation_status', 'confirmed');
        $delivered = $by('delivery_status', 'delivered');
        $failed = $by('delivery_status', 'failed') + $by('delivery_status', 'returned');

        $recoveredIds = ConfirmationSession::whereIn('order_id', $orders->pluck('id'))->where('status', 'completed')->where('reminders_sent', '>', 0)->pluck('order_id');
        $recoveredAmount = (int) $orders->whereIn('id', $recoveredIds)->sum('amount_due');
        $rate = (float) BusinessSetting::read('estimated_failure_rate', 0.3);

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $from->copy()->addDays($i);
            $day = $orders->filter(fn ($o) => $o->created_at->isSameDay($d));
            $series[] = ['date' => $d->toDateString(), 'orders' => $day->count(), 'confirmed' => $day->where('confirmation_status', 'confirmed')->count(),
                'delivered' => $day->where('delivery_status', 'delivered')->count(), 'failed' => $day->whereIn('delivery_status', ['failed', 'returned'])->count()];
        }

        return [
            'period' => ['from' => $from->toDateString(), 'days' => $days],
            'measured' => [
                'orders_total' => $total,
                'orders_today' => Order::whereDate('created_at', today())->count(),
                'pending' => $orders->whereIn('confirmation_status', ['pending', 'message_sent', 'awaiting_reply'])->count(),
                'confirmed' => $confirmed, 'to_verify' => $by('confirmation_status', 'to_verify'),
                'cancelled' => $by('confirmation_status', 'cancelled'), 'expired' => $by('confirmation_status', 'expired'),
                'out_for_delivery' => $by('delivery_status', 'out_for_delivery'), 'delivered' => $delivered, 'failed' => $failed,
                'confirmation_rate' => $total ? round($confirmed / $total * 100, 1) : null,
                'delivery_success_rate' => ($delivered + $failed) ? round($delivered / ($delivered + $failed) * 100, 1) : null,
                'recovered_orders' => $recoveredIds->count(), 'recovered_amount' => $recoveredAmount,
            ],
            'estimates' => [
                'avoided_losses_xof' => (int) round($recoveredAmount * $rate),
                'assumption' => "Estimation : montant récupéré × taux d'échec supposé ($rate). Ce n'est pas une mesure.",
            ],
            'definitions' => ['confirmation_rate' => 'commandes confirmées ÷ commandes créées sur la période',
                'delivery_success_rate' => 'livrées ÷ (livrées + échouées + retournées)', 'recovered_orders' => 'confirmées après au moins une relance (mesuré)'],
            'series' => $series,
            'to_verify_list' => Order::whereIn('risk_level', ['medium', 'high'])->whereNotIn('confirmation_status', ['confirmed', 'cancelled'])->latest('id')->limit(5)
                ->get(['id', 'reference', 'customer_name', 'risk_level', 'confirmation_status']),
        ];
    }

    public function report(Request $r)
    {
        [$from] = $this->period($r);
        $orders = Order::where('created_at', '>=', $from);
        return [
            'by_channel' => (clone $orders)->selectRaw('channel, count(*) as n')->groupBy('channel')->pluck('n', 'channel'),
            'by_confirmation' => (clone $orders)->selectRaw('confirmation_status, count(*) as n')->groupBy('confirmation_status')->pluck('n', 'confirmation_status'),
            'by_risk' => (clone $orders)->selectRaw('risk_level, count(*) as n')->groupBy('risk_level')->pluck('n', 'risk_level'),
            'failures_by_reason' => Delivery::where('created_at', '>=', $from)->where('status', 'failed')->selectRaw('failure_reason, count(*) as n')->groupBy('failure_reason')->pluck('n', 'failure_reason'),
            'top_products' => OrderItem::where('created_at', '>=', $from)->selectRaw('name, sum(quantity) as qty, sum(line_total) as revenue')->groupBy('name')->orderByDesc('qty')->limit(10)->get(),
            'by_courier' => Delivery::with('courier:id,name')->where('created_at', '>=', $from)->selectRaw('courier_id, status, count(*) as n')->groupBy('courier_id', 'status')->get(),
        ];
    }
}
