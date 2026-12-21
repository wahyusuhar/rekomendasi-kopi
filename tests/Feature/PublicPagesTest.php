<?php

namespace Tests\Feature;

use App\Models\Coffee;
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
            ->assertSeeText('Cari kopi yang pas dengan lidahmu')
            ->assertSee('Mulai kuesioner')
            ->assertSee('dengan penilaian pakar')
            ->assertDontSee('barista')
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

    public function test_home_lists_every_coffee_from_the_database(): void
    {
        Coffee::create(['name' => 'Kopi Beranda', 'bean_origin' => 'Asal Uji', 'brew_method' => 'Tubruk']);
        Coffee::create(['name' => 'Kopi Berfoto', 'bean_origin' => 'Asal Lain', 'brew_method' => 'V60', 'photo_path' => 'coffees/uji.jpg']);

        $this->get('/')
            ->assertOk()
            ->assertSee('2 kopi · profil rasa dinilai pakar')
            ->assertSeeInOrder(['Kopi Beranda', 'Asal Uji', 'Tubruk'])
            ->assertSeeInOrder(['Kopi Berfoto', 'Asal Lain', 'V60'])
            ->assertSee('src="'.asset('storage/coffees/uji.jpg').'"', false)
            ->assertSee('src="'.asset('images/responden/beranda.jpg').'"', false);
    }
}
