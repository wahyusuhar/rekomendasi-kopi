<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Segments\Index;
use App\Livewire\Admin\Segments\Show;
use App\Models\Segment;
use App\Models\User;
use App\Models\WeightRating;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class SegmentsTest extends TestCase
{
    use CreatesCoffeeData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_segment_validation(): void
    {
        $this->makeSegment('Strong', 1);

        Livewire::test(Index::class)
            ->call('create')
            ->set('name', 'Strong')
            ->set('determinant_attributes', [])
            ->set('related_servings', ['teh_tarik'])
            ->set('priority', 1)
            ->call('save')
            ->assertHasErrors([
                'name' => 'nama sudah dipakai.',
                'determinant_attributes' => 'Pilih minimal satu atribut penentu.',
                'related_servings.0',
                'priority' => 'Prioritas ini sudah dipakai segmen lain.',
            ]);

        Livewire::test(Index::class)
            ->call('create')
            ->set('name', 'Lain')
            ->set('determinant_attributes', ['rasa_lain'])
            ->call('save')
            ->assertHasErrors(['determinant_attributes.0']);
    }

    public function test_segment_is_saved_in_config_order(): void
    {
        Livewire::test(Index::class)
            ->call('create')
            ->assertSet('priority', 1)
            ->set('name', 'Fruity')
            ->set('description', 'Suka asam buah')
            ->set('determinant_attributes', ['aroma', 'acidity'])
            ->set('related_servings', ['manual_brew'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $segment = Segment::sole();
        $this->assertSame(['acidity', 'aroma'], $segment->determinant_attributes);
        $this->assertSame(['manual_brew'], $segment->related_servings);
    }

    public function test_segment_with_respondents_cannot_be_deleted(): void
    {
        $segment = $this->makeSegment();
        $this->makeRespondent($segment);
        $this->makeRespondent($segment, 'R-002');

        Livewire::test(Index::class)
            ->call('confirmDelete', $segment->id)
            ->assertSee('Segmen ini tidak bisa dihapus karena sudah menjadi segmen 2 responden.')
            ->call('delete');

        $this->assertModelExists($segment);
    }

    public function test_deleting_segment_removes_its_weight_ratings(): void
    {
        $segment = $this->makeSegment();
        $segment->weightRatings()->create(['rater_id' => $this->makeRater()->id] + $this->scores());

        Livewire::test(Index::class)
            ->call('confirmDelete', $segment->id)
            ->call('delete')
            ->assertDispatched('notify');

        $this->assertModelMissing($segment);
        $this->assertSame(0, WeightRating::count());
    }

    public function test_detail_shows_average_and_normalized_weights(): void
    {
        $segment = $this->makeSegment();
        $segment->weightRatings()->create(['rater_id' => $this->makeRater('Penilai A')->id,
            'acidity' => 2, 'bitterness' => 4, 'sweetness' => 3, 'body' => 1, 'aroma' => 5, 'aftertaste' => 5]);
        $segment->weightRatings()->create(['rater_id' => $this->makeRater('Penilai B')->id,
            'acidity' => 4, 'bitterness' => 2, 'sweetness' => 3, 'body' => 3, 'aroma' => 5, 'aftertaste' => 3]);

        // rata-rata 3, 3, 3, 2, 5, 4 (Σ 20) → bobot 0,1500 0,1500 0,1500 0,1000 0,2500 0,2000; total 1,0000
        $this->get(route('admin.segments.show', $segment))
            ->assertOk()
            ->assertSee('Rata-rata (2 penilai)')
            ->assertSeeInOrder(['Bobot (w)', '0,1500', '0,1500', '0,1500', '0,1000', '0,2500', '0,2000', '1,0000']);
    }

    public function test_importance_values_must_be_between_one_and_five_and_unique_per_rater(): void
    {
        $segment = $this->makeSegment();
        $rater = $this->makeRater();

        $component = Livewire::test(Show::class, ['segment' => $segment])->call('createRating')->set('rater_id', $rater->id);
        foreach ($this->scores(6) as $attribute => $value) {
            $component->set($attribute, $value);
        }
        $component->call('saveRating')->assertHasErrors(['acidity' => 'Kolom asam harus bernilai antara 1 sampai 5.']);

        foreach ($this->scores(3) as $attribute => $value) {
            $component->set($attribute, $value);
        }
        $component->call('saveRating')->assertHasNoErrors();

        $component->call('createRating')->set('rater_id', $rater->id);
        foreach ($this->scores(4) as $attribute => $value) {
            $component->set($attribute, $value);
        }
        $component->call('saveRating')->assertHasErrors(['rater_id' => 'unique']);

        $this->assertSame(1, $segment->weightRatings()->count());
    }
}
