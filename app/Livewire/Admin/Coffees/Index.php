<?php

namespace App\Livewire\Admin\Coffees;

use App\Models\Coffee;
use App\Models\Respondent;
use App\Services\CoffeeProfileService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Kopi')]
class Index extends Component
{
    use WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $bean_origin = '';

    public string $brew_method = '';

    public string $notes = '';

    public string $description = '';

    public $price = '';

    public ?TemporaryUploadedFile $photo = null;

    public bool $removePhoto = false;

    public ?int $deletingId = null;

    public ?string $deleteBlocker = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('coffees', 'name')->ignore($this->editingId)],
            'bean_origin' => ['required', 'string', 'max:150'],
            'brew_method' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['nullable', 'integer', 'between:0,10000000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(Coffee $coffee): void
    {
        $this->resetForm();
        $this->editingId = $coffee->id;
        $this->name = $coffee->name;
        $this->bean_origin = $coffee->bean_origin;
        $this->brew_method = $coffee->brew_method;
        $this->notes = (string) $coffee->notes;
        $this->description = (string) $coffee->description;
        $this->price = $coffee->price ?? '';
        $this->showForm = true;
    }

    public function updatedPhoto(): void
    {
        $this->validateOnly('photo');
    }

    public function save(): void
    {
        $validated = $this->validate();
        $data = array_map(fn ($value) => $value === '' ? null : $value, collect($validated)->except('photo')->all());

        $coffee = $this->editingId ? Coffee::findOrFail($this->editingId) : new Coffee;
        $oldPhoto = $coffee->photo_path;

        if ($this->photo) {
            $data['photo_path'] = $this->photo->store('coffees', 'public');
        } elseif ($this->removePhoto) {
            $data['photo_path'] = null;
        }

        $coffee->fill($data)->save();

        if ($oldPhoto && $oldPhoto !== $coffee->photo_path) {
            Storage::disk('public')->delete($oldPhoto);
        }

        $this->closeModal();
        $this->dispatch('notify', message: 'Data kopi disimpan.');
    }

    public function confirmDelete(Coffee $coffee): void
    {
        $this->deletingId = $coffee->id;
        $this->deleteBlocker = $this->deleteBlocker($coffee);
    }

    public function delete(): void
    {
        $coffee = Coffee::findOrFail($this->deletingId);

        if ($this->deleteBlocker = $this->deleteBlocker($coffee)) {
            return;
        }

        $coffee->delete();

        if ($coffee->photo_path) {
            Storage::disk('public')->delete($coffee->photo_path);
        }

        $this->closeModal();
        $this->dispatch('notify', message: 'Kopi dihapus.');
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
        $this->reset('editingId', 'name', 'bean_origin', 'brew_method', 'notes', 'description', 'price', 'photo', 'removePhoto');
        $this->resetValidation();
    }

    private function deleteBlocker(Coffee $coffee): ?string
    {
        $count = $coffee->recommendations()->distinct()->count('respondent_id');

        return $count > 0
            ? "Kopi ini tidak bisa dihapus karena sudah masuk hasil rekomendasi {$count} responden."
            : null;
    }

    public function render()
    {
        $profiles = app(CoffeeProfileService::class);
        $coffees = Coffee::with('sensoryRatings')->orderBy('name')->get()
            ->map(fn (Coffee $coffee) => [
                'coffee' => $coffee,
                'profile' => $profiles->profile($coffee->sensoryRatings),
            ]);

        return view('livewire.admin.coffees.index', [
            'coffees' => $coffees,
            'respondentCount' => Respondent::count(),
            'editing' => $this->editingId ? Coffee::find($this->editingId) : null,
            'deleting' => $this->deletingId ? Coffee::withCount('sensoryRatings')->find($this->deletingId) : null,
        ]);
    }
}
