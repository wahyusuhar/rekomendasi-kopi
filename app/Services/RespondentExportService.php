<?php

namespace App\Services;

use App\Models\QuestionnaireItem;
use App\Models\Recommendation;
use App\Models\Respondent;
use App\Models\Segment;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis hasil responden ke satu file .xlsx: sheet Responden, Rekomendasi, Kepuasan, dan Butir Kuesioner.
 * Angka kepuasan diambil dari SatisfactionRecapService agar sama dengan halaman Rekap Kepuasan.
 */
class RespondentExportService
{
    private Style $header;

    public function __construct(private SatisfactionRecapService $recaps)
    {
        $this->header = (new Style)->withFontBold(true);
    }

    public function write(string $path): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        $respondents = Respondent::with('segment')->orderBy('id')->get();

        $this->respondentsSheet($writer, $respondents);
        $this->recommendationsSheet($writer);
        $this->satisfactionSheet($writer, $respondents);
        $this->itemsSheet($writer);

        $writer->close();
    }

    /**
     * @param  Collection<int, Respondent>  $respondents
     */
    private function respondentsSheet(Writer $writer, Collection $respondents): void
    {
        $writer->getCurrentSheet()->setName('Responden');

        $attributes = config('coffee.attributes');
        $servings = config('coffee.questionnaire_a.serving_preference');
        $segments = Segment::orderBy('priority')->get(['id', 'name']);

        $this->addHeader($writer, [
            'No', 'Kode', 'Inisial', 'Tanggal isi',
            'Usia', 'Jenis kelamin', 'Pekerjaan', 'Frekuensi minum kopi', 'Penyajian favorit', 'Jenis biji favorit',
            ...array_values($attributes),
            'Segmen',
            ...$segments->map(fn (Segment $segment) => "Skor {$segment->name}")->all(),
            'Alasan segmen',
        ]);

        $dateColumn = 3;
        $firstScoreColumn = 11 + count($attributes);
        $styles = [$dateColumn => (new Style)->withFormat('dd/mm/yyyy hh:mm')];
        foreach ($segments->keys() as $offset) {
            $styles[$firstScoreColumn + $offset] = (new Style)->withFormat('0.0000');
        }

        foreach ($respondents->values() as $index => $respondent) {
            $scores = collect($respondent->segment_scores)->mapWithKeys(fn (array $score) => [(int) $score['segment_id'] => (float) $score['score']]);

            $writer->addRow(Row::fromValuesWithStyles([
                $index + 1,
                $respondent->code,
                $respondent->initials,
                $respondent->created_at->toDateTimeImmutable(),
                $respondent->age_range,
                $respondent->gender,
                $respondent->occupation,
                $respondent->frequency,
                $servings[$respondent->serving_preference] ?? $respondent->serving_preference,
                $respondent->bean_preference,
                ...array_map(fn (string $attribute) => $respondent->{$attribute}, array_keys($attributes)),
                $respondent->segment->name,
                ...$segments->map(fn (Segment $segment) => $scores[$segment->id] ?? null)->all(),
                $respondent->segment_reason,
            ], $styles, detectFormulas: false));
        }
    }

    private function recommendationsSheet(Writer $writer): void
    {
        $writer->addNewSheetAndMakeItCurrent()->setName('Rekomendasi');

        $this->addHeader($writer, ['Kode responden', 'Segmen', 'Peringkat', 'Nama kopi', 'Similarity', 'Ditampilkan (Top-N)']);

        $similarity = [4 => (new Style)->withFormat('0.0000')];

        Recommendation::query()
            ->join('respondents', 'respondents.id', '=', 'recommendations.respondent_id')
            ->orderBy('respondents.id')
            ->orderBy('recommendations.rank')
            ->select('recommendations.*')
            ->with(['respondent.segment', 'coffee'])
            ->each(fn (Recommendation $recommendation) => $writer->addRow(Row::fromValuesWithStyles([
                $recommendation->respondent->code,
                $recommendation->respondent->segment->name,
                $recommendation->rank,
                $recommendation->coffee->name,
                $recommendation->similarity,
                $recommendation->is_top ? 'Ya' : 'Tidak',
            ], $similarity, detectFormulas: false)));
    }

    /**
     * Hanya responden yang sudah mengisi dan hanya butir aktif, sama seperti Rekap Kepuasan.
     *
     * @param  Collection<int, Respondent>  $respondents
     */
    private function satisfactionSheet(Writer $writer, Collection $respondents): void
    {
        $writer->addNewSheetAndMakeItCurrent()->setName('Kepuasan');

        $items = QuestionnaireItem::where('is_active', true)->orderBy('order')->get(['id', 'code']);

        $this->addHeader($writer, ['Kode responden', ...$items->pluck('code')->all(), 'Total skor', 'Rata-rata']);

        $answers = $respondents->isEmpty() ? collect() : Respondent::query()
            ->whereKey($respondents->modelKeys())
            ->with(['satisfactionAnswers' => fn ($query) => $query->whereIn('questionnaire_item_id', $items->modelKeys())])
            ->get()
            ->mapWithKeys(fn (Respondent $respondent) => [$respondent->id => $respondent->satisfactionAnswers->pluck('score', 'questionnaire_item_id')]);

        $mean = [count($items) + 2 => (new Style)->withFormat('0.00')];

        foreach ($respondents as $respondent) {
            $scores = $answers[$respondent->id] ?? collect();
            if ($scores->isEmpty()) {
                continue;
            }

            $summary = $this->recaps->summarize($scores->sum(), $scores->count());

            $writer->addRow(Row::fromValuesWithStyles([
                $respondent->code,
                ...$items->map(fn (QuestionnaireItem $item) => isset($scores[$item->id]) ? (int) $scores[$item->id] : null)->all(),
                $summary['total'],
                $summary['mean'],
            ], $mean, detectFormulas: false));
        }

        $overall = $this->recaps->recap()['overall'];
        if ($overall['respondent_count'] === 0) {
            return;
        }

        $decimal = [1 => (new Style)->withFormat('0.00')];
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['Ringkasan keseluruhan'], $this->header));
        $writer->addRows([
            Row::fromValues(['Jumlah responden', $overall['respondent_count']]),
            Row::fromValues(['Jumlah butir aktif', $overall['item_count']]),
            Row::fromValues(['Total skor keseluruhan', $overall['total']]),
            Row::fromValues(['Skor maksimal', $overall['max']]),
            Row::fromValuesWithStyles(['Rata-rata', $overall['mean']], $decimal),
            Row::fromValuesWithStyles(['Indeks kepuasan (%)', $overall['index']], $decimal),
            Row::fromValues(['Kategori', $overall['category']], detectFormulas: false),
        ]);
    }

    private function itemsSheet(Writer $writer): void
    {
        $writer->addNewSheetAndMakeItCurrent()->setName('Butir Kuesioner');

        $this->addHeader($writer, ['Kode', 'Aspek', 'Pernyataan', 'Status']);

        foreach (QuestionnaireItem::orderBy('order')->get() as $item) {
            $writer->addRow(Row::fromValues([
                $item->code,
                $item->aspect,
                $item->statement,
                $item->is_active ? 'Aktif' : 'Nonaktif',
            ], detectFormulas: false));
        }
    }

    /**
     * @param  list<string>  $titles
     */
    private function addHeader(Writer $writer, array $titles): void
    {
        $writer->addRow(Row::fromValuesWithStyle($titles, $this->header, detectFormulas: false));
    }
}
