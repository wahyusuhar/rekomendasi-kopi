<?php

namespace Tests\Feature\Respondent;

use App\Models\User;
use App\Services\RecommendationService;
use App\Support\RespondentSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

/**
 * Aturan desain halaman responden (tema gelap): tanpa ikon, ilustrasi, atau SVG hiasan; navbar kaca di setiap halaman
 * dengan menu aktif sesuai halaman.
 */
class RespondentDesignTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRecommendationData();
    }

    private function assertRespondentDesign(string $html, string $page, ?string $activeMenu): void
    {
        $this->assertSame(0, substr_count($html, '<svg'), "SVG di halaman {$page}");
        $this->assertStringNotContainsString('coffee-steam', $html, "Ilustrasi cangkir di halaman {$page}");
        $this->assertStringNotContainsString('lucide', $html, "Ikon Lucide di halaman {$page}");
        $this->assertStringContainsString('data-theme="night"', $html, "Tema gelap di halaman {$page}");
        $this->assertStringContainsString(e(config('app.name')).'<span class="text-night-caramel">.</span>', $html, "Navbar di halaman {$page}");
        $this->assertStringNotContainsStringIgnoringCase('Garasi', $html, "Nama kedai lama di halaman {$page}");
        $this->assertStringContainsString('href="'.route('respondent.resume').'"', $html, "Tombol buka hasil di halaman {$page}");

        preg_match_all('/aria-current="page"[^>]*>([^<]+)</', $html, $matches);
        $this->assertSame($activeMenu ? [$activeMenu, $activeMenu] : [], $matches[1], "Menu aktif di halaman {$page}");
    }

    public function test_pages_before_submission_have_no_icons_and_show_the_navbar(): void
    {
        $pages = [
            'home' => ['Mulai kuesioner', 'Beranda'],
            'respondent.resume' => ['Buka hasilku', null],
            'respondent.profile' => ['Selanjutnya', 'Kuesioner'],
        ];

        foreach ($pages as $route => [$button, $activeMenu]) {
            $html = $this->get(route($route))->assertOk()->assertSee($button)->getContent();
            $this->assertRespondentDesign($html, $route, $activeMenu);
        }

        RespondentSession::putDraft('profile', $this->profileAnswers());
        $html = $this->get(route('respondent.taste'))->assertOk()
            ->assertSee('Langkah 2 dari 4')
            ->assertSeeInOrder(['Asam', 'Seberapa kuat rasa asam segar', 'Tidak asam', 'Sangat asam'])
            ->assertSeeInOrder(['Kembali', '0 dari 6 terjawab', 'Lihat rekomendasi'])
            ->getContent();
        $this->assertRespondentDesign($html, 'respondent.taste', 'Kuesioner');
    }

    public function test_pages_after_submission_have_no_icons_and_show_the_navbar(): void
    {
        RespondentSession::enter(app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores()));

        $html = $this->get(route('respondent.result'))->assertOk()
            ->assertSeeInOrder(['Tipe seleramu', 'Segmen Uji', 'Kode responden', 'R-001'])
            ->assertSeeInOrder(['Pilihan 1', 'Seleramu', 'Kopi ini', 'Cara menghitung', 'Lihat perbandingan rasa', 'Isi kuesioner kepuasan'])
            ->getContent();
        $this->assertRespondentDesign($html, 'respondent.result', 'Hasil');
        $this->assertStringNotContainsString('radarChart', $html);

        $html = $this->get(route('respondent.satisfaction'))->assertOk()
            ->assertDontSee('Apakah kopi ini cocok dengan seleramu?')
            ->assertDontSee('Tidak cocok')
            ->assertSee('dari 2 terjawab')
            ->assertSeeInOrder(['01 · Aspek Uji', 'Pernyataan uji pertama', '02 · Aspek Uji', 'Pernyataan uji kedua'])
            ->assertSeeInOrder(['Kembali', 'Kirim jawaban'])
            ->getContent();
        $this->assertRespondentDesign($html, 'respondent.satisfaction', 'Kepuasan');

        $html = $this->get(route('respondent.thanks'))->assertOk()->assertSee('Lihat hasilku lagi')->getContent();
        $this->assertRespondentDesign($html, 'respondent.thanks', null);
    }

    public function test_taste_scale_shows_intensity_labels_per_attribute(): void
    {
        RespondentSession::putDraft('profile', $this->profileAnswers());

        $this->assertSame(array_keys(config('coffee.attributes')), array_keys(config('coffee.scale_labels')));

        $this->get(route('respondent.taste'))->assertOk()
            ->assertSee('Pilih 1 sampai 5 untuk tiap rasa sesuai tingkat rasa yang kamu suka. 1 berarti hampir tidak terasa, 5 berarti sangat kuat terasa.')
            ->assertSeeInOrder([
                'Asam', 'Tidak asam', 'Sangat asam',
                'Pahit', 'Tidak pahit', 'Sangat pahit',
                'Manis', 'Tidak manis', 'Sangat manis',
                'Body', 'Sangat ringan', 'Sangat pekat',
                'Aroma', 'Sangat lemah', 'Sangat kuat',
                'Aftertaste', 'Sangat singkat', 'Sangat lama',
            ])
            ->assertDontSee('Tidak suka')
            ->assertDontSee('Sangat suka');
    }

    public function test_result_and_satisfaction_menus_stay_locked_until_the_questionnaire_is_finished(): void
    {
        $resultLink = 'href="'.route('respondent.result').'"';
        $satisfactionLink = 'href="'.route('respondent.satisfaction').'"';

        RespondentSession::putDraft('profile', $this->profileAnswers());

        foreach (['home', 'respondent.profile', 'respondent.taste', 'respondent.resume'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();

            $this->assertStringNotContainsString($resultLink, $html, "Menu Hasil terkunci di {$route}");
            $this->assertStringNotContainsString($satisfactionLink, $html, "Menu Kepuasan terkunci di {$route}");
            $this->assertSame(4, substr_count($html, 'aria-disabled="true"'), "Dua menu terkunci (desktop dan HP) di {$route}");
            $this->assertStringContainsString('href="'.route('respondent.profile').'"', $html);
        }

        RespondentSession::enter(app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores()));

        foreach (['home', 'respondent.profile', 'respondent.result', 'respondent.satisfaction'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();

            $this->assertStringContainsString($resultLink, $html, "Menu Hasil terbuka di {$route}");
            $this->assertStringContainsString($satisfactionLink, $html, "Menu Kepuasan terbuka di {$route}");
            $this->assertStringContainsString('href="'.route('home').'"', $html);
            $this->assertStringNotContainsString('aria-disabled="true"', $html, $route);
        }
    }

    public function test_profile_uses_segmented_choices_and_a_radio_list_for_serving(): void
    {
        $html = $this->get(route('respondent.profile'))->assertOk()
            ->assertSee('Langkah 1 dari 4')
            ->assertSeeText('Tentang kamu')
            ->assertSee('placeholder="Contoh: NA"', false)
            ->assertSee('0 dari 7 terjawab')
            ->getContent();

        // Usia satu baris lima kolom; kesibukan dan jenis biji empat kolom (dua di HP); jenis kelamin dan frekuensi dua kolom.
        $this->assertSame(1, substr_count($html, 'grid-cols-5'));
        $this->assertSame(2, substr_count($html, 'grid-cols-2 sm:grid-cols-4'));
        $this->assertSame(5 + 2 + 4 + 4 + 4, substr_count($html, 'class="peer sr-only"'));

        // Penyajian favorit: daftar radio bulat yang tetap berupa input radio asli.
        $this->assertSame(5, substr_count($html, 'name="serving_preference"'));
        $this->assertSame(5, substr_count($html, 'appearance-none rounded-full'));
    }

    public function test_respondent_sources_have_no_icons_illustrations_or_inline_gradients(): void
    {
        $views = collect([
            'layouts/public.blade.php', 'public/home.blade.php', 'respondent/result.blade.php', 'respondent/thanks.blade.php',
            'components/choice-group.blade.php', 'components/coffee-photo.blade.php',
        ])->map(fn ($path) => resource_path("views/{$path}"))
            ->merge(File::glob(resource_path('views/components/respondent-*.blade.php')))
            ->merge(File::files(resource_path('views/livewire/respondent')));

        foreach ($views as $view) {
            $source = File::get($view);

            $this->assertStringNotContainsString('lucide', $source, (string) $view);
            $this->assertStringNotContainsString('<svg', $source, (string) $view);
            $this->assertStringNotContainsString('x-coffee-cup', $source, (string) $view);
            $this->assertStringNotContainsString('x-radar-chart', $source, (string) $view);
            $this->assertDoesNotMatchRegularExpression('/(linear|radial|conic)-gradient|bg-gradient|from-\w|via-\w/', $source, (string) $view);
        }
    }

    public function test_navbar_links_to_admin_login_or_dashboard(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('href="'.route('admin.login').'"', false)
            ->assertSee('Masuk admin');

        $this->actingAs(User::factory()->create())
            ->get(route('home'))->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('Dasbor admin')
            ->assertDontSee('Masuk admin');
    }

    public function test_admin_login_matches_the_respondent_design(): void
    {
        $html = $this->get(route('admin.login'))->assertOk()
            ->assertSeeInOrder(['Masuk admin', 'Email', 'Kata sandi', 'Tampilkan', 'Ingat saya', 'Masuk', 'Kembali ke beranda'])
            ->assertSee('src="'.asset('images/responden/beranda.jpg').'"', false)
            ->getContent();

        $this->assertRespondentDesign($html, 'admin.login', null);
        $this->assertStringNotContainsString('preserveAspectRatio', $html, 'Hiasan gelombang lama');
    }

    public function test_steam_animation_respects_reduced_motion(): void
    {
        $css = File::get(resource_path('css/app.css'));

        $this->assertStringContainsString('@keyframes steam-rise', $css);
        $this->assertMatchesRegularExpression('/prefers-reduced-motion: reduce\)\s*\{\s*\.coffee-steam path\s*\{\s*animation: none;/', $css);
    }
}
