<?php

namespace Tests\Feature;

use App\Models\Coffee;
use App\Models\QuestionnaireItem;
use App\Models\Rater;
use App\Models\Segment;
use App\Models\User;
use App\Support\AttributeVector;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InitialDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeds_the_wonosobo_rater(): void
    {
        $rater = Rater::sole();

        $this->assertSame('Sulthanul Arifien', $rater->name);
        $this->assertSame('UPTD BLK Kabupaten Wonosobo', $rater->shop);
        $this->assertSame('Instruktur Non-ASN / Asesor Kebaristaan Pengolahan Kopi', $rater->position);
        $this->assertSame(3, $rater->experience_years);
        $this->assertSame('Metodologi, Barista, Grader, Pengolahan Kopi Industrial', $rater->certification);
        $this->assertSame('2026-12-15', $rater->assessed_at->toDateString());
    }

    public function test_seeds_ten_local_coffees_with_their_sensory_values(): void
    {
        $this->assertSame([
            'Arabika Bowongso Sumbing', 'Arabika Kalijeruk Sumbing', 'Arabika Lemah Abang Sindoro', 'Arabika Slukatan', 'Arabika Tambi',
            'Robusta Kalikajar', 'Robusta Kaliwiro', 'Robusta Kepil', 'Robusta Leksono', 'Robusta Sapuran',
        ], Coffee::orderBy('name')->pluck('name')->all());

        $slukatan = Coffee::where('name', 'Arabika Slukatan')->sole();
        $this->assertSame('Arabika', $slukatan->bean_origin);
        $this->assertSame('Seduh 11 g kopi / 200 ml air', $slukatan->brew_method);
        $this->assertNull($slukatan->notes);
        $this->assertSame(
            ['acidity' => 3, 'bitterness' => 2, 'sweetness' => 5, 'body' => 3, 'aroma' => 4, 'aftertaste' => 4],
            AttributeVector::from($slukatan->sensoryRatings()->sole()->toArray()),
        );

        $sapuran = Coffee::where('name', 'Robusta Sapuran')->sole();
        $this->assertSame('Robusta', $sapuran->bean_origin);
        $this->assertSame(
            ['acidity' => 2, 'bitterness' => 4, 'sweetness' => 3, 'body' => 5, 'aroma' => 3, 'aftertaste' => 4],
            AttributeVector::from($sapuran->sensoryRatings()->sole()->toArray()),
        );
    }

    public function test_segment_importance_keeps_its_values_under_the_new_rater(): void
    {
        $strong = Segment::where('name', 'Strong')->sole()->weightRatings()->sole();

        $this->assertSame(Rater::sole()->id, $strong->rater_id);
        $this->assertSame(
            ['acidity' => 3, 'bitterness' => 5, 'sweetness' => 2, 'body' => 5, 'aroma' => 2, 'aftertaste' => 4],
            AttributeVector::from($strong->toArray()),
        );
    }

    public function test_seeds_admin_segments_questionnaire_and_settings(): void
    {
        $this->assertSame('admin@gmail.com', User::sole()->email);
        $this->assertSame(3, Segment::count());
        $this->assertSame(10, QuestionnaireItem::count());
    }
}
