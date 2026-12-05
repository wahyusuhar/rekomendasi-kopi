<?php

namespace App\Livewire\Admin\Segments;

use App\Livewire\Concerns\EditsAttributeRatings;
use App\Models\Rater;
use App\Models\Respondent;
use App\Models\Segment;
use App\Services\SegmentWeightService;
use App\Support\AttributeVector;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Component;

class Show extends Component
{
    use EditsAttributeRatings;

    public Segment $segment;

    protected function ratings(): HasMany
    {
        return $this->segment->weightRatings();
    }

    public function closeModal(): void
    {
        $this->closeRatingModals();
    }

    public function render()
    {
        $ratings = $this->segment->weightRatings()->with('rater')->get()->sortBy('rater.name')->values();

        return view('livewire.admin.segments.show', [
            'ratings' => $ratings,
            'average' => AttributeVector::average($ratings),
            'weights' => app(SegmentWeightService::class)->weights($ratings),
            'raterOptions' => Rater::orderBy('name')->get()
                ->reject(fn (Rater $rater) => $rater->id !== (int) $this->rater_id && $ratings->contains('rater_id', $rater->id))
                ->pluck('name', 'id'),
            'deletingRating' => $this->deletingRatingId ? $ratings->firstWhere('id', $this->deletingRatingId) : null,
            'respondentCount' => Respondent::count(),
        ])->title('Segmen '.$this->segment->name);
    }
}
