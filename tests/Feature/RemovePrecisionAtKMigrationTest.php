<?php

namespace Tests\Feature;

use App\Models\Recommendation;
use App\Models\Setting;
use App\Services\RecommendationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class RemovePrecisionAtKMigrationTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    private Migration $migration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->migration = require database_path('migrations/2026_12_21_000001_remove_precision_at_k.php');
    }

    public function test_drops_match_column_and_setting_but_keeps_existing_data(): void
    {
        $this->seedRecommendationData();
        $respondent = app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores());

        // Keadaan database lama sebelum migrasi ini.
        $this->migration->down();
        DB::table('recommendations')->where('respondent_id', $respondent->id)->update(['is_match' => true]);
        $this->assertTrue(Schema::hasColumn('recommendations', 'is_match'));
        $this->assertSame(1, Setting::where('key', 'precision_at_k')->count());

        $this->migration->up();

        $this->assertFalse(Schema::hasColumn('recommendations', 'is_match'));
        $this->assertSame(0, Setting::where('key', 'precision_at_k')->count());
        $this->assertSame(2, Setting::valueOf('top_n'));
        $this->assertSame(3, Recommendation::where('respondent_id', $respondent->id)->count());
        $this->assertSame(2, Recommendation::where('respondent_id', $respondent->id)->where('is_top', true)->count());
    }

    public function test_running_up_twice_is_safe(): void
    {
        $this->migration->up();
        $this->migration->up();

        $this->assertFalse(Schema::hasColumn('recommendations', 'is_match'));
    }
}
