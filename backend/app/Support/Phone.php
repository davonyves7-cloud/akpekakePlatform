<?php

namespace App\Support;

class Phone
{
    /** Normalise vers le format international sans espaces, ex. +22890123456. Numéro local togolais à 8 chiffres complété. */
    public static function normalize(?string $raw, string $dial = '228'): string
    {
        $raw = trim((string) $raw);
        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === '') return '';
        if (str_starts_with($raw, '+')) return '+'.$digits;
        if (str_starts_with($digits, '00')) return '+'.substr($digits, 2);
        if (strlen($digits) === 8) return '+'.$dial.$digits;
        return '+'.$digits;
    }

    public static function isValid(?string $normalized): bool
    {
        $d = preg_replace('/\D+/', '', (string) $normalized);
        return strlen($d) >= 10 && strlen($d) <= 15;
    }

    /** Format attendu par WhatsApp Cloud API (chiffres seulement). */
    public static function wa(string $normalized): string { return preg_replace('/\D+/', '', $normalized); }
}
