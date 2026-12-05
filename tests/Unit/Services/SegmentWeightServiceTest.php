<?php

namespace Tests\Unit\Services;

use App\Services\SegmentWeightService;
use InvalidArgumentException;
use Tests\TestCase;

class SegmentWeightServiceTest extends TestCase
{
    public function test_normalize_divides_each_value_by_total(): void
    {
        // Σ = 4+2+3+1+5+5 = 20
        $weights = (new SegmentWeightService)->normalize(
            ['acidity' => 4, 'bitterness' => 2, 'sweetness' => 3, 'body' => 1, 'aroma' => 5, 'aftertaste' => 5]
        );

        $expected = ['acidity' => 0.20, 'bitterness' => 0.10, 'sweetness' => 0.15, 'body' => 0.05, 'aroma' => 0.25, 'aftertaste' => 0.25];
        foreach ($expected as $attribute => $value) {
            $this->assertEqualsWithDelta($value, $weights[$attribute], 1e-12, $attribute);
        }
        $this->assertEqualsWithDelta(1.0, array_sum($weights), 1e-12);
    }

    public function test_equal_values_give_equal_weights(): void
    {
        $weights = (new SegmentWeightService)->normalize(
            ['acidity' => 3, 'bitterness' => 3, 'sweetness' => 3, 'body' => 3, 'aroma' => 3, 'aftertaste' => 3]
        );

        foreach ($weights as $weight) {
            $this->assertEqualsWithDelta(1 / 6, $weight, 1e-12);
        }
        $this->assertEqualsWithDelta(1.0, array_sum($weights), 1e-12);
    }

    public function test_weights_average_raters_before_normalizing(): void
    {
        $ratings = [
            ['acidity' => 2, 'bitterness' => 4, 'sweetness' => 3, 'body' => 1, 'aroma' => 5, 'aftertaste' => 5],
            ['acidity' => 4, 'bitterness' => 2, 'sweetness' => 3, 'body' => 3, 'aroma' => 5, 'aftertaste' => 3],
        ];

        // rata-rata = 3, 3, 3, 2, 5, 4; Σ = 20 → 0,15; 0,15; 0,15; 0,10; 0,25; 0,20
        $weights = (new SegmentWeightService)->weights($ratings);

        $expected = ['acidity' => 0.15, 'bitterness' => 0.15, 'sweetness' => 0.15, 'body' => 0.10, 'aroma' => 0.25, 'aftertaste' => 0.20];
        foreach ($expected as $attribute => $value) {
            $this->assertEqualsWithDelta($value, $weights[$attribute], 1e-12, $attribute);
        }
        $this->assertEqualsWithDelta(1.0, array_sum($weights), 1e-12);
    }

    public function test_weights_are_null_without_ratings(): void
    {
        $this->assertNull((new SegmentWeightService)->weights([]));
    }

    public function test_zero_total_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new SegmentWeightService)->normalize(
            ['acidity' => 0, 'bitterness' => 0, 'sweetness' => 0, 'body' => 0, 'aroma' => 0, 'aftertaste' => 0]
        );
    }
}
