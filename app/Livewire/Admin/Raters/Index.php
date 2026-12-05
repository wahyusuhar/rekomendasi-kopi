<?php

namespace App\Livewire\Admin\Raters;

use App\Models\Rater;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Penilai')]
class Index extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $shop = '';

    public string $position = '';

    public $experience_years = '';

    public string $certification = '';

    public string $assessed_at = '';

    public ?int $deletingId = null;

    public ?string $deleteBlocker = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'shop' => ['nullable', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:100'],
            'experience_years' => ['nullable', 'integer', 'between:0,80'],
            'certification' => ['nullable', 'string', 'max:150'],
            'assessed_at' => ['nullable', 'date'],
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(Rater $rater): void
    {
        $this->resetForm();
        $this->editingId = $rater->id;
        $this->name = $rater->name;
        $this->shop = (string) $rater->shop;
        $this->position = (string) $rater->position;
        $this->experience_years = $rater->experience_years ?? '';
        $this->certification = (string) $rater->certification;
        $this->assessed_at = $rater->assessed_at?->format('Y-m-d') ?? '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = array_map(fn ($value) => $value === '' ? null : $value, $this->validate());

        Rater::updateOrCreate(['id' => $this->editingId], $data);

        $this->closeModal();
        $this->dispatch('notify', message: 'Data penilai disimpan.');
    }

    public function confirmDelete(Rater $rater): void
    {
        $this->deletingId = $rater->id;
        $this->deleteBlocker = $this->deleteBlocker($rater);
    }

    public function delete(): void
    {
        $rater = Rater::findOrFail($this->deletingId);

        if ($this->deleteBlocker = $this->deleteBlocker($rater)) {
            return;
        }

        $rater->delete();

        $this->closeModal();
        $this->dispatch('notify', message: 'Penilai dihapus.');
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
        $this->reset('editingId', 'name', 'shop', 'position', 'experience_years', 'certification', 'assessed_at');
        $this->resetValidation();
    }

    private function deleteBlocker(Rater $rater): ?string
    {
        $parts = array_filter([
            ($count = $rater->sensoryRatings()->count()) ? "nilai sensori pada {$count} kopi" : null,
            ($count = $rater->weightRatings()->count()) ? "nilai kepentingan pada {$count} segmen" : null,
        ]);

        if ($parts === []) {
            return null;
        }

        return 'Penilai ini tidak bisa dihapus karena sudah memberi '.implode(' dan ', $parts)
            .'. Hapus dulu nilainya dari halaman detail Kopi dan Segmen.';
    }

    public function render()
    {
        return view('livewire.admin.raters.index', [
            'raters' => Rater::withCount(['sensoryRatings', 'weightRatings'])->orderBy('name')->get(),
            'deleting' => $this->deletingId ? Rater::find($this->deletingId) : null,
        ]);
    }
}
