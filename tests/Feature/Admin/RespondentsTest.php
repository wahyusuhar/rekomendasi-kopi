<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Respondents\Index;
use App\Livewire\Admin\Respondents\Show;
use App\Models\QuestionnaireItem;
use App\Models\Recommendation;
use App\Models\Respondent;
use App\Models\SatisfactionAnswer;
use App\Models\Segment;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class RespondentsTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->seedRecommendationData();
    }

    private function createRespondent(array $overrides = []): Respondent
    {
        return app(RecommendationService::class)->createForRespondent($this->profileAnswers($overrides) + $this->scores());
    }

    private function answerSatisfaction(Respondent $respondent, int $score = 4): void
    {
        foreach (QuestionnaireItem::where('is_active', true)->get() as $item) {
            $respondent->satisfactionAnswers()->create(['questionnaire_item_id' => $item->id, 'score' => $score]);
        }
    }

    public function test_pages_require_login(): void
    {
        auth()->logout();
        $respondent = $this->createRespondent();

        $this->get(route('admin.respondents.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.respondents.show', $respondent))->assertRedirect(route('admin.login'));
        $this->get(route('admin.satisfaction.index'))->assertRedirect(route('admin.login'));
    }

    public function test_empty_list_shows_empty_state(): void
    {
        $this->get(route('admin.respondents.index'))
            ->assertOk()
            ->assertSee('Belum ada responden. Data akan muncul setelah kuesioner pertama diisi.');
    }

    public function test_list_shows_code_initials_segment_top_coffee_status_and_date(): void
    {
        $answered = $this->createRespondent(['initials' => 'AB']);
        $this->answerSatisfaction($answered);
        $this->createRespondent(['initials' => 'CD']);

        $topCoffee = $answered->recommendations->firstWhere('rank', 1)->coffee->name;

        $this->get(route('admin.respondents.index'))
            ->assertOk()
            ->assertSeeInOrder(['R-002', 'CD', 'Segmen Uji', 'Belum'])
            ->assertSeeInOrder(['R-001', 'AB', 'Segmen Uji', $topCoffee, 'Sudah', $answered->created_at->translatedFormat('j M Y')]);
    }

    public function test_list_can_be_searched_and_filtered(): void
    {
        $other = Segment::create(['name' => 'Segmen Lain', 'determinant_attributes' => ['acidity'], 'related_servings' => [], 'priority' => 9]);
        $first = $this->createRespondent(['initials' => 'AB']);
        $this->answerSatisfaction($first);
        $this->createRespondent(['initials' => 'CD']);
        $third = $this->createRespondent(['initials' => 'EF']);
        $third->update(['segment_id' => $other->id]);

        $codes = fn ($component) => $component->viewData('respondents')->pluck('code')->all();

        $component = Livewire::test(Index::class);
        $this->assertSame(['R-003', 'R-002', 'R-001'], $codes($component));

        $this->assertSame(['R-002'], $codes($component->set('search', 'cd')));
        $this->assertSame(['R-003'], $codes($component->set('search', 'R-003')));

        $component->call('resetFilters');
        $this->assertSame(['R-003'], $codes($component->set('segment', (string) $other->id)));

        $component->call('resetFilters');
        $this->assertSame(['R-001'], $codes($component->set('status', 'sudah')));
        $this->assertSame(['R-003', 'R-002'], $codes($component->set('status', 'belum')));

        $component->set('search', 'ZZ')->assertSee('Tidak ada responden yang cocok');
    }

    public function test_list_is_paginated(): void
    {
        for ($i = 0; $i < 21; $i++) {
            $this->createRespondent();
        }

        $component = Livewire::test(Index::class);
        $this->assertCount(20, $component->viewData('respondents'));
        $component->assertSee('Halaman 1 dari 2');

        $component->call('nextPage');
        $this->assertSame(['R-001'], $component->viewData('respondents')->pluck('code')->all());
    }

    public function test_detail_shows_answers_segment_scores_all_similarities_steps_and_satisfaction(): void
    {
        $respondent = $this->createRespondent(['initials' => 'AB']);
        $this->answerSatisfaction($respondent, 5);

        $response = $this->get(route('admin.respondents.show', $respondent))->assertOk();

        $response->assertSee('Responden R-001')
            ->assertSee('AB')
            ->assertSee('21–25')
            ->assertSee('Espresso')
            ->assertSee('Arabika')
            ->assertSee($respondent->segment_reason)
            ->assertSeeInOrder(['Segmen Uji', '3,0000', 'Terpilih'])
            ->assertSee('Kopi Tiga')
            ->assertSeeInOrder(['Pembilang Σ(w·a·b)', 'Penyebut', 'Similarity', '1,0000'])
            ->assertSeeInOrder(['P1', 'Pernyataan uji pertama', '5', 'Sangat Setuju'])
            ->assertDontSee('Pernyataan nonaktif')
            ->assertDontSee('Penilaian responden');

        // Semua 3 kopi tampil, hanya 2 bertanda Top-N.
        $this->assertSame(2, substr_count($response->getContent(), '>Top-N</span>'));
        $this->assertSame(3, $respondent->recommendations()->count());
    }

    public function test_detail_shows_match_marks_when_present(): void
    {
        $respondent = $this->createRespondent();
        [$first, $second] = $respondent->recommendations->where('is_top', true)->values()->all();
        $first->update(['is_match' => true]);
        $second->update(['is_match' => false]);

        $this->get(route('admin.respondents.show', $respondent))
            ->assertOk()
            ->assertSee('Penilaian responden')
            ->assertSeeInOrder(['Cocok', 'Tidak cocok']);
    }

    public function test_detail_without_satisfaction_shows_empty_state(): void
    {
        $this->get(route('admin.respondents.show', $this->createRespondent()))
            ->assertOk()
            ->assertSee('Responden ini belum mengisi kuesioner kepuasan.');
    }

    public function test_delete_one_respondent_with_its_data(): void
    {
        $respondent = $this->createRespondent();
        $this->answerSatisfaction($respondent);
        $kept = $this->createRespondent();

        Livewire::test(Index::class)
            ->call('confirmDelete', $respondent->id)
            ->assertSee('Hapus responden')
            ->call('delete')
            ->assertDispatched('notify');

        $this->assertModelMissing($respondent);
        $this->assertModelExists($kept);
        $this->assertSame(0, SatisfactionAnswer::count());
        $this->assertSame(3, Recommendation::count());
    }

    public function test_delete_from_detail_page_redirects_to_list(): void
    {
        $respondent = $this->createRespondent();

        Livewire::test(Show::class, ['respondent' => $respondent])
            ->call('confirmDelete')
            ->call('delete')
            ->assertRedirect(route('admin.respondents.index'));

        $this->assertModelMissing($respondent);
    }

    public function test_delete_all_requires_typing_the_confirmation_word(): void
    {
        $this->createRespondent();
        $this->createRespondent();

        $component = Livewire::test(Index::class)->call('confirmDeleteAll')->assertSee('Ketik');

        $component->call('deleteAll')->assertHasErrors(['deleteAllConfirmation' => 'required']);
        $component->set('deleteAllConfirmation', 'hapus')->call('deleteAll')->assertHasErrors(['deleteAllConfirmation' => 'in']);
        $this->assertSame(2, Respondent::count());

        $component->set('deleteAllConfirmation', 'HAPUS')->call('deleteAll')->assertHasNoErrors()->assertDispatched('notify');

        $this->assertSame(0, Respondent::count());
        $this->assertSame(0, Recommendation::count());
    }

    public function test_codes_restart_from_r001_after_all_respondents_are_deleted(): void
    {
        $this->createRespondent();
        $this->createRespondent();

        Livewire::test(Index::class)->call('confirmDeleteAll')->set('deleteAllConfirmation', 'HAPUS')->call('deleteAll');

        $this->assertSame('R-001', $this->createRespondent()->code);
    }
}
