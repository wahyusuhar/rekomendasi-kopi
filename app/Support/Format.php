<?php

namespace App\Support;

final class Format
{
    /**
     * Angka desimal gaya Indonesia (koma desimal); pembulatan hanya untuk tampilan.
     */
    public static function decimal(int|float $value, int $decimals = 2): string
    {
        return number_format($value, $decimals, ',', '.');
    }
}
