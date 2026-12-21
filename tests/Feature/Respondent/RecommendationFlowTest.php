<?php

namespace Tests\Feature\Respondent;

use App\Livewire\Respondent\ProfileStep;
use App\Livewire\Respondent\Satisfaction;
use App\Livewire\Respondent\TasteStep;
use App\Models\Coffee;
use App\Models\QuestionnaireItem;
use App\Models\Recommendation;
use App\Models\Respondent;
use App\Models\SatisfactionAnswer;
use App\Models\Segment;
use App\Support\RespondentSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class RecommendationFlowTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRecommendationData();
    }

    public function test_full_flow_from_profile_to_thank_you_page(): void
    {
        $this->get(route('respondent.profile'))->assertOk()->assertSee('Langkah 1 dari 4');

        $profile = Livewire::test(ProfileStep::class);
        foreach ($this->profileAnswers(['initials' => ' uj ']) as $field => $value) {
            $profile->set($field, $value);
        }
        $profile->call('next')->assertHasNoErrors()->assertRedirect(route('respondent.taste'));

        $this->assertSame('UJ', RespondentSession::draft('profile')['initials']);
        $this->assertSame(0, Respondent::count());

        $this->get(route('respondent.taste'))->assertOk()->assertSee('Langkah 2 dari 4');

        $taste = Livewire::test(TasteStep::class);
        foreach ($this->scores(4) as $attribute => $value) {
            $taste->set($attribute, $value);
        }
        $taste->call('submit')->assertHasNoErrors()->assertRedirect(route('respondent.result'));

        $respondent = Respondent::sole();
        $this->assertSame('R-001', $respondent->code);
        $this->assertSame('UJ', $respondent->initials);
        $this->assertSame(4, $respondent->acidity);
        $this->assertSame([], RespondentSession::draft('profile'));
        $this->assertSame(3, $respondent->recommendations()->count());
        $this->assertSame(2, $respondent->recommendations()->where('is_top', true)->count());

        $this->get(route('respondent.result'))
            ->assertOk()
            ->assertSee('Langkah 3 dari 4')
            ->assertSee('R-001')
            ->assertSee('Segmen Uji')
            ->assertSee($respondent->segment_reason)
            ->assertSee('2 kopi yang paling cocok untukmu')
            ->assertSee('100,0%')
            ->assertSee('1,0000')
            ->assertSee('Cara menghitung (bobot tipe Segmen Uji)')
            ->assertSee('Lihat perbandingan rasa')
            ->assertSee('Isi kuesioner kepuasan')
            ->assertDontSee('Kopi Tiga');

        $this->get(route('respondent.satisfaction'))
            ->assertOk()
            ->assertSee('Langkah 4 dari 4')
            ->assertSee('Pernyataan uji pertama')
            ->assertDontSee('Pernyataan nonaktif')
            ->assertDontSee('Cocok');

        $items = QuestionnaireItem::where('is_active', true)->pluck('id');
        Livewire::test(Satisfaction::class)
            ->set('answers', [$items[0] => 5, $items[1] => 4])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('respondent.thanks'));

        $this->assertSame([5, 4], $respondent->satisfactionAnswers()->orderBy('questionnaire_item_id')->pluck('score')->all());

        $this->get(route('respondent.thanks'))->assertOk()->assertSee('Terima kasih')->assertSee('R-001');
    }

    public function test_profile_answers_are_validated(): void
    {
        Livewire::test(ProfileStep::class)
            ->call('next')
            ->assertHasErrors(['initials' => 'required', 'age_range' => 'required', 'gender' => 'required',
                'occupation' => 'required', 'frequency' => 'required', 'serving_preference' => 'required', 'bean_preference' => 'required'])
            ->assertNoRedirect();

        $component = Livewire::test(ProfileStep::class);
        foreach ($this->profileAnswers(['initials' => 'ABCDEFGHIJK', 'gender' => 'Lainnya', 'serving_preference' => 'Espresso']) as $field => $value) {
            $component->set($field, $value);
        }
        $component->call('next')->assertHasErrors(['initials' => 'max', 'gender' => 'in', 'serving_preference' => 'in']);
    }

    public function test_profile_answers_survive_page_reload(): void
    {
        Livewire::test(ProfileStep::class)->set('initials', 'AB')->set('gender', 'Laki-laki');

        Livewire::test(ProfileStep::class)->assertSet('initials', 'AB')->assertSet('gender', 'Laki-laki');
    }

    public function test_taste_scores_are_required_and_between_one_and_five(): void
    {
        RespondentSession::putDraft('profile', $this->profileAnswers());

        Livewire::test(TasteStep::class)
            ->set('acidity', 0)
            ->set('bitterness', 6)
            ->set('sweetness', 'abc')
            ->call('submit')
            ->assertHasErrors(['acidity' => 'between', 'bitterness' => 'between', 'sweetness' => 'integer',
                'body' => 'required', 'aroma' => 'required', 'aftertaste' => 'required']);

        $this->assertSame(0, Respondent::count());
    }

    public function test_taste_step_without_profile_goes_back_to_step_one(): void
    {
        $this->get(route('respondent.taste'))->assertRedirect(route('respondent.profile'));
    }

    public function test_submitting_twice_creates_one_respondent(): void
    {
        RespondentSession::putDraft('profile', $this->profileAnswers());

        $taste = Livewire::test(TasteStep::class);
        foreach ($this->scores() as $attribute => $value) {
            $taste->set($attribute, $value);
        }

        $taste->call('submit')->assertRedirect(route('respondent.result'));
        $taste->call('submit')->assertRedirect(route('respondent.result'));

        $this->assertSame(1, Respondent::count());
        $this->assertSame(3, Recommendation::count());
    }

    public function test_submission_is_ignored_while_another_is_in_progress(): void
    {
        RespondentSession::putDraft('profile', $this->profileAnswers());

        $taste = Livewire::test(TasteStep::class);
        foreach ($this->scores() as $attribute => $value) {
            $taste->set($attribute, $value);
        }

        $lock = Cache::lock('respondent:submit:'.session()->getId(), 10);
        $lock->get();

        $taste->call('submit')->assertNoRedirect();
        $this->assertSame(0, Respondent::count());

        $lock->release();

        $taste->call('submit')->assertRedirect(route('respondent.result'));
        $this->assertSame(1, Respondent::count());
    }

    public function test_polite_message_when_segment_has_no_weights(): void
    {
        Segment::sole()->weightRatings()->delete();

        $this->assertUnavailable();
    }

    public function test_polite_message_when_no_coffee_has_sensory_scores(): void
    {
        Coffee::query()->each(fn (Coffee $coffee) => $coffee->sensoryRatings()->delete());

        $this->assertUnavailable();
    }

    public function test_result_page_hides_technical_terms_outside_calculation_detail(): void
    {
        $this->completeTasteStep();

        $html = $this->get(route('respondent.result'))->assertOk()->getContent();
        $outsideDetail = preg_replace('/<div data-calculation.*?<\/div>/s', '', $html, -1, $boxes);
        $this->assertSame(2, $boxes, 'Kotak cara menghitung untuk tiap kopi');

        foreach (['Weighted Cosine', 'similarity', 'vektor', 'bobot'] as $term) {
            $this->assertStringNotContainsStringIgnoringCase($term, strip_tags($outsideDetail), $term);
        }
    }

    private function assertUnavailable(): void
    {
        RespondentSession::putDraft('profile', $this->profileAnswers());

        $taste = Livewire::test(TasteStep::class);
        foreach ($this->scores() as $attribute => $value) {
            $taste->set($attribute, $value);
        }

        $taste->call('submit')
            ->assertNoRedirect()
            ->assertSet('unavailable', true)
            ->assertSee('Maaf, rekomendasi belum bisa dibuat')
            ->assertSee('Beri tahu petugas, lalu coba lagi')
            ->assertDontSee('petugas kedai');

        $this->assertSame(0, Respondent::count());
        $this->assertSame(0, SatisfactionAnswer::count());
        $this->assertNotSame([], RespondentSession::draft('profile'));
    }

    private function completeTasteStep(): Respondent
    {
        RespondentSession::putDraft('profile', $this->profileAnswers());

        $taste = Livewire::test(TasteStep::class);
        foreach ($this->scores() as $attribute => $value) {
            $taste->set($attribute, $value);
        }
        $taste->call('submit');

        return Respondent::sole();
    }
}
