<?php

namespace Tests\Feature\Respondent;

use App\Services\RecommendationService;
use App\Support\RespondentSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

/**
 * Aturan desain halaman responden: tanpa ikon, tanpa gradien, ilustrasi cangkir di setiap halaman.
 */
class RespondentDesignTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    /** Dua hiasan gelombang + satu ilustrasi cangkir; SVG lain berarti ada ikon. */
    private const EXPECTED_SVG_COUNT = 3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRecommendationData(precisionAtK: true);
    }

    private function assertRespondentDesign(string $html, string $page): void
    {
        $this->assertSame(self::EXPECTED_SVG_COUNT, substr_count($html, '<svg'), "Jumlah SVG di halaman {$page}");
        $this->assertStringContainsString('coffee-steam', $html, "Ilustrasi cangkir di halaman {$page}");
        $this->assertStringNotContainsStringIgnoringCase('gradient', $html, "Gradien di halaman {$page}");
        $this->assertStringNotContainsString('lucide', $html, "Ikon Lucide di halaman {$page}");
    }

    public function test_pages_before_submission_have_no_icons_and_show_the_cup(): void
    {
        foreach (['home' => 'Mulai', 'respondent.resume' => 'Buka hasilku', 'respondent.profile' => 'Selanjutnya'] as $route => $button) {
            $html = $this->get(route($route))->assertOk()->assertSee($button)->getContent();
            $this->assertRespondentDesign($html, $route);
        }

        RespondentSession::putDraft('profile', $this->profileAnswers());
        $html = $this->get(route('respondent.taste'))->assertOk()->assertSeeInOrder(['Kembali', 'Lihat rekomendasi'])->getContent();
        $this->assertRespondentDesign($html, 'respondent.taste');
    }

    public function test_pages_after_submission_have_no_icons_and_show_the_cup(): void
    {
        RespondentSession::enter(app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores()));

        $html = $this->get(route('respondent.result'))->assertOk()->assertSee('Saya sudah mencoba kopinya')->getContent();
        $this->assertRespondentDesign($html, 'respondent.result');

        $html = $this->get(route('respondent.satisfaction'))->assertOk()
            ->assertSee('Apakah kopi ini cocok dengan seleramu?')
            ->assertSeeInOrder(['Kembali', 'Kirim jawaban'])
            ->getContent();
        $this->assertRespondentDesign($html, 'respondent.satisfaction');

        $html = $this->get(route('respondent.thanks'))->assertOk()->assertSee('Lihat hasilku lagi')->getContent();
        $this->assertRespondentDesign($html, 'respondent.thanks');
    }

    public function test_profile_heading_has_coffee_colored_accent_and_long_options_use_one_column(): void
    {
        $html = $this->get(route('respondent.profile'))->assertOk()
            ->assertSeeText('Kenalan dulu, yuk')
            ->assertSee('<span class="text-coffee">dulu, yuk</span>', false)
            ->assertSee('placeholder="Contoh: NA"', false)
            ->getContent();

        // Usia (pendek) dua kolom; frekuensi dan penyajian (panjang) satu kolom.
        $this->assertSame(4, substr_count($html, 'class="grid gap-2.5 grid-cols-2"'));
        $this->assertSame(2, substr_count($html, 'class="grid gap-2.5"'));
    }

    public function test_respondent_sources_have_no_icons_or_gradients(): void
    {
        $views = collect([
            'layouts/public.blade.php', 'public/home.blade.php', 'respondent/result.blade.php', 'respondent/thanks.blade.php',
            'components/respondent-card.blade.php', 'components/respondent-heading.blade.php', 'components/coffee-cup.blade.php',
            'components/choice-group.blade.php', 'components/progress.blade.php',
        ])->map(fn ($path) => resource_path("views/{$path}"))
            ->merge(File::files(resource_path('views/livewire/respondent')));

        foreach ($views as $view) {
            $this->assertStringNotContainsString('lucide', File::get($view), (string) $view);
        }

        foreach ([resource_path('css/app.css'), ...$views] as $file) {
            $this->assertDoesNotMatchRegularExpression('/(linear|radial|conic)-gradient|bg-gradient|from-\w|via-\w/', File::get($file), (string) $file);
        }
    }

    public function test_steam_animation_respects_reduced_motion(): void
    {
        $css = File::get(resource_path('css/app.css'));

        $this->assertStringContainsString('@keyframes steam-rise', $css);
        $this->assertMatchesRegularExpression('/prefers-reduced-motion: reduce\)\s*\{\s*\.coffee-steam path\s*\{\s*animation: none;/', $css);
    }
}
