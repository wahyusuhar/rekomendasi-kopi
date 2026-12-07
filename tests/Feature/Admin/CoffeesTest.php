<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Coffees\Index;
use App\Livewire\Admin\Coffees\Show;
use App\Models\Coffee;
use App\Models\SensoryRating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class CoffeesTest extends TestCase
{
    use CreatesCoffeeData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        Storage::fake('public');
    }

    public function test_list_shows_profile_average_and_initials_without_photo(): void
    {
        $coffee = $this->makeCoffee('Arabika Gayo', [$this->makeRater('A'), $this->makeRater('B')]);
        $coffee->sensoryRatings()->first()->update(['acidity' => 4]);

        // asam (4 + 3) / 2 = 3,50
        $this->get(route('admin.coffees.index'))
            ->assertOk()
            ->assertSee('Arabika Gayo')
            ->assertSee('3,50')
            ->assertSee('AG');
    }

    public function test_coffee_validation(): void
    {
        $this->makeCoffee('Robusta');

        Livewire::test(Index::class)
            ->call('create')
            ->set('name', 'Robusta')
            ->set('bean_origin', '')
            ->set('brew_method', '')
            ->set('price', 'murah')
            ->call('save')
            ->assertHasErrors([
                'name' => 'nama sudah dipakai.',
                'bean_origin' => 'Kolom jenis biji & asal wajib diisi.',
                'brew_method' => 'Kolom metode seduh wajib diisi.',
                'price' => 'Kolom harga harus berupa bilangan bulat.',
            ]);
    }

    public function test_photo_must_be_image_of_at_most_two_megabytes(): void
    {
        Livewire::test(Index::class)
            ->call('create')
            ->set('photo', UploadedFile::fake()->image('besar.jpg')->size(2049))
            ->assertHasErrors(['photo' => 'max']);

        Livewire::test(Index::class)
            ->call('create')
            ->set('photo', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
            ->assertHasErrors(['photo']);
    }

    public function test_photo_is_stored_and_replaced(): void
    {
        Livewire::test(Index::class)
            ->call('create')
            ->set('name', 'Liberika')
            ->set('bean_origin', 'Liberika Temanggung')
            ->set('brew_method', 'Saring / Tubruk')
            ->set('photo', UploadedFile::fake()->image('liberika.webp'))
            ->call('save')
            ->assertHasNoErrors();

        $coffee = Coffee::sole();
        $oldPath = $coffee->photo_path;
        Storage::disk('public')->assertExists($oldPath);

        Livewire::test(Index::class)
            ->call('edit', $coffee->id)
            ->set('photo', UploadedFile::fake()->image('baru.png'))
            ->call('save')
            ->assertHasNoErrors();

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($coffee->fresh()->photo_path);
    }

    public function test_coffee_in_recommendations_cannot_be_deleted(): void
    {
        $coffee = $this->makeCoffee('Blend', [$this->makeRater()]);
        $respondent = $this->makeRespondent($this->makeSegment());
        $respondent->recommendations()->create(['coffee_id' => $coffee->id, 'rank' => 1, 'similarity' => 0.9, 'calculation_detail' => []]);

        Livewire::test(Index::class)
            ->call('confirmDelete', $coffee->id)
            ->assertSee('Kopi ini tidak bisa dihapus karena sudah masuk hasil rekomendasi 1 responden.')
            ->call('delete');

        $this->assertModelExists($coffee);
    }

    public function test_deleting_coffee_removes_its_ratings(): void
    {
        $coffee = $this->makeCoffee('Blend', [$this->makeRater()]);

        Livewire::test(Index::class)
            ->call('confirmDelete', $coffee->id)
            ->assertSee('Nilai sensori dari 1 penilai ikut terhapus.')
            ->call('delete')
            ->assertDispatched('notify');

        $this->assertModelMissing($coffee);
        $this->assertSame(0, SensoryRating::count());
    }

    public function test_sensory_values_must_be_integers_from_one_to_five(): void
    {
        $coffee = $this->makeCoffee();
        $rater = $this->makeRater();

        Livewire::test(Show::class, ['coffee' => $coffee])
            ->call('createRating')
            ->set('rater_id', $rater->id)
            ->set('acidity', 0)
            ->set('bitterness', 6)
            ->set('sweetness', '3.5')
            ->set('body', 'kuat')
            ->set('aroma', 3)
            ->call('saveRating')
            ->assertHasErrors([
                'acidity' => 'Kolom asam harus bernilai antara 1 sampai 5.',
                'bitterness' => 'Kolom pahit harus bernilai antara 1 sampai 5.',
                'sweetness' => 'Kolom manis harus berupa bilangan bulat.',
                'body' => 'Kolom body harus berupa bilangan bulat.',
                'aftertaste' => 'Kolom aftertaste wajib diisi.',
            ])
            ->assertHasNoErrors('aroma');

        $this->assertSame(0, SensoryRating::count());
    }

    public function test_one_rater_can_rate_a_coffee_only_once(): void
    {
        $rater = $this->makeRater();
        $coffee = $this->makeCoffee('Robusta', [$rater]);

        $component = Livewire::test(Show::class, ['coffee' => $coffee])
            ->call('createRating')
            ->set('rater_id', $rater->id);
        foreach ($this->scores(4) as $attribute => $value) {
            $component->set($attribute, $value);
        }
        $component->call('saveRating')
            ->assertHasErrors(['rater_id' => 'Penilai ini sudah punya nilai di sini. Ubah nilainya lewat tombol Ubah.']);

        $this->assertSame(1, $coffee->sensoryRatings()->count());
    }

    public function test_existing_rating_can_be_edited_and_other_coffee_can_be_rated(): void
    {
        $rater = $this->makeRater();
        $coffee = $this->makeCoffee('Robusta', [$rater]);
        $other = $this->makeCoffee('Liberika');
        $rating = $coffee->sensoryRatings()->sole();

        Livewire::test(Show::class, ['coffee' => $coffee])
            ->call('editRating', $rating->id)
            ->assertSet('rater_id', $rater->id)
            ->set('body', 5)
            ->call('saveRating')
            ->assertHasNoErrors();

        $this->assertSame(5, $rating->fresh()->body);

        $component = Livewire::test(Show::class, ['coffee' => $other])->call('createRating')->set('rater_id', $rater->id);
        foreach ($this->scores(2) as $attribute => $value) {
            $component->set($attribute, $value);
        }
        $component->call('saveRating')->assertHasNoErrors();

        $this->assertSame(1, $other->sensoryRatings()->count());
    }

    public function test_detail_shows_each_rater_average_row_and_radar(): void
    {
        $coffee = $this->makeCoffee('Gayo', [$this->makeRater('Penilai A'), $this->makeRater('Penilai B')]);
        $coffee->sensoryRatings()->first()->update(['aroma' => 5]);

        // aroma (5 + 3) / 2 = 4,00
        $this->get(route('admin.coffees.show', $coffee))
            ->assertOk()
            ->assertSee('Penilai A')
            ->assertSee('Penilai B')
            ->assertSee('Rata-rata (2 penilai)')
            ->assertSee('4,00')
            ->assertSee('radarChart', false);
    }

    public function test_radar_survives_modal_rerender_and_is_rekeyed_when_profile_changes(): void
    {
        $coffee = $this->makeCoffee('Gayo', [$this->makeRater('Penilai A')]);
        $rating = $coffee->sensoryRatings()->sole();
        $radarKey = function (string $html): string {
            $this->assertMatchesRegularExpression('/wire:key="radar-[0-9a-f]{32}" wire:ignore x-data="radarChart/', $html);
            preg_match('/wire:key="(radar-[0-9a-f]{32})"/', $html, $match);

            return $match[1];
        };

        $component = Livewire::test(Show::class, ['coffee' => $coffee]);
        $initial = $radarKey($component->html());

        $component->call('editRating', $rating->id);
        $this->assertSame($initial, $radarKey($component->html()), 'Membuka modal tidak mengganti grafik');

        $component->set('aroma', $rating->aroma === 5 ? 4 : 5)->call('saveRating')->assertHasNoErrors();
        $this->assertNotSame($initial, $radarKey($component->html()), 'Profil berubah, grafik dibuat ulang');
    }

    public function test_respondent_notice_is_shown_when_respondents_exist(): void
    {
        $this->get(route('admin.coffees.index'))->assertDontSee('hanya berlaku untuk responden berikutnya');

        $this->makeRespondent($this->makeSegment());

        $this->get(route('admin.coffees.index'))->assertSee('Sudah ada 1 responden. Perubahan di halaman ini hanya berlaku untuk responden berikutnya');
    }

    public function test_photo_url_follows_the_host_used_to_open_the_page(): void
    {
        $coffee = $this->makeCoffee('Kopi Berfoto');
        $coffee->update(['photo_path' => 'coffees/foto.jpg']);

        // HP responden membuka lewat IP laptop, bukan APP_URL (localhost).
        $this->get('http://192.168.0.10:8000/admin/kopi/'.$coffee->id)
            ->assertOk()
            ->assertSee('src="http://192.168.0.10:8000/storage/coffees/foto.jpg"', false);
    }
}
