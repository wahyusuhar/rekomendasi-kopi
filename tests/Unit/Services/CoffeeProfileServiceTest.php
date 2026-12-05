<?php

namespace Tests\Unit\Services;

use App\Services\CoffeeProfileService;
use Tests\TestCase;

class CoffeeProfileServiceTest extends TestCase
{
    public function test_profile_is_average_of_two_raters_without_rounding(): void
    {
        $ratings = [
            ['acidity' => 3, 'bitterness' => 2, 'sweetness' => 5, 'body' => 4, 'aroma' => 1, 'aftertaste' => 3],
            ['acidity' => 4, 'bitterness' => 2, 'sweetness' => 4, 'body' => 5, 'aroma' => 2, 'aftertaste' => 4],
        ];

        // (3+4)/2 = 3,5; (2+2)/2 = 2; (5+4)/2 = 4,5; (4+5)/2 = 4,5; (1+2)/2 = 1,5; (3+4)/2 = 3,5
        $this->assertSame(
            ['acidity' => 3.5, 'bitterness' => 2.0, 'sweetness' => 4.5, 'body' => 4.5, 'aroma' => 1.5, 'aftertaste' => 3.5],
            (new CoffeeProfileService)->profile($ratings),
        );
    }

    public function test_average_of_three_raters_keeps_full_precision(): void
    {
        $ratings = [
            ['acidity' => 1, 'bitterness' => 1, 'sweetness' => 1, 'body' => 1, 'aroma' => 1, 'aftertaste' => 1],
            ['acidity' => 1, 'bitterness' => 1, 'sweetness' => 1, 'body' => 1, 'aroma' => 1, 'aftertaste' => 1],
            ['acidity' => 2, 'bitterness' => 1, 'sweetness' => 1, 'body' => 1, 'aroma' => 1, 'aftertaste' => 1],
        ];

        // (1+1+2)/3 = 1,3333...
        $this->assertSame(4 / 3, (new CoffeeProfileService)->profile($ratings)['acidity']);
    }

    public function test_profile_is_null_without_ratings(): void
    {
        $this->assertNull((new CoffeeProfileService)->profile([]));
    }
}
