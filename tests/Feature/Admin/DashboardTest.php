<?php

namespace Tests\Feature\Admin;

use App\Models\Coffee;
use App\Models\QuestionnaireItem;
use App\Models\Rater;
use App\Models\Respondent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    private const PAGES = [
        'dashboard', 'raters.index', 'coffees.index', 'segments.index', 'questionnaire.index',
        'respondents.index', 'satisfaction.index', 'settings.edit', 'account.edit',
    ];

    public function test_dashboard_shows_counts_and_admin_name(): void
    {
        $admin = User::factory()->create(['name' => 'Peneliti Uji']);
        Rater::create(['name' => 'Penilai Uji']);
        Coffee::create(['name' => 'Kopi Uji 1', 'bean_origin' => 'Uji', 'brew_method' => 'Uji']);
        Coffee::create(['name' => 'Kopi Uji 2', 'bean_origin' => 'Uji', 'brew_method' => 'Uji']);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Peneliti Uji')
            ->assertSeeInOrder(['Kopi', '2', 'Penilai', '1', 'Responden', '0'])
            ->assertSee('Keluar');
    }

    public function test_menu_links_all_admin_pages(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/admin');

        foreach (self::PAGES as $route) {
            $response->assertSee('href="'.route("admin.{$route}").'"', false);
        }
        $response->assertDontSee('aria-disabled="true"', false);
    }

    public function test_dashboard_shows_coffee_cup_with_steam_and_research_title(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Peneliti Uji']))
            ->get('/admin')
            ->assertOk()
            ->assertSee('class="coffee-steam', false)
            ->assertSeeInOrder(['Halo, Peneliti Uji', config('app.name')]);
    }

    public function test_sidebar_can_be_toggled_from_header_on_every_admin_page(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (self::PAGES as $route) {
            $this->get(route("admin.{$route}"))
                ->assertSee('@click="toggleSidebar()" aria-controls="admin-sidebar"', false)
                ->assertSee('lg:sticky lg:top-0 lg:h-svh', false)
                ->assertSee('<header class="sticky top-0', false)
                ->assertSee("localStorage.getItem('admin-sidebar') === 'collapsed'", false);
        }
    }

    public function test_collapsed_sidebar_keeps_cup_and_icons_and_hides_only_text(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('admin.raters.index'))->assertOk();

        $response->assertSee('lg:in-data-[sidebar=collapsed]:w-16', false)
            ->assertSee('class="coffee-steam', false)
            ->assertSee('<span class="lg:in-data-[sidebar=collapsed]:sr-only">'.config('app.name').'</span>', false)
            ->assertSee('<span class="lg:in-data-[sidebar=collapsed]:sr-only">Penilai</span>', false)
            ->assertDontSee('lg:in-data-[sidebar=collapsed]:hidden', false);
    }

    public function test_all_admin_pages_render(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (self::PAGES as $route) {
            $this->get(route("admin.{$route}"))->assertOk();
        }
    }

    public function test_dashboard_without_respondents_shows_empty_states(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Belum ada responden. Distribusi segmen akan muncul setelah kuesioner pertama diisi.')
            ->assertSee('Belum ada responden yang mengisi kuesioner kepuasan.');
    }

    public function test_dashboard_shows_segment_distribution_and_satisfaction_index(): void
    {
        $strong = $this->makeSegment('Strong', 1);
        $fruity = $this->makeSegment('Fruity', 2);
        $item = QuestionnaireItem::create(['code' => 'K1', 'aspect' => 'Aspek', 'statement' => 'Pernyataan', 'order' => 1, 'is_active' => true]);

        // 3 responden Strong, 1 Fruity; 2 mengisi kepuasan dengan skor 4 dan 3 → 7 / 10 × 100 = 70% (Puas)
        foreach (['R-001', 'R-002', 'R-003'] as $code) {
            $this->makeRespondent($strong, $code);
        }
        $this->makeRespondent($fruity, 'R-004');
        Respondent::where('code', 'R-001')->sole()->satisfactionAnswers()->create(['questionnaire_item_id' => $item->id, 'score' => 4]);
        Respondent::where('code', 'R-004')->sole()->satisfactionAnswers()->create(['questionnaire_item_id' => $item->id, 'score' => 3]);

        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSeeInOrder(['Responden', '4', 'Sudah mengisi kepuasan', '2'])
            ->assertSeeInOrder(['Strong', '3 responden', '(75,00%)', 'Fruity', '1 responden', '(25,00%)'])
            ->assertSee('70,00%')
            ->assertSee('Puas');
    }
}
