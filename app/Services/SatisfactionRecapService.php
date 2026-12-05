<?php

namespace App\Services;

use App\Models\QuestionnaireItem;
use App\Models\Recommendation;
use App\Models\Segment;
use Illuminate\Support\Facades\DB;

class SatisfactionRecapService
{
    /**
     * Rekap dari database: hanya responden yang sudah mengisi kuesioner kepuasan dan hanya butir aktif.
     */
    public function recap(): array
    {
        $items = QuestionnaireItem::where('is_active', true)->orderBy('order')->get();

        $answers = DB::table('satisfaction_answers')
            ->join('respondents', 'respondents.id', '=', 'satisfaction_answers.respondent_id')
            ->whereIn('satisfaction_answers.questionnaire_item_id', $items->modelKeys())
            ->get(['satisfaction_answers.respondent_id', 'satisfaction_answers.questionnaire_item_id', 'satisfaction_answers.score', 'respondents.segment_id']);

        $topRecommendations = Recommendation::where('is_top', true)->get(['respondent_id', 'is_match']);

        return $this->calculate(
            $items->map->only('id', 'code', 'aspect', 'statement')->all(),
            $answers->map(fn ($row) => (array) $row)->all(),
            Segment::orderBy('priority')->get(['id', 'name'])->map->only('id', 'name')->all(),
        ) + ['precision' => $this->precisionAtK($topRecommendations->map->only('respondent_id', 'is_match')->all())];
    }

    /**
     * @param  list<array{id: int, code: string, aspect: string, statement: string}>  $items  butir aktif sesuai urutan
     * @param  list<array{respondent_id: int, questionnaire_item_id: int, score: int, segment_id: int}>  $answers
     * @param  list<array{id: int, name: string}>  $segments
     */
    public function calculate(array $items, array $answers, array $segments): array
    {
        $answers = collect($answers);
        $scale = array_keys(config('coffee.satisfaction_scale'));

        $itemRecaps = collect($items)->map(function (array $item) use ($answers, $scale) {
            $scores = $answers->where('questionnaire_item_id', $item['id'])->pluck('score');

            return $item + [
                'frequencies' => array_combine($scale, array_map(fn ($value) => $scores->filter(fn ($score) => (int) $score === $value)->count(), $scale)),
            ] + $this->summarize($scores->sum(), $scores->count());
        });

        $aspectRecaps = $itemRecaps->groupBy('aspect')->map(fn ($group, $aspect) => [
            'aspect' => $aspect,
            'item_count' => $group->count(),
        ] + $this->summarize($group->sum('total'), $group->sum('answer_count')))->values();

        $segmentRecaps = collect($segments)->map(function (array $segment) use ($answers) {
            $segmentAnswers = $answers->where('segment_id', $segment['id']);

            return $segment + [
                'respondent_count' => $segmentAnswers->pluck('respondent_id')->unique()->count(),
            ] + $this->summarize($segmentAnswers->sum('score'), $segmentAnswers->count());
        });

        return [
            'items' => $itemRecaps->values()->all(),
            'aspects' => $aspectRecaps->all(),
            'segments' => $segmentRecaps->values()->all(),
            'overall' => [
                'respondent_count' => $answers->pluck('respondent_id')->unique()->count(),
                'item_count' => count($items),
            ] + $this->summarize($answers->sum('score'), $answers->count()),
        ];
    }

    /**
     * Rumus rekap kepuasan skala Likert 1–5, dengan jumlah jawaban = jumlah responden × jumlah butir:
     * skor maksimal = 5 × jumlah jawaban, rata-rata = total / jumlah jawaban, indeks = total / skor maksimal × 100.
     *
     * @return array{total: int, answer_count: int, max: int, mean: ?float, index: ?float, category: ?string}
     */
    public function summarize(int|float $total, int $answerCount): array
    {
        $max = max(array_keys(config('coffee.satisfaction_scale'))) * $answerCount;
        $index = $max > 0 ? $total / $max * 100 : null;

        return [
            'total' => (int) $total,
            'answer_count' => $answerCount,
            'max' => $max,
            'mean' => $answerCount > 0 ? $total / $answerCount : null,
            'index' => $index,
            'category' => $index === null ? null : $this->category($index),
        ];
    }

    public function category(float $index): string
    {
        $categories = collect(config('coffee.satisfaction_categories'))->sortBy('min');

        return ($categories->last(fn (array $category) => $index >= $category['min']) ?? $categories->first())['label'];
    }

    /**
     * Precision@K = jumlah kopi Top-N yang ditandai cocok / K, dirata-rata atas responden
     * yang sudah memberi tanda; K = jumlah kopi Top-N responden itu.
     *
     * @param  list<array{respondent_id: int, is_match: ?bool}>  $topRecommendations
     * @return array{average: ?float, respondent_count: int}
     */
    public function precisionAtK(array $topRecommendations): array
    {
        $perRespondent = collect($topRecommendations)
            ->groupBy('respondent_id')
            ->filter(fn ($group) => $group->whereNotNull('is_match')->isNotEmpty())
            ->map(fn ($group) => $group->filter(fn ($row) => (bool) $row['is_match'])->count() / $group->count());

        return [
            'average' => $perRespondent->isEmpty() ? null : $perRespondent->avg(),
            'respondent_count' => $perRespondent->count(),
        ];
    }
}
