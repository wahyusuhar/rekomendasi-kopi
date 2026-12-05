<?php

namespace App\Services;

use App\Exceptions\RecommendationUnavailableException;
use App\Models\Coffee;
use App\Models\Respondent;
use App\Models\Segment;
use App\Models\Setting;
use App\Support\AttributeVector;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecommendationService
{
    /**
     * Selisih similarity di bawah batas ini dianggap seri, lalu diurutkan menurut nama kopi.
     */
    private const TIE_TOLERANCE = 1e-12;

    private const PROFILE_FIELDS = [
        'initials', 'age_range', 'gender', 'occupation', 'frequency', 'serving_preference', 'bean_preference',
    ];

    public function __construct(
        private CoffeeProfileService $coffeeProfiles,
        private SegmentWeightService $segmentWeights,
        private SegmentationService $segmentation,
        private WeightedCosineService $weightedCosine,
    ) {}

    /**
     * Simpan responden, tentukan segmennya, lalu simpan similarity ke semua kopi berprofil
     * dengan rank berurutan dan penanda Top-N.
     *
     * @param  array<string, mixed>  $data  jawaban A1–A7 dan 6 nilai preferensi
     */
    public function createForRespondent(array $data): Respondent
    {
        return DB::transaction(function () use ($data) {
            $preferences = AttributeVector::from($data);
            $segments = Segment::with('weightRatings')->get();

            if ($segments->isEmpty()) {
                throw new RecommendationUnavailableException('Belum ada segmen.');
            }

            $segmentation = $this->segmentation->determine($preferences, $data['serving_preference'], $segments);

            $weights = $this->segmentWeights->forSegment($segmentation->segment)
                ?? throw new RecommendationUnavailableException("Segmen {$segmentation->segment->name} belum punya nilai kepentingan.");

            $ranked = $this->rank($preferences, $weights);

            if ($ranked->isEmpty()) {
                throw new RecommendationUnavailableException('Belum ada kopi yang punya nilai sensori.');
            }

            $respondent = Respondent::create(Arr::only($data, self::PROFILE_FIELDS) + $preferences + [
                'code' => $this->nextCode(),
                'segment_id' => $segmentation->segment->id,
                'segment_scores' => $segmentation->scores,
                'segment_reason' => $segmentation->reason,
            ]);

            $topN = (int) Setting::valueOf('top_n', 3);

            foreach ($ranked as $index => $item) {
                $respondent->recommendations()->create([
                    'coffee_id' => $item['coffee']->id,
                    'rank' => $index + 1,
                    'similarity' => $item['detail']['similarity'],
                    'is_top' => $index < $topN,
                    'calculation_detail' => $item['detail'],
                ]);
            }

            return $respondent->load('segment', 'recommendations.coffee');
        });
    }

    /**
     * Similarity ke semua kopi berprofil, urut menurun; jika seri, urut nama kopi A–Z.
     *
     * @param  array<string, int|float>  $preferences
     * @param  array<string, float>  $weights
     * @return Collection<int, array{coffee: Coffee, detail: array<string, mixed>}>
     */
    public function rank(array $preferences, array $weights): Collection
    {
        return $this->coffeeProfiles->profiledCoffees()
            ->map(fn (array $item) => [
                'coffee' => $item['coffee'],
                'detail' => $this->weightedCosine->calculate($preferences, $item['profile'], $weights),
            ])
            ->sort(function (array $left, array $right) {
                $difference = $right['detail']['similarity'] - $left['detail']['similarity'];

                if (abs($difference) >= self::TIE_TOLERANCE) {
                    return $difference <=> 0;
                }

                return strnatcasecmp($left['coffee']->name, $right['coffee']->name);
            })
            ->values();
    }

    private function nextCode(): string
    {
        $lastCode = Respondent::lockForUpdate()->orderByDesc('id')->value('code');
        $lastNumber = $lastCode === null ? 0 : (int) substr($lastCode, 2);

        return sprintf('R-%03d', $lastNumber + 1);
    }
}
