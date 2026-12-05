<?php

namespace App\Services;

use App\Support\AttributeVector;

class WeightedCosineService
{
    /**
     * Weighted Cosine Similarity: sim(a, b) = Σ(w·a·b) / (√Σ(w·a²) · √Σ(w·b²)); hasil 0 jika penyebut 0.
     *
     * @param  array<string, int|float>  $preferences  vektor a (responden)
     * @param  array<string, int|float>  $profile  vektor b (kopi)
     * @param  array<string, float>  $weights  vektor w (bobot segmen)
     * @return array{a: array<string, int|float>, b: array<string, int|float>, w: array<string, float>, terms: array<string, float>, numerator: float, root_a: float, root_b: float, denominator: float, similarity: float}
     */
    public function calculate(array $preferences, array $profile, array $weights): array
    {
        $a = AttributeVector::from($preferences);
        $b = AttributeVector::from($profile);
        $w = AttributeVector::from($weights);

        $terms = [];
        $numerator = 0.0;
        $sumA = 0.0;
        $sumB = 0.0;

        foreach (AttributeVector::keys() as $attribute) {
            $terms[$attribute] = $w[$attribute] * $a[$attribute] * $b[$attribute];
            $numerator += $terms[$attribute];
            $sumA += $w[$attribute] * $a[$attribute] ** 2;
            $sumB += $w[$attribute] * $b[$attribute] ** 2;
        }

        $rootA = sqrt($sumA);
        $rootB = sqrt($sumB);
        $denominator = $rootA * $rootB;

        return [
            'a' => $a,
            'b' => $b,
            'w' => $w,
            'terms' => $terms,
            'numerator' => $numerator,
            'root_a' => $rootA,
            'root_b' => $rootB,
            'denominator' => $denominator,
            'similarity' => $denominator == 0.0 ? 0.0 : $numerator / $denominator,
        ];
    }

    /**
     * Langkah lengkap dari detail tersimpan (hasil calculate): w·a·b, w·a², w·b² per atribut beserta jumlahnya.
     *
     * @param  array<string, mixed>  $detail
     * @return array{rows: array<string, array{a: float, b: float, w: float, wab: float, waa: float, wbb: float}>, sum_wab: float, sum_waa: float, sum_wbb: float}
     */
    public function steps(array $detail): array
    {
        $rows = [];

        foreach (AttributeVector::keys() as $attribute) {
            $a = (float) $detail['a'][$attribute];
            $b = (float) $detail['b'][$attribute];
            $w = (float) $detail['w'][$attribute];

            $rows[$attribute] = ['a' => $a, 'b' => $b, 'w' => $w, 'wab' => $w * $a * $b, 'waa' => $w * $a ** 2, 'wbb' => $w * $b ** 2];
        }

        return [
            'rows' => $rows,
            'sum_wab' => array_sum(array_column($rows, 'wab')),
            'sum_waa' => array_sum(array_column($rows, 'waa')),
            'sum_wbb' => array_sum(array_column($rows, 'wbb')),
        ];
    }
}
