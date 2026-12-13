<?php

namespace App\Models;

use App\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['id'];

    protected function casts(): array { return ['value' => 'array']; }

    public static function read(string $key, $default = null)
    {
        $row = static::where('key', $key)->first();
        return $row ? ($row->value['v'] ?? $default) : $default;
    }

    public static function write(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => ['v' => $value]]);
    }
}
