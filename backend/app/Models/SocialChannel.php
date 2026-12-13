<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialChannel extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'supports_messaging' => 'boolean',
        ];
    }
}
