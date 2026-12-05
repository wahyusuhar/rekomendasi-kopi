<?php

namespace Tests\Unit\Services;

use App\Models\Segment;
use App\Services\SegmentationResult;
use App\Services\SegmentationService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class SegmentationServiceTest extends TestCase
{
    public function test_highest_score_wins(): void
    {
        // Strong (pahit+body)/2 = (2+2)/2 = 2; Fruity (asam+aroma)/2 = (5+4)/2 = 4,5; Sweet = manis = 3
        $preferences = ['acidity' => 5, 'bitterness' => 2, 'sweetness' => 3, 'body' => 2, 'aroma' => 4, 'aftertaste' => 3];

        $result = (new SegmentationService)->determine($preferences, 'espresso', $this->segments());

        $this->assertSame('Fruity', $result->segment->name);
        $this->assertSame(SegmentationResult::RESOLVED_BY_SCORE, $result->resolvedBy);
        $this->assertSame(
            [['segment_id' => 1, 'name' => 'Strong', 'score' => 2.0], ['segment_id' => 2, 'name' => 'Fruity', 'score' => 4.5], ['segment_id' => 3, 'name' => 'Sweet / Milky', 'score' => 3.0]],
            $result->scores,
        );
        $this->assertSame('Pilihanmu paling tinggi di Asam dan Aroma (rata-rata 4,50 dari 5), jadi kamu masuk segmen Fruity.', $result->reason);
    }

    public function test_tie_resolved_by_serving_preference(): void
    {
        // Strong (4+4)/2 = 4; Fruity (4+4)/2 = 4; Sweet = 2 → seri Strong & Fruity, manual brew milik Fruity
        $preferences = ['acidity' => 4, 'bitterness' => 4, 'sweetness' => 2, 'body' => 4, 'aroma' => 4, 'aftertaste' => 3];

        $result = (new SegmentationService)->determine($preferences, 'manual_brew', $this->segments());

        $this->assertSame('Fruity', $result->segment->name);
        $this->assertSame(SegmentationResult::RESOLVED_BY_SERVING, $result->resolvedBy);
        $this->assertSame('Skor segmen Strong dan Fruity sama (4,00). Karena penyajian favoritmu Manual brew, kamu masuk segmen Fruity.', $result->reason);
    }

    public function test_tie_resolved_by_priority_when_serving_is_other(): void
    {
        // Strong = 4, Fruity = 4 (seri); "lainnya" tidak terkait segmen mana pun → prioritas terkecil.
        // Fruity diberi prioritas 1 agar hasil tidak sekadar mengikuti urutan koleksi.
        $preferences = ['acidity' => 4, 'bitterness' => 4, 'sweetness' => 2, 'body' => 4, 'aroma' => 4, 'aftertaste' => 3];
        $segments = $this->segments(strongPriority: 2, fruityPriority: 1);

        $result = (new SegmentationService)->determine($preferences, 'lainnya', $segments);

        $this->assertSame('Fruity', $result->segment->name);
        $this->assertSame(SegmentationResult::RESOLVED_BY_PRIORITY, $result->resolvedBy);
        $this->assertSame('Skor segmen Strong dan Fruity sama (4,00), jadi kamu masuk segmen Fruity sesuai urutan prioritas segmen.', $result->reason);
    }

    public function test_serving_of_non_tied_segment_falls_back_to_priority(): void
    {
        // Strong = 4, Fruity = 4 (seri); kopi susu milik Sweet / Milky yang tidak ikut seri.
        $preferences = ['acidity' => 4, 'bitterness' => 4, 'sweetness' => 2, 'body' => 4, 'aroma' => 4, 'aftertaste' => 3];

        $result = (new SegmentationService)->determine($preferences, 'kopi_susu', $this->segments());

        $this->assertSame('Strong', $result->segment->name);
        $this->assertSame(SegmentationResult::RESOLVED_BY_PRIORITY, $result->resolvedBy);
    }

    public function test_tie_where_several_segments_match_serving_uses_priority_among_them(): void
    {
        // Semua seri di 3; espresso dimiliki Strong dan Sweet / Milky → prioritas terkecil di antara keduanya.
        $preferences = ['acidity' => 3, 'bitterness' => 3, 'sweetness' => 3, 'body' => 3, 'aroma' => 3, 'aftertaste' => 3];
        $segments = $this->segments(strongPriority: 3, fruityPriority: 1, sweetPriority: 2, sweetServings: ['kopi_susu', 'espresso']);

        $result = (new SegmentationService)->determine($preferences, 'espresso', $segments);

        $this->assertSame('Sweet / Milky', $result->segment->name);
        $this->assertSame(SegmentationResult::RESOLVED_BY_PRIORITY, $result->resolvedBy);
    }

    /**
     * @return Collection<int, Segment>
     */
    private function segments(int $strongPriority = 1, int $fruityPriority = 2, int $sweetPriority = 3, array $sweetServings = ['kopi_susu']): Collection
    {
        return collect([
            $this->segment(1, 'Strong', ['bitterness', 'body'], ['kopi_hitam', 'espresso'], $strongPriority),
            $this->segment(2, 'Fruity', ['acidity', 'aroma'], ['manual_brew'], $fruityPriority),
            $this->segment(3, 'Sweet / Milky', ['sweetness'], $sweetServings, $sweetPriority),
        ]);
    }

    private function segment(int $id, string $name, array $determinants, array $servings, int $priority): Segment
    {
        $segment = new Segment([
            'name' => $name,
            'determinant_attributes' => $determinants,
            'related_servings' => $servings,
            'priority' => $priority,
        ]);
        $segment->id = $id;

        return $segment;
    }
}
