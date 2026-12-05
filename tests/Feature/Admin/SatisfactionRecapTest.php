<?php

namespace Tests\Feature\Admin;

use App\Models\QuestionnaireItem;
use App\Models\Respondent;
use App\Models\Setting;
use App\Models\User;
use App\Services\RecommendationService;
use App\Services\SatisfactionRecapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class SatisfactionRecapTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->seedRecommendationData();
    }

    private function respondentWithScores(int $p1, int $p2, ?int $inactive = null): Respondent
    {
        $respondent = app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores());

        foreach (['P1' => $p1, 'P2' => $p2, 'P3' => $inactive] as $code => $score) {
            if ($score !== null) {
                $respondent->satisfactionAnswers()->create(['questionnaire_item_id' => QuestionnaireItem::where('code', $code)->value('id'), 'score' => $score]);
            }
        }

        return $respondent;
    }

    public function test_empty_state_without_answers(): void
    {
        app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores());

        $this->get(route('admin.satisfaction.index'))
            ->assertOk()
            ->assertSee('Belum ada responden yang mengisi kuesioner kepuasan.');
    }

    public function test_empty_state_without_active_items(): void
    {
        QuestionnaireItem::query()->update(['is_active' => false]);

        $this->get(route('admin.satisfaction.index'))
            ->assertOk()
            ->assertSee('Belum ada butir kuesioner kepuasan yang aktif.');
    }

    public function test_recap_counts_only_answering_respondents_and_active_items(): void
    {
        // P1: 5 + 3 = 8, P2: 4 + 2 = 6; P3 nonaktif (skor 1) diabaikan; responden ketiga belum mengisi.
        $this->respondentWithScores(5, 4, 1);
        $this->respondentWithScores(3, 2, 1);
        app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores());

        $recap = app(SatisfactionRecapService::class)->recap();

        // keseluruhan: 14 / (5 × 2 × 2) × 100 = 70 → Puas; rata-rata 14 / 4 = 3,5
        $this->assertSame(2, $recap['overall']['respondent_count']);
        $this->assertSame(2, $recap['overall']['item_count']);
        $this->assertSame(14, $recap['overall']['total']);
        $this->assertSame(20, $recap['overall']['max']);
        $this->assertEqualsWithDelta(3.5, $recap['overall']['mean'], 1e-12);
        $this->assertEqualsWithDelta(70.0, $recap['overall']['index'], 1e-12);

        $this->assertSame(['P1', 'P2'], array_column($recap['items'], 'code'));
        $this->assertSame([1 => 0, 2 => 0, 3 => 1, 4 => 0, 5 => 1], $recap['items'][0]['frequencies']);
        $this->assertEqualsWithDelta(80.0, $recap['items'][0]['index'], 1e-12);
        $this->assertEqualsWithDelta(60.0, $recap['items'][1]['index'], 1e-12);

        $this->assertSame(2, $recap['segments'][0]['respondent_count']);

        $this->get(route('admin.satisfaction.index'))
            ->assertOk()
            ->assertSee('Dihitung dari 2 responden')
            ->assertSeeInOrder(['P1', 'Aspek Uji', 'Pernyataan uji pertama', '0', '0', '1', '0', '1', '8', '4,00', '80,00%', 'Sangat Puas'])
            ->assertSeeInOrder(['P2', 'Pernyataan uji kedua', '6', '3,00', '60,00%', 'Puas'])
            ->assertSeeInOrder(['Per aspek', 'Aspek Uji', '2', '14', '20', '3,50', '70,00%', 'Puas'])
            ->assertSeeInOrder(['Per segmen', 'Segmen Uji', '2', '14', '20', '70,00%'])
            ->assertSee('Indeks (%) = total skor / (5 × jumlah responden × jumlah butir) × 100.')
            ->assertSee('Grafik batang indeks kepuasan per butir')
            ->assertSee('0–19,99: Sangat Tidak Puas')
            ->assertSee('80–100: Sangat Puas');
    }

    public function test_precision_at_k_shown_only_when_enabled(): void
    {
        $first = $this->respondentWithScores(4, 4);
        $second = $this->respondentWithScores(4, 4);

        // Responden 1: 1 dari 2 cocok (0,5); responden 2: 2 dari 2 (1) → rata-rata 0,75
        [$a, $b] = $first->recommendations->where('is_top', true)->values()->all();
        $a->update(['is_match' => true]);
        $b->update(['is_match' => false]);
        $second->recommendations()->where('is_top', true)->update(['is_match' => true]);

        $this->get(route('admin.satisfaction.index'))->assertOk()->assertDontSee('Rata-rata Precision@K');

        Setting::where('key', 'precision_at_k')->update(['value' => json_encode(true)]);

        $this->get(route('admin.satisfaction.index'))
            ->assertOk()
            ->assertSeeInOrder(['Rata-rata Precision@K', '0,7500', '(75,00%)', 'Responden yang mengisi', '2']);
    }
}
