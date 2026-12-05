<?php

namespace Tests\Feature\Services;

use App\Models\Coffee;
use App\Models\Rater;
use App\Models\Recommendation;
use App\Models\Respondent;
use App\Models\Segment;
use App\Models\Setting;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RecommendationServiceTest extends TestCase
{
    use RefreshDatabase;

    private Rater $raterOne;

    private Rater $raterTwo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->raterOne = Rater::create(['name' => 'Penilai Uji 1']);
        $this->raterTwo = Rater::create(['name' => 'Penilai Uji 2']);

        // Bobot Strong sama rata (semua 3 → w = 1/6), sehingga weighted cosine = cosine biasa.
        $strong = Segment::create(['name' => 'Strong', 'determinant_attributes' => ['bitterness', 'body'], 'related_servings' => ['espresso'], 'priority' => 1]);
        $strong->weightRatings()->create(['rater_id' => $this->raterOne->id] + $this->vector(3, 3, 3, 3, 3, 3));

        // Bobot Fruity sengaja timpang: jika salah dipakai, urutan hasil akan berbeda.
        $fruity = Segment::create(['name' => 'Fruity', 'determinant_attributes' => ['acidity', 'aroma'], 'related_servings' => ['manual_brew'], 'priority' => 2]);
        $fruity->weightRatings()->create(['rater_id' => $this->raterOne->id] + $this->vector(5, 1, 1, 1, 1, 1));

        // Kopi B dibuat sebelum Kopi A agar urutan nama tidak sekadar mengikuti id.
        $this->coffee('Kopi B', [$this->vector(1, 2, 1, 2, 1, 2)]);
        $this->coffee('Kopi A', [$this->vector(2, 4, 2, 4, 2, 4)]);
        $this->coffee('Kopi C', [$this->vector(2, 1, 2, 1, 2, 1)]);
        $this->coffee('Kopi D', []);
        $this->coffee('Kopi E', [$this->vector(5, 5, 5, 5, 5, 5), $this->vector(1, 1, 1, 1, 1, 1)]);

        Setting::create(['key' => 'top_n', 'value' => 2]);
    }

    public function test_ranks_all_profiled_coffees_and_marks_top_n(): void
    {
        /*
         * a = (1,2,1,2,1,2), segmen Strong: (2+2)/2 = 2 > Fruity (1+1)/2 = 1.
         * Dengan w = 1/6 semua, faktor w saling meniadakan:
         * Kopi A (2,4,2,4,2,4) = 2a          → sim = 1
         * Kopi B (1,2,1,2,1,2) = a           → sim = 1 (seri dengan A, urut nama: A lalu B)
         * Kopi E rata-rata (3,3,3,3,3,3)     → 27 / (√15 · √54) = 3/√10 ≈ 0,948683
         * Kopi C (2,1,2,1,2,1)               → 12 / (√15 · √15) = 0,8
         * Kopi D tanpa nilai sensori         → dikecualikan
         */
        $respondent = app(RecommendationService::class)->createForRespondent($this->respondentData());

        $this->assertSame('R-001', $respondent->code);
        $this->assertSame('Strong', $respondent->segment->name);
        // json_encode menyimpan 2.0 sebagai 2, jadi dibandingkan berdasarkan nilai.
        $this->assertEquals(
            [['segment_id' => 1, 'name' => 'Strong', 'score' => 2.0], ['segment_id' => 2, 'name' => 'Fruity', 'score' => 1.0]],
            $respondent->fresh()->segment_scores,
        );
        $this->assertNotEmpty($respondent->segment_reason);

        $recommendations = $respondent->recommendations;

        $this->assertSame(['Kopi A', 'Kopi B', 'Kopi E', 'Kopi C'], $recommendations->pluck('coffee.name')->all());
        $this->assertSame([1, 2, 3, 4], $recommendations->pluck('rank')->all());
        $this->assertSame([true, true, false, false], $recommendations->pluck('is_top')->all());

        $this->assertEqualsWithDelta(1.0, $recommendations[0]->similarity, 1e-12);
        $this->assertEqualsWithDelta(1.0, $recommendations[1]->similarity, 1e-12);
        $this->assertEqualsWithDelta(3 / sqrt(10), $recommendations[2]->similarity, 1e-12);
        $this->assertEqualsWithDelta(0.8, $recommendations[3]->similarity, 1e-12);

        $detail = Recommendation::where('coffee_id', Coffee::where('name', 'Kopi E')->value('id'))->sole()->calculation_detail;
        $this->assertEquals(['acidity' => 3.0, 'bitterness' => 3.0, 'sweetness' => 3.0, 'body' => 3.0, 'aroma' => 3.0, 'aftertaste' => 3.0], $detail['b']);
        $this->assertEqualsWithDelta(1 / 6, $detail['w']['acidity'], 1e-12);
        $this->assertEqualsWithDelta(4.5, $detail['numerator'], 1e-12);
        $this->assertNull($recommendations[0]->is_match);
    }

    public function test_respondent_codes_are_sequential(): void
    {
        $service = app(RecommendationService::class);

        $this->assertSame('R-001', $service->createForRespondent($this->respondentData())->code);
        $this->assertSame('R-002', $service->createForRespondent($this->respondentData())->code);
    }

    public function test_failure_rolls_back_respondent_and_recommendations(): void
    {
        Recommendation::creating(fn () => throw new RuntimeException('gagal simpan'));

        try {
            app(RecommendationService::class)->createForRespondent($this->respondentData());
            $this->fail('Exception seharusnya dilempar.');
        } catch (RuntimeException $exception) {
            $this->assertSame('gagal simpan', $exception->getMessage());
        }

        $this->assertSame(0, Respondent::count());
        $this->assertSame(0, Recommendation::count());
    }

    public function test_segment_without_weights_is_rejected(): void
    {
        Segment::where('name', 'Strong')->sole()->weightRatings()->delete();

        $this->expectException(RuntimeException::class);

        app(RecommendationService::class)->createForRespondent($this->respondentData());
    }

    private function respondentData(): array
    {
        return [
            'initials' => 'UJ',
            'age_range' => '21–25',
            'gender' => 'Perempuan',
            'occupation' => 'Karyawan',
            'frequency' => 'Setiap hari',
            'serving_preference' => 'espresso',
            'bean_preference' => 'Arabika',
        ] + $this->vector(1, 2, 1, 2, 1, 2);
    }

    private function coffee(string $name, array $ratings): void
    {
        $coffee = Coffee::create(['name' => $name, 'bean_origin' => 'Uji', 'brew_method' => 'Uji']);

        foreach ($ratings as $index => $values) {
            $rater = $index === 0 ? $this->raterOne : $this->raterTwo;
            $coffee->sensoryRatings()->create(['rater_id' => $rater->id] + $values);
        }
    }

    private function vector(int $acidity, int $bitterness, int $sweetness, int $body, int $aroma, int $aftertaste): array
    {
        return compact('acidity', 'bitterness', 'sweetness', 'body', 'aroma', 'aftertaste');
    }
}
