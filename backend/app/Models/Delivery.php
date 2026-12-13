<?php

namespace App\Models;

use App\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class Delivery extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['id'];
    protected $hidden = ['otp_hash'];

    protected function casts(): array
    {
        return [
            'otp_expires_at' => 'datetime',
            'delivered_at' => 'datetime',
            'photo_consent' => 'boolean',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function courier()
    {
        return $this->belongsTo(Courier::class);
    }

    public function events()
    {
        return $this->hasMany(DeliveryEvent::class);
    }
}
