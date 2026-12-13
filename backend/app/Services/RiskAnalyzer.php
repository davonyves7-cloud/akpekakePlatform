<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\ConfirmationSession;
use App\Models\Delivery;
use App\Models\Order;
use App\Support\Phone;

/** Analyse de risque explicable et configurable. Ne qualifie jamais un client de "fraudeur". */
class RiskAnalyzer
{
    public const DEFAULTS = [
        'weights' => ['phone_incomplete' => 3, 'missing_district' => 1, 'missing_landmark' => 1, 'vague_address' => 1,
            'no_reply' => 2, 'many_changes' => 1, 'no_availability' => 1, 'failed_history' => 2],
        'medium' => 2, 'high' => 4, 'many_changes_from' => 3, 'failed_history_from' => 2,
    ];

    public const LABELS = [
        'phone_incomplete' => 'Numéro de téléphone incomplet',
        'missing_district' => 'Quartier manquant',
        'missing_landmark' => 'Point de repère manquant',
        'vague_address' => 'Adresse imprécise',
        'no_reply' => 'Le client n’a pas répondu aux messages',
        'many_changes' => 'Commande modifiée plusieurs fois',
        'no_availability' => 'Disponibilité non renseignée',
        'failed_history' => 'Plusieurs livraisons échouées documentées par la boutique',
    ];

    public static function rules(): array
    {
        $custom = BusinessSetting::read('risk_rules', []);
        return array_replace_recursive(self::DEFAULTS, is_array($custom) ? $custom : []);
    }

    /** @return array{level:string,score:int,reasons:array} */
    public function evaluate(Order $o, ?array $rules = null): array
    {
        $r = $rules ?? self::rules();
        $w = $r['weights'];
        $hits = [];
        $add = function (string $k, ?string $info = null) use (&$hits, $w) {
            $hits[] = ['code' => $k, 'label' => self::LABELS[$k], 'points' => (int) ($w[$k] ?? 0), 'info' => $info];
        };

        if (! Phone::isValid($o->customer_phone)) $add('phone_incomplete');
        if (blank($o->district)) $add('missing_district');
        if (blank($o->landmark)) $add('missing_landmark');
        if (blank($o->landmark) && mb_strlen((string) $o->address) < 5) $add('vague_address');
        if (blank($o->availability)) $add('no_availability');
        if ($o->change_count >= $r['many_changes_from']) $add('many_changes');

        $silent = $o->exists && (
            $o->confirmation_status === 'expired' ||
            (in_array($o->confirmation_status, ['message_sent', 'awaiting_reply'], true)
                && ConfirmationSession::where('order_id', $o->id)->where('reminders_sent', '>=', 1)->exists())
        );
        if ($silent) $add('no_reply');

        if ($o->customer_id) {
            $failed = Delivery::whereHas('order', fn ($q) => $q->where('customer_id', $o->customer_id))->where('status', 'failed')->count();
            if ($failed >= $r['failed_history_from']) {
                $add('failed_history', "$failed échecs");
            } elseif ($failed === 1) {
                $hits[] = ['code' => 'single_failure_info', 'label' => '1 livraison échouée antérieure (information, sans pénalité)', 'points' => 0, 'info' => null];
            }
        }

        $score = array_sum(array_column($hits, 'points'));
        $level = $score >= $r['high'] ? 'high' : ($score >= $r['medium'] ? 'medium' : 'low');
        return ['level' => $level, 'score' => $score, 'reasons' => $hits];
    }

    public function apply(Order $o): Order
    {
        $res = $this->evaluate($o);
        $o->forceFill(['risk_level' => $res['level'], 'risk_reasons' => $res['reasons']])->save();
        return $o;
    }
}
