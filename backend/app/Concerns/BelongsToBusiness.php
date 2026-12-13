<?php

namespace App\Concerns;

use App\Models\Business;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope('business', function (Builder $q) {
            $id = Tenant::id();
            $id === null ? $q->whereRaw('1 = 0') : $q->where($q->getModel()->getTable().'.business_id', $id);
        });
        static::creating(function ($m) {
            if (empty($m->business_id) && Tenant::id()) {
                $m->business_id = Tenant::id();
            }
        });
    }

    public function business() { return $this->belongsTo(Business::class); }
}
