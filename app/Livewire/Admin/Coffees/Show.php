<?php

namespace App\Livewire\Admin\Coffees;

use App\Livewire\Concerns\EditsAttributeRatings;
use App\Models\Coffee;
use App\Models\Rater;
use App\Models\Respondent;
use App\Services\CoffeeProfileService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Component;

class Show extends Component
{
    use EditsAttributeRatings;

    public Coffee $coffee;

    protected function ratings(): HasMany
    {
        return $this->coffee->sensoryRatings();
    }

    public function closeModal(): void
    {
        $this->closeRatingModals();
    }

    public function render()
    {
        $ratings = $this->coffee->sensoryRatings()->with('rater')->get()->sortBy('rater.name')->values();

        return view('livewire.admin.coffees.show', [
            'ratings' => $ratings,
            'profile' => app(CoffeeProfileService::class)->profile($ratings),
            'raterOptions' => Rater::orderBy('name')->get()
                ->reject(fn (Rater $rater) => $rater->id !== (int) $this->rater_id && $ratings->contains('rater_id', $rater->id))
                ->pluck('name', 'id'),
            'deletingRating' => $this->deletingRatingId ? $ratings->firstWhere('id', $this->deletingRatingId) : null,
            'respondentCount' => Respondent::count(),
        ])->title($this->coffee->name);
    }
}
