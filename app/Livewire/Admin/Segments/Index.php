<?php

namespace App\Livewire\Admin\Segments;

use App\Models\Respondent;
use App\Models\Segment;
use App\Support\AttributeVector;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Segmen & Bobot')]
class Index extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public array $determinant_attributes = [];

    public array $related_servings = [];

    public $priority = '';

    public ?int $deletingId = null;

    public ?string $deleteBlocker = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('segments', 'name')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:500'],
            'determinant_attributes' => ['required', 'array', 'min:1'],
            'determinant_attributes.*' => ['distinct', Rule::in(AttributeVector::keys())],
            'related_servings' => ['array'],
            'related_servings.*' => ['distinct', Rule::in(array_keys(config('coffee.questionnaire_a.serving_preference')))],
            'priority' => ['required', 'integer', 'between:1,255', Rule::unique('segments', 'priority')->ignore($this->editingId)],
        ];
    }

    protected function messages(): array
    {
        return [
            'determinant_attributes.required' => 'Pilih minimal satu atribut penentu.',
            'determinant_attributes.min' => 'Pilih minimal satu atribut penentu.',
            'priority.unique' => 'Prioritas ini sudah dipakai segmen lain.',
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->priority = (int) Segment::max('priority') + 1;
        $this->showForm = true;
    }

    public function edit(Segment $segment): void
    {
        $this->resetForm();
        $this->editingId = $segment->id;
        $this->name = $segment->name;
        $this->description = (string) $segment->description;
        $this->determinant_attributes = $segment->determinant_attributes;
        $this->related_servings = $segment->related_servings;
        $this->priority = $segment->priority;
        $this->showForm = true;
    }

    public function save(): void
    {
        $validated = $this->validate();
        $validated['description'] = $validated['description'] ?: null;
        // Simpan mengikuti urutan atribut/opsi di config, bukan urutan klik.
        $validated['determinant_attributes'] = array_values(array_intersect(AttributeVector::keys(), $validated['determinant_attributes']));
        $validated['related_servings'] = array_values(array_intersect(array_keys(config('coffee.questionnaire_a.serving_preference')), $validated['related_servings']));

        Segment::updateOrCreate(['id' => $this->editingId], $validated);

        $this->closeModal();
        $this->dispatch('notify', message: 'Data segmen disimpan.');
    }

    public function confirmDelete(Segment $segment): void
    {
        $this->deletingId = $segment->id;
        $this->deleteBlocker = $this->deleteBlocker($segment);
    }

    public function delete(): void
    {
        $segment = Segment::findOrFail($this->deletingId);

        if ($this->deleteBlocker = $this->deleteBlocker($segment)) {
            return;
        }

        $segment->delete();

        $this->closeModal();
        $this->dispatch('notify', message: 'Segmen dihapus.');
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
        $this->reset('editingId', 'name', 'description', 'determinant_attributes', 'related_servings', 'priority');
        $this->resetValidation();
    }

    private function deleteBlocker(Segment $segment): ?string
    {
        $count = $segment->respondents()->count();

        return $count > 0
            ? "Segmen ini tidak bisa dihapus karena sudah menjadi segmen {$count} responden."
            : null;
    }

    public function render()
    {
        return view('livewire.admin.segments.index', [
            'segments' => Segment::withCount('weightRatings')->orderBy('priority')->get(),
            'respondentCount' => Respondent::count(),
            'deleting' => $this->deletingId ? Segment::withCount('weightRatings')->find($this->deletingId) : null,
        ]);
    }
}
