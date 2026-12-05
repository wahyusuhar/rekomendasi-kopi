<?php

namespace App\Services;

use App\Models\Segment;
use App\Support\AttributeVector;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class SegmentationService
{
    /**
     * Selisih skor di bawah batas ini dianggap seri (sisa pembulatan floating point).
     */
    private const TIE_TOLERANCE = 1e-9;

    /**
     * Penentuan segmen rule-based: skor segmen tertinggi; jika seri, segmen yang penyajian terkaitnya cocok; lalu prioritas terkecil.
     *
     * @param  array<string, int|float>  $preferences
     * @param  Collection<int, Segment>  $segments
     */
    public function determine(array $preferences, string $servingPreference, Collection $segments): SegmentationResult
    {
        if ($segments->isEmpty()) {
            throw new InvalidArgumentException('Belum ada segmen yang bisa dipilih.');
        }

        $preferences = AttributeVector::from($preferences);

        $scored = $segments->map(fn (Segment $segment) => [
            'segment' => $segment,
            'score' => $this->score($preferences, $segment),
        ]);

        $scores = $scored->map(fn (array $item) => [
            'segment_id' => $item['segment']->id,
            'name' => $item['segment']->name,
            'score' => $item['score'],
        ])->values()->all();

        $highest = $scored->max('score');
        $tied = $scored
            ->filter(fn (array $item) => abs($item['score'] - $highest) < self::TIE_TOLERANCE)
            ->pluck('segment');

        if ($tied->count() === 1) {
            $segment = $tied->first();

            return new SegmentationResult($segment, $scores, SegmentationResult::RESOLVED_BY_SCORE,
                $this->scoreReason($segment, $highest));
        }

        $matchingServing = $tied->filter(
            fn (Segment $segment) => in_array($servingPreference, $segment->related_servings ?? [], true)
        );

        if ($matchingServing->count() === 1) {
            $segment = $matchingServing->first();

            return new SegmentationResult($segment, $scores, SegmentationResult::RESOLVED_BY_SERVING,
                $this->servingReason($tied, $segment, $highest, $servingPreference));
        }

        $candidates = $matchingServing->isNotEmpty() ? $matchingServing : $tied;
        $segment = $candidates->sortBy([['priority', 'asc'], ['id', 'asc']])->first();

        return new SegmentationResult($segment, $scores, SegmentationResult::RESOLVED_BY_PRIORITY,
            $this->priorityReason($tied, $segment, $highest));
    }

    /**
     * Skor segmen = rata-rata preferensi pada atribut penentu segmen.
     *
     * @param  array<string, int|float>  $preferences
     */
    public function score(array $preferences, Segment $segment): float
    {
        $attributes = $segment->determinant_attributes ?? [];

        if ($attributes === []) {
            return 0.0;
        }

        $total = 0;
        foreach ($attributes as $attribute) {
            $total += $preferences[$attribute]
                ?? throw new InvalidArgumentException("Atribut penentu '{$attribute}' tidak dikenal.");
        }

        return $total / count($attributes);
    }

    private function scoreReason(Segment $segment, float $score): string
    {
        $labels = collect($segment->determinant_attributes)
            ->map(fn (string $attribute) => config("coffee.attributes.{$attribute}"));

        return sprintf(
            'Pilihanmu paling tinggi di %s (rata-rata %s dari 5), jadi kamu masuk segmen %s.',
            $this->joinList($labels),
            $this->formatScore($score),
            $segment->name,
        );
    }

    /**
     * @param  Collection<int, Segment>  $tied
     */
    private function servingReason(Collection $tied, Segment $segment, float $score, string $servingPreference): string
    {
        $servingLabel = config("coffee.questionnaire_a.serving_preference.{$servingPreference}", $servingPreference);

        return sprintf(
            'Skor segmen %s sama (%s). Karena penyajian favoritmu %s, kamu masuk segmen %s.',
            $this->joinList($tied->pluck('name')),
            $this->formatScore($score),
            $servingLabel,
            $segment->name,
        );
    }

    /**
     * @param  Collection<int, Segment>  $tied
     */
    private function priorityReason(Collection $tied, Segment $segment, float $score): string
    {
        return sprintf(
            'Skor segmen %s sama (%s), jadi kamu masuk segmen %s sesuai urutan prioritas segmen.',
            $this->joinList($tied->pluck('name')),
            $this->formatScore($score),
            $segment->name,
        );
    }

    /**
     * @param  Collection<int, string>  $items
     */
    private function joinList(Collection $items): string
    {
        return $items->values()->join(', ', ' dan ');
    }

    private function formatScore(float $score): string
    {
        return number_format($score, 2, ',', '.');
    }
}
