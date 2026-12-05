<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Settings\Edit;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use CreatesCoffeeData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_top_n_is_limited_to_profiled_coffees(): void
    {
        $rater = $this->makeRater();
        $this->makeCoffee('Kopi A', [$rater]);
        $this->makeCoffee('Kopi B', [$rater]);
        $this->makeCoffee('Kopi tanpa nilai');

        Livewire::test(Edit::class)
            ->set('top_n', 3)
            ->call('save')
            ->assertHasErrors(['top_n' => 'Jumlah rekomendasi maksimal 2, sesuai jumlah kopi yang sudah punya nilai sensori.'])
            ->set('top_n', 0)
            ->call('save')
            ->assertHasErrors(['top_n' => 'Kolom jumlah rekomendasi (Top-N) minimal bernilai 1.']);
    }

    public function test_settings_are_saved(): void
    {
        $rater = $this->makeRater();
        $this->makeCoffee('Kopi A', [$rater]);
        $this->makeCoffee('Kopi B', [$rater]);

        Livewire::test(Edit::class)
            ->set('research_title', '  Judul Uji  ')
            ->set('top_n', '2')
            ->set('precision_at_k', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertSame('Judul Uji', Setting::valueOf('research_title'));
        $this->assertSame(2, Setting::valueOf('top_n'));
        $this->assertTrue(Setting::valueOf('precision_at_k'));
    }

    public function test_empty_research_title_falls_back_to_app_name(): void
    {
        $this->makeCoffee('Kopi A', [$this->makeRater()]);
        Setting::create(['key' => 'research_title', 'value' => 'Judul lama']);

        Livewire::test(Edit::class)
            ->set('research_title', '')
            ->set('top_n', 1)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull(Setting::valueOf('research_title'));
        $this->assertSame(config('app.name'), Setting::researchTitle());
    }

    public function test_page_shows_respondent_notice(): void
    {
        $this->makeRespondent($this->makeSegment());

        $this->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Sudah ada 1 responden.');
    }
}
