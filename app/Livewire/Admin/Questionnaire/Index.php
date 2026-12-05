<?php

namespace App\Livewire\Admin\Questionnaire;

use App\Models\QuestionnaireItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kuesioner Kepuasan')]
class Index extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $aspect = '';

    public string $statement = '';

    public bool $is_active = true;

    public ?int $deletingId = null;

    public ?string $deleteBlocker = null;

    protected function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:10', Rule::unique('questionnaire_items', 'code')->ignore($this->editingId)],
            'aspect' => ['required', 'string', 'max:100'],
            'statement' => ['required', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(QuestionnaireItem $item): void
    {
        $this->resetForm();
        $this->editingId = $item->id;
        $this->code = $item->code;
        $this->aspect = $item->aspect;
        $this->statement = $item->statement;
        $this->is_active = $item->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $validated = $this->validate();

        if ($this->editingId) {
            QuestionnaireItem::findOrFail($this->editingId)->update($validated);
        } else {
            QuestionnaireItem::create($validated + ['order' => (int) QuestionnaireItem::max('order') + 1]);
        }

        $this->closeModal();
        $this->dispatch('notify', message: 'Butir kuesioner disimpan.');
    }

    public function move(QuestionnaireItem $item, string $direction): void
    {
        $neighbor = QuestionnaireItem::query()
            ->when($direction === 'up',
                fn ($query) => $query->where('order', '<', $item->order)->orderByDesc('order'),
                fn ($query) => $query->where('order', '>', $item->order)->orderBy('order'))
            ->first();

        if (! $neighbor) {
            return;
        }

        DB::transaction(function () use ($item, $neighbor) {
            [$item->order, $neighbor->order] = [$neighbor->order, $item->order];
            $item->save();
            $neighbor->save();
        });
    }

    public function toggleActive(QuestionnaireItem $item): void
    {
        $item->update(['is_active' => ! $item->is_active]);

        if ($this->deletingId === $item->id) {
            $this->closeModal();
        }

        $this->dispatch('notify', message: $item->is_active ? "Butir {$item->code} diaktifkan." : "Butir {$item->code} dinonaktifkan.");
    }

    public function confirmDelete(QuestionnaireItem $item): void
    {
        $this->deletingId = $item->id;
        $this->deleteBlocker = $this->deleteBlocker($item);
    }

    public function delete(): void
    {
        $item = QuestionnaireItem::findOrFail($this->deletingId);

        if ($this->deleteBlocker = $this->deleteBlocker($item)) {
            return;
        }

        $item->delete();

        $this->closeModal();
        $this->dispatch('notify', message: 'Butir kuesioner dihapus.');
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->showForm = false;
        $this->deletingId = null;
        $this->deleteBlocker = null;
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'code', 'aspect', 'statement', 'is_active');
        $this->resetValidation();
    }

    private function deleteBlocker(QuestionnaireItem $item): ?string
    {
        $count = $item->satisfactionAnswers()->count();

        return $count > 0
            ? "Butir ini tidak bisa dihapus karena sudah dijawab {$count} responden. Nonaktifkan saja agar tidak muncul untuk responden berikutnya."
            : null;
    }

    public function render()
    {
        $items = QuestionnaireItem::withCount('satisfactionAnswers')->orderBy('order')->get();

        return view('livewire.admin.questionnaire.index', [
            'items' => $items,
            'aspects' => $items->pluck('aspect')->unique()->values(),
            'deleting' => $this->deletingId ? $items->firstWhere('id', $this->deletingId) : null,
        ]);
    }
}
