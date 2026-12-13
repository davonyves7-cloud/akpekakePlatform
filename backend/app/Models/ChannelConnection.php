<?php

namespace App\Models;

use App\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class ChannelConnection extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['id'];
    protected $hidden = ['access_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'settings' => 'array',
        ];
    }

    public function channel()
    {
        return $this->belongsTo(SocialChannel::class, 'social_channel_id');
    }
}
