<?php

namespace Tests\Feature\Respondent;

use App\Livewire\Respondent\Satisfaction;
use App\Models\QuestionnaireItem;
use App\Models\Respondent;
use App\Models\SatisfactionAnswer;
use App\Models\Setting;
use App\Services\RecommendationService;
use App\Support\RespondentSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class SatisfactionTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    private Respondent $respondent;

    private Collection $itemIds;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRecommendationData();

        $this->respondent = app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores());
        RespondentSession::enter($this->respondent);

        $this->itemIds = QuestionnaireItem::where('is_active', true)->orderBy('order')->pluck('id');
    }

    public function test_all_active_items_are_required(): void
    {
        Livewire::test(Satisfaction::class)
            ->set('answers', [$this->itemIds[0] => 4])
            ->call('submit')
            ->assertHasErrors(["answers.{$this->itemIds[1]}" => 'required'])
            ->assertSee('Masih ada pertanyaan yang belum dijawab')
            ->assertNoRedirect();

        Livewire::test(Satisfaction::class)
            ->set('answers', [$this->itemIds[0] => 6, $this->itemIds[1] => 0])
            ->call('submit')
            ->assertHasErrors(["answers.{$this->itemIds[0]}" => 'between', "answers.{$this->itemIds[1]}" => 'between']);

        $this->assertSame(0, SatisfactionAnswer::count());
    }

    public function test_questionnaire_cannot_be_filled_twice(): void
    {
        $this->answer()->assertRedirect(route('respondent.thanks'));

        $this->get(route('respondent.satisfaction'))->assertRedirect(route('respondent.thanks'));
        $this->get(route('respondent.result'))->assertOk()->assertSee('Kuesioner kepuasanmu sudah terkirim')->assertDontSee('Saya sudah mencoba kopinya');

        $this->assertSame(2, SatisfactionAnswer::count());
    }

    public function test_second_submission_from_an_open_page_does_not_duplicate_answers(): void
    {
        $component = Livewire::test(Satisfaction::class)->set('answers', [$this->itemIds[0] => 5, $this->itemIds[1] => 5]);

        $component->call('submit')->assertRedirect(route('respondent.thanks'));
        $component->set('answers', [$this->itemIds[0] => 1, $this->itemIds[1] => 1])->call('submit');

        $this->assertSame([5, 5], SatisfactionAnswer::orderBy('questionnaire_item_id')->pluck('score')->all());
    }

    public function test_precision_at_k_off_does_not_ask_or_store_matches(): void
    {
        $this->get(route('respondent.satisfaction'))->assertOk()->assertDontSee('Apakah kopi ini cocok dengan seleramu?');

        $this->answer()->assertHasNoErrors();

        $this->assertSame([null, null, null], $this->respondent->recommendations()->pluck('is_match')->all());
    }

    public function test_precision_at_k_on_requires_and_stores_a_match_for_each_top_coffee(): void
    {
        Setting::where('key', 'precision_at_k')->update(['value' => json_encode(true)]);
        [$first, $second] = $this->respondent->recommendations()->where('is_top', true)->get()->all();

        $this->get(route('respondent.satisfaction'))
            ->assertOk()
            ->assertSee('Apakah kopi ini cocok dengan seleramu?')
            ->assertSee($first->coffee->name)
            ->assertSee($second->coffee->name);

        $this->answer()->assertHasErrors(["matches.{$first->id}" => 'required', "matches.{$second->id}" => 'required']);
        $this->assertSame(0, SatisfactionAnswer::count());

        $this->answer(['matches' => [$first->id => '1', $second->id => '0']])
            ->assertHasNoErrors()
            ->assertRedirect(route('respondent.thanks'));

        $this->assertSame(
            [true, false, null],
            $this->respondent->recommendations()->orderBy('rank')->pluck('is_match')->all(),
        );
        $this->assertSame(2, SatisfactionAnswer::count());
    }

    public function test_match_answers_cannot_target_another_respondents_coffee(): void
    {
        Setting::where('key', 'precision_at_k')->update(['value' => json_encode(true)]);
        $other = app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores());
        $otherTop = $other->recommendations()->where('is_top', true)->first();

        $matches = $this->respondent->recommendations()->where('is_top', true)->pluck('id')->mapWithKeys(fn ($id) => [$id => '1'])->all();

        $this->answer(['matches' => $matches + [$otherTop->id => '0']])->assertRedirect(route('respondent.thanks'));

        $this->assertNull($otherTop->fresh()->is_match);
    }

    private function answer(array $extra = [])
    {
        $component = Livewire::test(Satisfaction::class)->set('answers', [$this->itemIds[0] => 4, $this->itemIds[1] => 3]);

        foreach ($extra as $property => $value) {
            $component->set($property, $value);
        }

        return $component->call('submit');
    }
}
