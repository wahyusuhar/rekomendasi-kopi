<?php

namespace App\Services;

use App\Models\Segment;
use App\Support\AttributeVector;
use InvalidArgumentException;

class SegmentWeightService
{
    /**
     * Normalisasi bobot segmen: w_i = nilai_i / Σ nilai, sehingga Σ w = 1.
     *
     * @param  array<string, int|float>  $importance
     * @return array<string, float>
     */
    public function normalize(array $importance): array
    {
        $total = array_sum($importance);

        if ($total <= 0) {
            throw new InvalidArgumentException('Jumlah nilai kepentingan harus lebih dari 0.');
        }

        return array_map(fn (int|float $value) => $value / $total, $importance);
    }

    /**
     * Rata-rata nilai kepentingan semua penilai lalu dinormalisasi; null jika belum ada nilai.
     *
     * @param  iterable<array|object>  $ratings
     * @return array<string, float>|null
     */
    public function weights(iterable $ratings): ?array
    {
        $average = AttributeVector::average($ratings);

        return $average === null ? null : $this->normalize($average);
    }

    /**
     * @return array<string, float>|null
     */
    public function forSegment(Segment $segment): ?array
    {
        return $this->weights($segment->weightRatings);
    }
}
