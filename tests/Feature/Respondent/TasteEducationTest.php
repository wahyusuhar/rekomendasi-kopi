<?php

namespace Tests\Feature\Respondent;

use App\Livewire\Respondent\TasteStep;
use App\Services\TasteEducationService;
use App\Support\RespondentSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class TasteEducationTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    private const ACIDITY_FIVE = 'Keasaman sangat menonjol dan menjadi karakter utama yang terasa.';

    protected function setUp(): void
    {
        parent::setUp();

        RespondentSession::putDraft('profile', $this->profileAnswers());
    }

    public function test_education_is_hidden_until_a_value_is_chosen(): void
    {
        Livewire::test(TasteStep::class)
            ->assertDontSee(self::ACIDITY_FIVE)
            ->assertDontSee('Perlu diperhatikan');
    }

    public function test_choosing_a_value_shows_its_education(): void
    {
        $education = app(TasteEducationService::class)->for('acidity', 5);

        Livewire::test(TasteStep::class)
            ->set('acidity', 5)
            ->assertSeeInOrder(['Penjelasan', self::ACIDITY_FIVE, 'Perlu diperhatikan', $education['perhatian'], 'Saran', $education['saran']]);
    }

    public function test_education_changes_when_another_value_is_chosen(): void
    {
        $two = app(TasteEducationService::class)->for('acidity', 2)['penjelasan'];

        Livewire::test(TasteStep::class)
            ->set('acidity', 5)
            ->assertSee(self::ACIDITY_FIVE)
            ->set('acidity', 2)
            ->assertSee($two)
            ->assertDontSee(self::ACIDITY_FIVE);
    }

    public function test_page_shows_expert_note_and_source(): void
    {
        $service = app(TasteEducationService::class);

        $this->get(route('respondent.taste'))
            ->assertOk()
            ->assertSeeInOrder(['Catatan pakar:', $service->note(), 'Sumber edukasi: '.$service->source()]);
    }

    public function test_education_survives_a_restored_draft(): void
    {
        RespondentSession::putDraft('taste', ['bitterness' => 3]);

        Livewire::test(TasteStep::class)
            ->assertSee(app(TasteEducationService::class)->for('bitterness', 3)['penjelasan']);
    }
}
