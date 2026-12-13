<?php

namespace App\Models;

use App\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class DeliveryEvent extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['id'];

    public function delivery()
    {
        return $this->belongsTo(Delivery::class);
    }
}
