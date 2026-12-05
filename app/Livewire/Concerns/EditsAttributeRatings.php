<?php

namespace App\Livewire\Concerns;

use App\Support\AttributeVector;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

/**
 * Form nilai 6 atribut per penilai (nilai sensori kopi atau nilai kepentingan segmen).
 * Satu penilai hanya boleh punya satu baris nilai per induk.
 */
trait EditsAttributeRatings
{
    public bool $showRatingForm = false;

    public ?int $ratingId = null;

    public $rater_id = '';

    public $acidity = null;

    public $bitterness = null;

    public $sweetness = null;

    public $body = null;

    public $aroma = null;

    public $aftertaste = null;

    public ?int $deletingRatingId = null;

    abstract protected function ratings(): HasMany;

    public function createRating(): void
    {
        $this->resetRatingForm();
        $this->showRatingForm = true;
    }

    public function editRating(int $ratingId): void
    {
        $rating = $this->ratings()->findOrFail($ratingId);

        $this->resetRatingForm();
        $this->ratingId = $rating->id;
        $this->rater_id = $rating->rater_id;
        foreach (AttributeVector::from($rating) as $attribute => $value) {
            $this->{$attribute} = $value;
        }
        $this->showRatingForm = true;
    }

    public function saveRating(): void
    {
        $validated = $this->validate($this->ratingRules(), [
            'rater_id.unique' => 'Penilai ini sudah punya nilai di sini. Ubah nilainya lewat tombol Ubah.',
        ]);

        if ($this->ratingId) {
            $this->ratings()->findOrFail($this->ratingId)->update($validated);
        } else {
            $this->ratings()->create($validated);
        }

        $this->closeModal();
        $this->dispatch('notify', message: 'Nilai disimpan.');
    }

    public function confirmDeleteRating(int $ratingId): void
    {
        $this->deletingRatingId = $this->ratings()->findOrFail($ratingId)->id;
    }

    public function deleteRating(): void
    {
        $this->ratings()->findOrFail($this->deletingRatingId)->delete();

        $this->closeModal();
        $this->dispatch('notify', message: 'Nilai dihapus.');
    }

    protected function ratingRules(): array
    {
        $ratings = $this->ratings();

        $rules = [
            'rater_id' => [
                'required',
                'integer',
                Rule::exists('raters', 'id'),
                Rule::unique($ratings->getRelated()->getTable())
                    ->where($ratings->getForeignKeyName(), $ratings->getParentKey())
                    ->ignore($this->ratingId),
            ],
        ];

        foreach (AttributeVector::keys() as $attribute) {
            $rules[$attribute] = ['required', 'integer', 'between:'.config('coffee.scale.min').','.config('coffee.scale.max')];
        }

        return $rules;
    }

    protected function resetRatingForm(): void
    {
        $this->reset('ratingId', 'rater_id', ...AttributeVector::keys());
        $this->resetValidation();
    }

    protected function closeRatingModals(): void
    {
        $this->resetRatingForm();
        $this->showRatingForm = false;
        $this->deletingRatingId = null;
    }
}
