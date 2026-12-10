<?php

namespace Tests\Feature\Respondent;

use App\Livewire\Respondent\ProfileStep;
use App\Livewire\Respondent\Resume;
use App\Models\QuestionnaireItem;
use App\Models\Segment;
use App\Support\RespondentSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class ResumeTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRecommendationData();
    }

    public function test_result_and_satisfaction_pages_require_an_active_respondent(): void
    {
        $this->makeRespondent(Segment::sole(), 'R-001');

        $this->get(route('respondent.result'))->assertRedirect(route('respondent.resume'));
        $this->get(route('respondent.satisfaction'))->assertRedirect(route('respondent.resume'));
        $this->get('/hasil?code=R-001')->assertRedirect(route('respondent.resume'));
        $this->get('/hasil/R-001')->assertNotFound();
    }

    public function test_code_and_initials_open_the_result(): void
    {
        $respondent = $this->makeRespondent(Segment::sole(), 'R-007');

        Livewire::test(Resume::class)
            ->set('code', ' r-007 ')
            ->set('initials', 'uj')
            ->call('open')
            ->assertHasNoErrors()
            ->assertRedirect(route('respondent.result'));

        $this->assertTrue(RespondentSession::respondent()->is($respondent));
        $this->get(route('respondent.result'))->assertOk()->assertSee('R-007');
    }

    public function test_wrong_initials_or_unknown_code_are_rejected_with_the_same_message(): void
    {
        $this->makeRespondent(Segment::sole(), 'R-001');

        foreach ([['R-001', 'XX'], ['R-999', 'UJ']] as [$code, $initials]) {
            Livewire::test(Resume::class)
                ->set('code', $code)
                ->set('initials', $initials)
                ->call('open')
                ->assertHasErrors('code')
                ->assertSee('Kode atau inisial tidak cocok')
                ->assertNoRedirect();
        }

        $this->assertNull(RespondentSession::respondent());
    }

    public function test_resume_attempts_are_rate_limited(): void
    {
        $this->makeRespondent(Segment::sole(), 'R-001');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            Livewire::test(Resume::class)->set('code', 'R-001')->set('initials', 'XX')->call('open');
        }

        Livewire::test(Resume::class)
            ->set('code', 'R-001')
            ->set('initials', 'UJ')
            ->call('open')
            ->assertSee('Terlalu banyak percobaan')
            ->assertNoRedirect();

        $this->assertNull(RespondentSession::respondent());
    }

    public function test_respondent_who_already_answered_goes_to_thank_you_page(): void
    {
        $respondent = $this->makeRespondent(Segment::sole(), 'R-001');
        $respondent->satisfactionAnswers()->create(['questionnaire_item_id' => QuestionnaireItem::first()->id, 'score' => 4]);

        Livewire::test(Resume::class)
            ->set('code', 'R-001')
            ->set('initials', 'UJ')
            ->call('open')
            ->assertRedirect(route('respondent.thanks'));
    }

    public function test_starting_over_forgets_the_previous_respondent(): void
    {
        RespondentSession::enter($this->makeRespondent(Segment::sole(), 'R-001'));

        $this->get(route('respondent.profile'))->assertOk()->assertSee('R-001');

        Livewire::test(ProfileStep::class)->call('startOver')->assertRedirect(route('respondent.profile'));

        $this->assertNull(RespondentSession::respondent());
    }

    public function test_thank_you_page_lets_the_next_respondent_start_fresh(): void
    {
        $respondent = $this->makeRespondent(Segment::sole(), 'R-001');
        RespondentSession::enter($respondent);
        RespondentSession::putDraft('profile', $this->profileAnswers());

        $this->get(route('respondent.thanks'))->assertOk()
            ->assertSee('action="'.route('respondent.restart').'"', false)
            ->assertSee('Mulai untuk responden baru');
        $this->get(route('home'))->assertOk()
            ->assertSee('masih tersimpan hasil dengan kode')
            ->assertSee('action="'.route('respondent.restart').'"', false);

        $this->post(route('respondent.restart'))->assertRedirect(route('respondent.profile'));

        $this->assertNull(RespondentSession::respondent());
        $this->assertSame([], RespondentSession::draft('profile'));
        $this->assertNotNull($respondent->fresh(), 'Data responden lama tetap tersimpan');

        $this->get(route('home'))->assertOk()->assertDontSee('masih tersimpan hasil dengan kode');
        $this->get(route('respondent.profile'))->assertOk()->assertDontSee('R-001');
        $this->get(route('respondent.result'))->assertRedirect(route('respondent.resume'));
    }

    public function test_restart_only_accepts_post(): void
    {
        $this->get('/responden-baru')->assertStatus(405);
    }
}
