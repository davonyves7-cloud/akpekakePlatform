<?php

namespace App\Support;

use App\Models\Business;

/** Boutique courante pour la requête. Aucune boutique = aucune donnée (deny par défaut). */
class Tenant
{
    private static ?Business $business = null;

    public static function set(?Business $b): void { self::$business = $b; }
    public static function business(): ?Business { return self::$business; }
    public static function id(): ?int { return self::$business?->id; }
    public static function forget(): void { self::$business = null; }

    public static function run(Business $b, callable $fn)
    {
        $prev = self::$business;
        self::$business = $b;
        try { return $fn(); } finally { self::$business = $prev; }
    }
}
