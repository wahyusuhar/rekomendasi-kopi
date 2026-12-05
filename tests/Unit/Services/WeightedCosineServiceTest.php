<?php

namespace Tests\Unit\Services;

use App\Services\WeightedCosineService;
use Tests\TestCase;

class WeightedCosineServiceTest extends TestCase
{
    public function test_manual_example(): void
    {
        $a = ['acidity' => 4, 'bitterness' => 2, 'sweetness' => 3, 'body' => 1, 'aroma' => 5, 'aftertaste' => 3];
        $b = ['acidity' => 3, 'bitterness' => 4, 'sweetness' => 2, 'body' => 2, 'aroma' => 4, 'aftertaste' => 5];
        $w = ['acidity' => 0.20, 'bitterness' => 0.10, 'sweetness' => 0.15, 'body' => 0.05, 'aroma' => 0.25, 'aftertaste' => 0.25];

        /*
         * Hitung manual:
         * w·a·b   = 0,2·4·3 + 0,1·2·4 + 0,15·3·2 + 0,05·1·2 + 0,25·5·4 + 0,25·3·5
         *         = 2,4 + 0,8 + 0,9 + 0,1 + 5,0 + 3,75 = 12,95
         * Σ w·a²  = 0,2·16 + 0,1·4 + 0,15·9 + 0,05·1 + 0,25·25 + 0,25·9
         *         = 3,2 + 0,4 + 1,35 + 0,05 + 6,25 + 2,25 = 13,5   → √ = 3,6742346...
         * Σ w·b²  = 0,2·9 + 0,1·16 + 0,15·4 + 0,05·4 + 0,25·16 + 0,25·25
         *         = 1,8 + 1,6 + 0,6 + 0,2 + 4,0 + 6,25 = 14,45     → √ = 3,8013155...
         * penyebut = 3,6742346 · 3,8013155 = 13,9669252...
         * sim      = 12,95 / 13,9669252 = 0,9271904...
         */
        $result = (new WeightedCosineService)->calculate($a, $b, $w);

        $expectedTerms = ['acidity' => 2.4, 'bitterness' => 0.8, 'sweetness' => 0.9, 'body' => 0.1, 'aroma' => 5.0, 'aftertaste' => 3.75];
        foreach ($expectedTerms as $attribute => $term) {
            $this->assertEqualsWithDelta($term, $result['terms'][$attribute], 1e-12, $attribute);
        }
        $this->assertEqualsWithDelta(12.95, $result['numerator'], 1e-12);
        $this->assertEqualsWithDelta(sqrt(13.5), $result['root_a'], 1e-12);
        $this->assertEqualsWithDelta(sqrt(14.45), $result['root_b'], 1e-12);
        $this->assertEqualsWithDelta(13.9669252, $result['denominator'], 1e-7);
        $this->assertEqualsWithDelta(0.9271904732, $result['similarity'], 1e-10);
        $this->assertSame($a, $result['a']);
        $this->assertSame($b, $result['b']);
        $this->assertSame($w, $result['w']);
    }

    public function test_steps_from_stored_detail_match_manual_example(): void
    {
        $service = new WeightedCosineService;
        $a = ['acidity' => 4, 'bitterness' => 2, 'sweetness' => 3, 'body' => 1, 'aroma' => 5, 'aftertaste' => 3];
        $b = ['acidity' => 3, 'bitterness' => 4, 'sweetness' => 2, 'body' => 2, 'aroma' => 4, 'aftertaste' => 5];
        $w = ['acidity' => 0.20, 'bitterness' => 0.10, 'sweetness' => 0.15, 'body' => 0.05, 'aroma' => 0.25, 'aftertaste' => 0.25];

        // Detail disimpan sebagai JSON, jadi diuji setelah encode/decode seperti dari database.
        $steps = $service->steps(json_decode(json_encode($service->calculate($a, $b, $w)), true));

        // Angka manual sama dengan test_manual_example: aroma w·a² = 0,25·25 = 6,25; w·b² = 0,25·16 = 4
        $this->assertEqualsWithDelta(6.25, $steps['rows']['aroma']['waa'], 1e-12);
        $this->assertEqualsWithDelta(4.0, $steps['rows']['aroma']['wbb'], 1e-12);
        $this->assertEqualsWithDelta(5.0, $steps['rows']['aroma']['wab'], 1e-12);
        $this->assertEqualsWithDelta(12.95, $steps['sum_wab'], 1e-12);
        $this->assertEqualsWithDelta(13.5, $steps['sum_waa'], 1e-12);
        $this->assertEqualsWithDelta(14.45, $steps['sum_wbb'], 1e-12);
        $this->assertSame(array_keys(config('coffee.attributes')), array_keys($steps['rows']));
    }

    public function test_zero_denominator_gives_zero(): void
    {
        $zero = ['acidity' => 0, 'bitterness' => 0, 'sweetness' => 0, 'body' => 0, 'aroma' => 0, 'aftertaste' => 0];
        $b = ['acidity' => 3, 'bitterness' => 4, 'sweetness' => 2, 'body' => 2, 'aroma' => 4, 'aftertaste' => 5];
        $w = array_fill_keys(array_keys($b), 1 / 6);

        $result = (new WeightedCosineService)->calculate($zero, $b, $w);

        $this->assertSame(0.0, $result['denominator']);
        $this->assertSame(0.0, $result['similarity']);
    }

    public function test_identical_vectors_give_one(): void
    {
        $vector = ['acidity' => 2, 'bitterness' => 5, 'sweetness' => 1, 'body' => 4, 'aroma' => 3, 'aftertaste' => 3];
        $w = ['acidity' => 0.10, 'bitterness' => 0.30, 'sweetness' => 0.05, 'body' => 0.25, 'aroma' => 0.15, 'aftertaste' => 0.15];

        $result = (new WeightedCosineService)->calculate($vector, $vector, $w);

        $this->assertEqualsWithDelta(1.0, $result['similarity'], 1e-12);
    }

    public function test_detail_follows_config_attribute_order(): void
    {
        $shuffled = ['aftertaste' => 1, 'aroma' => 2, 'body' => 3, 'sweetness' => 4, 'bitterness' => 5, 'acidity' => 1];
        $w = array_fill_keys(array_keys($shuffled), 1 / 6);

        $result = (new WeightedCosineService)->calculate($shuffled, $shuffled, $w);

        $this->assertSame(array_keys(config('coffee.attributes')), array_keys($result['a']));
        $this->assertSame(array_keys(config('coffee.attributes')), array_keys($result['terms']));
    }
}
