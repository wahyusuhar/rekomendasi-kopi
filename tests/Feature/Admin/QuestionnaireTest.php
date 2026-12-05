<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Questionnaire\Index;
use App\Models\QuestionnaireItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class QuestionnaireTest extends TestCase
{
    use CreatesCoffeeData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function item(string $code, int $order): QuestionnaireItem
    {
        return QuestionnaireItem::create(['code' => $code, 'aspect' => 'Manfaat', 'statement' => "Pernyataan {$code}", 'order' => $order]);
    }

    public function test_new_item_is_appended_and_code_must_be_unique(): void
    {
        $this->item('K1', 1);

        Livewire::test(Index::class)
            ->call('create')
            ->set('code', 'K1')
            ->set('aspect', '')
            ->set('statement', '')
            ->call('save')
            ->assertHasErrors([
                'code' => 'kode sudah dipakai.',
                'aspect' => 'Kolom aspek wajib diisi.',
                'statement' => 'Kolom pernyataan wajib diisi.',
            ])
            ->set('code', 'K2')
            ->set('aspect', 'Tampilan')
            ->set('statement', 'Tampilan mudah dibaca.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, QuestionnaireItem::where('code', 'K2')->value('order'));
    }

    public function test_items_can_be_moved_up_and_down(): void
    {
        $first = $this->item('K1', 1);
        $second = $this->item('K2', 2);
        $third = $this->item('K3', 3);

        Livewire::test(Index::class)->call('move', $third->id, 'up');
        $this->assertSame(['K1', 'K3', 'K2'], QuestionnaireItem::orderBy('order')->pluck('code')->all());

        Livewire::test(Index::class)->call('move', $first->id, 'down');
        $this->assertSame(['K3', 'K1', 'K2'], QuestionnaireItem::orderBy('order')->pluck('code')->all());

        Livewire::test(Index::class)->call('move', $second->id, 'down');
        $this->assertSame(['K3', 'K1', 'K2'], QuestionnaireItem::orderBy('order')->pluck('code')->all());
    }

    public function test_item_can_be_deactivated_and_reactivated(): void
    {
        $item = $this->item('K1', 1);

        Livewire::test(Index::class)->call('toggleActive', $item->id)->assertDispatched('notify');
        $this->assertFalse($item->fresh()->is_active);

        Livewire::test(Index::class)->call('toggleActive', $item->id);
        $this->assertTrue($item->fresh()->is_active);
    }

    public function test_answered_item_cannot_be_deleted_but_can_be_deactivated(): void
    {
        $item = $this->item('K1', 1);
        $this->makeRespondent($this->makeSegment())->satisfactionAnswers()->create(['questionnaire_item_id' => $item->id, 'score' => 4]);

        Livewire::test(Index::class)
            ->call('confirmDelete', $item->id)
            ->assertSee('Butir ini tidak bisa dihapus karena sudah dijawab 1 responden. Nonaktifkan saja')
            ->assertSee('Nonaktifkan')
            ->call('delete')
            ->assertNotDispatched('notify')
            ->call('toggleActive', $item->id)
            ->assertSet('deletingId', null);

        $this->assertModelExists($item);
        $this->assertFalse($item->fresh()->is_active);
    }

    public function test_unanswered_item_can_be_deleted(): void
    {
        $item = $this->item('K1', 1);

        Livewire::test(Index::class)
            ->call('confirmDelete', $item->id)
            ->call('delete')
            ->assertDispatched('notify');

        $this->assertModelMissing($item);
    }
}
