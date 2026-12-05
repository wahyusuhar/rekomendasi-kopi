<?php

namespace App\Support;

use InvalidArgumentException;

final class AttributeVector
{
    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(config('coffee.attributes'));
    }

    /**
     * Nilai 6 atribut dari array atau model, diurutkan sesuai config/coffee.php.
     *
     * @return array<string, int|float>
     */
    public static function from(array|object $source): array
    {
        $vector = [];

        foreach (self::keys() as $attribute) {
            $value = data_get($source, $attribute);

            if (! is_numeric($value)) {
                throw new InvalidArgumentException("Nilai atribut '{$attribute}' tidak ada atau bukan angka.");
            }

            $vector[$attribute] = $value + 0;
        }

        return $vector;
    }

    /**
     * Rata-rata per atribut dari beberapa baris nilai, atau null jika tidak ada baris.
     *
     * @param  iterable<array|object>  $sources
     * @return array<string, float>|null
     */
    public static function average(iterable $sources): ?array
    {
        $totals = array_fill_keys(self::keys(), 0);
        $count = 0;

        foreach ($sources as $source) {
            foreach (self::from($source) as $attribute => $value) {
                $totals[$attribute] += $value;
            }
            $count++;
        }

        if ($count === 0) {
            return null;
        }

        return array_map(fn (int|float $total) => (float) ($total / $count), $totals);
    }
}
