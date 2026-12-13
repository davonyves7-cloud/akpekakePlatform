<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Services\RiskAnalyzer;
use App\Support\ActivityLogger;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function account(Request $r)
    {
        $d = $r->validate(['name' => 'sometimes|string|max:120', 'phone' => 'nullable|string|max:32',
            'current_password' => 'required_with:password|string', 'password' => ['sometimes', 'confirmed', Password::min(8)->letters()->numbers()]]);
        $u = $r->user();
        if (isset($d['password'])) {
            if (! Hash::check($d['current_password'], $u->password)) return response()->json(['message' => 'Mot de passe actuel incorrect.'], 422);
            $u->password = $d['password'];
        }
        $u->fill(array_intersect_key($d, array_flip(['name', 'phone'])))->save();
        return AuthController::payload($u);
    }

    public function business(Request $r)
    {
        $b = Tenant::business();
        $d = $r->validate(['name' => 'sometimes|string|max:120', 'phone' => 'nullable|string|max:32', 'address' => 'nullable|string|max:255']);
        $b->update($d);
        return $b;
    }

    public function riskRules(Request $r)
    {
        if ($r->isMethod('get')) return ['rules' => RiskAnalyzer::rules(), 'estimated_failure_rate' => BusinessSetting::read('estimated_failure_rate', 0.3)];
        $d = $r->validate(['weights' => 'sometimes|array', 'weights.*' => 'integer|min:0|max:10', 'medium' => 'sometimes|integer|min:1|max:20',
            'high' => 'sometimes|integer|min:1|max:30', 'estimated_failure_rate' => 'sometimes|numeric|between:0,1']);
        if (isset($d['estimated_failure_rate'])) { BusinessSetting::write('estimated_failure_rate', (float) $d['estimated_failure_rate']); unset($d['estimated_failure_rate']); }
        if ($d) BusinessSetting::write('risk_rules', array_replace_recursive(BusinessSetting::read('risk_rules', []) ?: [], $d));
        ActivityLogger::log('settings.risk_rules');
        return $this->riskRules(new Request());
    }
}
