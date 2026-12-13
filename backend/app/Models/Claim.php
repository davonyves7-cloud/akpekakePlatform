<?php

namespace App\Models;

use App\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class Claim extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['id'];

    protected function casts(): array { return ['resolved_at' => 'datetime']; }

    public function messages() { return $this->hasMany(ClaimMessage::class)->orderBy('id'); }
    public function user() { return $this->belongsTo(User::class); }
}
