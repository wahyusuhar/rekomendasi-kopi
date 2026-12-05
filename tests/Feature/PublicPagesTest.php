<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_research_title_and_start_button(): void
    {
        Setting::create(['key' => 'research_title', 'value' => 'Judul Penelitian Uji']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Judul Penelitian Uji')
            ->assertSeeText('Cari kopi yang cocok dengan seleramu')
            ->assertSee('<span class="text-coffee">cocok dengan seleramu</span>', false)
            ->assertSee('href="'.route('respondent.profile').'"', false)
            ->assertSee('href="'.route('respondent.resume').'"', false);
    }

    public function test_header_falls_back_to_app_name_when_title_is_empty(): void
    {
        Setting::create(['key' => 'research_title', 'value' => '']);

        $this->get('/')->assertOk()->assertSee(config('app.name'));
    }

    public function test_header_falls_back_to_app_name_when_title_is_missing(): void
    {
        $this->get('/')->assertOk()->assertSee(config('app.name'));
    }
}
