<?php

namespace Tests\Feature;

use App\Models\Coffee;
use App\Models\QuestionnaireItem;
use App\Models\Rater;
use App\Models\Recommendation;
use App\Models\Respondent;
use App\Models\SatisfactionAnswer;
use App\Models\Segment;
use App\Models\Setting;
use App\Models\User;
use App\Models\WeightRating;
use App\Support\AttributeVector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class ReplaceInitialDataTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        // Keadaan laptop lama: admin, segmen dari data awal, kuesioner, pengaturan, serta kopi dan penilai lama.
        $this->admin = User::factory()->create(['email' => 'admin@gmail.com']);
        $rater = $this->makeRater('Penilai Lama');

        foreach (['Strong', 'Fruity', 'Sweet / Milky'] as $priority => $name) {
            $this->makeSegment($name, $priority + 1)->weightRatings()->create(['rater_id' => $rater->id] + $this->scores());
        }

        $this->makeCoffee('Kopi Lama Satu', [$rater]);
        $this->makeCoffee('Kopi Lama Dua', [$rater]);

        QuestionnaireItem::create(['code' => 'K1', 'aspect' => 'Uji', 'statement' => 'Pernyataan uji', 'order' => 1]);
        Setting::create(['key' => 'top_n', 'value' => 3]);
    }

    public function test_stops_when_respondents_exist_without_the_delete_option(): void
    {
        $this->makeAnsweredRespondent();

        $this->artisan('data:ganti-awal', ['--force' => true])
            ->expectsOutputToContain('Sudah ada 1 responden')
            ->assertFailed();

        $this->assertSame(1, Respondent::count());
        $this->assertSame(2, Coffee::count());
        $this->assertSame('Penilai Lama', Rater::sole()->name);
    }

    public function test_replaces_coffees_and_rater_and_keeps_admin_segments_questionnaire_and_settings(): void
    {
        $segmentIds = Segment::orderBy('id')->pluck('id')->all();
        Storage::disk('public')->put('coffees/lama.jpg', 'foto');
        Coffee::where('name', 'Kopi Lama Satu')->update(['photo_path' => 'coffees/lama.jpg']);

        $this->artisan('data:ganti-awal', ['--force' => true])->assertSuccessful();

        $this->assertSame(10, Coffee::count());
        $this->assertFalse(Coffee::where('name', 'Kopi Lama Satu')->exists());
        $this->assertSame('Sulthanul Arifien', Rater::sole()->name);
        $this->assertSame(
            ['acidity' => 3, 'bitterness' => 2, 'sweetness' => 5, 'body' => 3, 'aroma' => 4, 'aftertaste' => 4],
            AttributeVector::from(Coffee::where('name', 'Arabika Slukatan')->sole()->sensoryRatings()->sole()->toArray()),
        );
        Storage::disk('public')->assertMissing('coffees/lama.jpg');

        $this->assertModelExists($this->admin);
        $this->assertSame($segmentIds, Segment::orderBy('id')->pluck('id')->all());
        $this->assertSame(1, QuestionnaireItem::count());
        $this->assertSame(3, Setting::where('key', 'top_n')->value('value'));

        $strong = Segment::where('name', 'Strong')->sole()->weightRatings()->sole();
        $this->assertSame(Rater::sole()->id, $strong->rater_id);
        $this->assertSame(
            ['acidity' => 3, 'bitterness' => 5, 'sweetness' => 2, 'body' => 5, 'aroma' => 2, 'aftertaste' => 4],
            AttributeVector::from($strong->toArray()),
        );
        $this->assertSame(3, WeightRating::count());
    }

    public function test_delete_option_also_removes_respondents_and_their_answers(): void
    {
        $this->makeAnsweredRespondent();

        $this->artisan('data:ganti-awal', ['--hapus-responden' => true, '--force' => true])->assertSuccessful();

        $this->assertSame(0, Respondent::count());
        $this->assertSame(0, Recommendation::count());
        $this->assertSame(0, SatisfactionAnswer::count());
        $this->assertSame(10, Coffee::count());
        $this->assertSame(1, QuestionnaireItem::count());
        $this->assertModelExists($this->admin);
    }

    public function test_asks_for_confirmation_and_changes_nothing_when_declined(): void
    {
        $this->artisan('data:ganti-awal')
            ->expectsConfirmation('Lanjutkan?', 'no')
            ->assertFailed();

        $this->assertSame(2, Coffee::count());
        $this->assertSame('Penilai Lama', Rater::sole()->name);
    }

    public function test_stops_when_segment_names_do_not_match_the_file(): void
    {
        Segment::where('name', 'Strong')->update(['name' => 'Kuat']);

        $this->artisan('data:ganti-awal', ['--force' => true])
            ->expectsOutputToContain('Segmen di data-awal.json tidak ada di database: Strong')
            ->assertFailed();

        $this->assertSame('Penilai Lama', Rater::sole()->name);
    }

    private function makeAnsweredRespondent(): void
    {
        $respondent = $this->makeRespondent(Segment::where('name', 'Strong')->sole());

        Recommendation::create([
            'respondent_id' => $respondent->id,
            'coffee_id' => Coffee::first()->id,
            'rank' => 1,
            'similarity' => 0.9,
            'is_top' => true,
            'calculation_detail' => [],
        ]);
        SatisfactionAnswer::create([
            'respondent_id' => $respondent->id,
            'questionnaire_item_id' => QuestionnaireItem::sole()->id,
            'score' => 4,
        ]);
    }
}
