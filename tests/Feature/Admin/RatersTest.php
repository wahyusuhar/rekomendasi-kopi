<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Raters\Index;
use App\Models\Rater;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class RatersTest extends TestCase
{
    use CreatesCoffeeData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_page_lists_raters(): void
    {
        $this->makeRater('Penilai 1');

        $this->get(route('admin.raters.index'))
            ->assertOk()
            ->assertSee('<title>Penilai · Rekomendasi Kopi</title>', false)
            ->assertSee('Penilai 1')
            ->assertSee('<th>Instansi / Tempat Kerja</th>', false)
            ->assertDontSee('Kedai')
            ->assertSee('Pakar yang menilai profil sensori kopi')
            ->assertDontSee('Barista atau pakar');
    }

    public function test_shop_field_is_labelled_as_institution(): void
    {
        Livewire::test(Index::class)
            ->call('create')
            ->assertSee('Instansi / Tempat Kerja')
            ->set('name', 'Penilai Uji')
            ->set('shop', str_repeat('a', 101))
            ->call('save')
            ->assertHasErrors(['shop' => 'Kolom instansi / tempat kerja tidak boleh lebih dari 100 karakter.']);
    }

    public function test_validation_messages_are_indonesian(): void
    {
        Livewire::test(Index::class)
            ->call('create')
            ->set('name', '')
            ->set('experience_years', 'lima')
            ->set('assessed_at', 'bukan tanggal')
            ->call('save')
            ->assertHasErrors([
                'name' => 'Kolom nama wajib diisi.',
                'experience_years' => 'Kolom pengalaman (tahun) harus berupa bilangan bulat.',
                'assessed_at' => 'Kolom tanggal penilaian harus berupa tanggal yang valid.',
            ]);
    }

    public function test_seeded_rater_identity_can_be_completed(): void
    {
        $rater = $this->makeRater('Penilai 1');

        Livewire::test(Index::class)
            ->call('edit', $rater->id)
            ->assertSet('name', 'Penilai 1')
            ->set('shop', 'Instansi Uji')
            ->set('position', 'Head Barista')
            ->set('experience_years', '6')
            ->set('certification', 'Sertifikat Uji')
            ->set('assessed_at', '2026-12-04')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $rater->refresh();
        $this->assertSame('Instansi Uji', $rater->shop);
        $this->assertSame(6, $rater->experience_years);
        $this->assertSame('2026-12-04', $rater->assessed_at->toDateString());
    }

    public function test_rater_with_ratings_cannot_be_deleted(): void
    {
        $rater = $this->makeRater();
        $this->makeCoffee('Kopi A', [$rater]);
        $this->makeCoffee('Kopi B', [$rater]);
        $this->makeSegment()->weightRatings()->create(['rater_id' => $rater->id] + $this->scores());

        Livewire::test(Index::class)
            ->call('confirmDelete', $rater->id)
            ->assertSee('Penilai ini tidak bisa dihapus karena sudah memberi nilai sensori pada 2 kopi dan nilai kepentingan pada 1 segmen.')
            ->call('delete')
            ->assertNotDispatched('notify');

        $this->assertModelExists($rater);
    }

    public function test_rater_without_ratings_is_deleted_after_confirmation(): void
    {
        $rater = $this->makeRater();

        Livewire::test(Index::class)
            ->call('confirmDelete', $rater->id)
            ->assertSee('Hapus penilai')
            ->call('delete')
            ->assertDispatched('notify');

        $this->assertModelMissing($rater);
        $this->assertSame(0, Rater::count());
    }
}
