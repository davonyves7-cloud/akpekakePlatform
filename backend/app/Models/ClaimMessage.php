<?php

namespace App\Models;

use App\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class ClaimMessage extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['id'];

    public function user() { return $this->belongsTo(User::class); }
}
