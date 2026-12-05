<?php

namespace Tests\Unit\Services;

use App\Services\SatisfactionRecapService;
use Tests\TestCase;

class SatisfactionRecapServiceTest extends TestCase
{
    /*
     * Data uji (bukan data penelitian): 3 butir, 3 responden, 3 segmen.
     *
     *            K1 (A)  K2 (A)  K3 (B)   segmen
     *   resp 1     5       4       3        S1
     *   resp 2     4       4       2        S1
     *   resp 3     3       5       1        S2
     */
    private function recap(): array
    {
        $items = [
            ['id' => 1, 'code' => 'K1', 'aspect' => 'Aspek A', 'statement' => 'Butir satu'],
            ['id' => 2, 'code' => 'K2', 'aspect' => 'Aspek A', 'statement' => 'Butir dua'],
            ['id' => 3, 'code' => 'K3', 'aspect' => 'Aspek B', 'statement' => 'Butir tiga'],
        ];

        $answers = [];
        foreach ([1 => [5, 4, 3, 1], 2 => [4, 4, 2, 1], 3 => [3, 5, 1, 2]] as $respondentId => [$k1, $k2, $k3, $segmentId]) {
            foreach ([1 => $k1, 2 => $k2, 3 => $k3] as $itemId => $score) {
                $answers[] = ['respondent_id' => $respondentId, 'questionnaire_item_id' => $itemId, 'score' => $score, 'segment_id' => $segmentId];
            }
        }

        $segments = [['id' => 1, 'name' => 'S1'], ['id' => 2, 'name' => 'S2'], ['id' => 3, 'name' => 'S3']];

        return (new SatisfactionRecapService)->calculate($items, $answers, $segments);
    }

    public function test_per_item_recap(): void
    {
        [$k1, $k2, $k3] = $this->recap()['items'];

        // K1: 5+4+3 = 12; maks 5Ã—3 = 15; rata-rata 12/3 = 4; indeks 12/15Ã—100 = 80 â†’ Sangat Puas (batas bawah)
        $this->assertSame([1 => 0, 2 => 0, 3 => 1, 4 => 1, 5 => 1], $k1['frequencies']);
        $this->assertSame(12, $k1['total']);
        $this->assertSame(15, $k1['max']);
        $this->assertEqualsWithDelta(4.0, $k1['mean'], 1e-12);
        $this->assertEqualsWithDelta(80.0, $k1['index'], 1e-12);
        $this->assertSame('Sangat Puas', $k1['category']);
        $this->assertSame('Butir satu', $k1['statement']);

        // K2: 4+4+5 = 13; rata-rata 13/3 = 4,3333...; indeks 13/15Ã—100 = 86,6666...
        $this->assertSame([1 => 0, 2 => 0, 3 => 0, 4 => 2, 5 => 1], $k2['frequencies']);
        $this->assertEqualsWithDelta(13 / 3, $k2['mean'], 1e-12);
        $this->assertEqualsWithDelta(1300 / 15, $k2['index'], 1e-12);

        // K3: 3+2+1 = 6; rata-rata 2; indeks 6/15Ã—100 = 40 â†’ Cukup Puas (batas bawah)
        $this->assertSame([1 => 1, 2 => 1, 3 => 1, 4 => 0, 5 => 0], $k3['frequencies']);
        $this->assertEqualsWithDelta(40.0, $k3['index'], 1e-12);
        $this->assertSame('Cukup Puas', $k3['category']);
    }

    public function test_per_aspect_recap(): void
    {
        [$a, $b] = $this->recap()['aspects'];

        // Aspek A (K1+K2): 12+13 = 25; maks 5Ã—3Ã—2 = 30; indeks 25/30Ã—100 = 83,3333...
        $this->assertSame('Aspek A', $a['aspect']);
        $this->assertSame(2, $a['item_count']);
        $this->assertSame(25, $a['total']);
        $this->assertSame(30, $a['max']);
        $this->assertEqualsWithDelta(2500 / 30, $a['index'], 1e-12);
        $this->assertSame('Sangat Puas', $a['category']);

        // Aspek B (K3): 6 / 15 Ã— 100 = 40
        $this->assertSame('Aspek B', $b['aspect']);
        $this->assertSame(15, $b['max']);
        $this->assertEqualsWithDelta(40.0, $b['index'], 1e-12);
    }

    public function test_overall_recap(): void
    {
        $overall = $this->recap()['overall'];

        // total 12+13+6 = 31; maks 5Ã—3Ã—3 = 45; rata-rata 31/9 = 3,4444...; indeks 31/45Ã—100 = 68,8888... â†’ Puas
        $this->assertSame(3, $overall['respondent_count']);
        $this->assertSame(3, $overall['item_count']);
        $this->assertSame(31, $overall['total']);
        $this->assertSame(45, $overall['max']);
        $this->assertEqualsWithDelta(31 / 9, $overall['mean'], 1e-12);
        $this->assertEqualsWithDelta(3100 / 45, $overall['index'], 1e-12);
        $this->assertSame('Puas', $overall['category']);
    }

    public function test_per_segment_recap(): void
    {
        [$s1, $s2, $s3] = $this->recap()['segments'];

        // S1 (resp 1â€“2): 5+4+3+4+4+2 = 22; maks 5Ã—2Ã—3 = 30; indeks 73,3333... â†’ Puas
        $this->assertSame(2, $s1['respondent_count']);
        $this->assertSame(22, $s1['total']);
        $this->assertEqualsWithDelta(2200 / 30, $s1['index'], 1e-12);
        $this->assertSame('Puas', $s1['category']);

        // S2 (resp 3): 3+5+1 = 9; maks 15; indeks 60 â†’ Puas (batas bawah)
        $this->assertSame(1, $s2['respondent_count']);
        $this->assertEqualsWithDelta(60.0, $s2['index'], 1e-12);
        $this->assertSame('Puas', $s2['category']);

        // S3 tanpa responden: indeks tidak dihitung.
        $this->assertSame(0, $s3['respondent_count']);
        $this->assertNull($s3['index']);
        $this->assertNull($s3['category']);
    }

    public function test_category_boundaries(): void
    {
        $service = new SatisfactionRecapService;

        $this->assertSame('Sangat Tidak Puas', $service->category(0.0));
        $this->assertSame('Sangat Tidak Puas', $service->category(19.99));
        $this->assertSame('Tidak Puas', $service->category(20.0));
        $this->assertSame('Cukup Puas', $service->category(59.99));
        $this->assertSame('Puas', $service->category(79.99));
        $this->assertSame('Sangat Puas', $service->category(100.0));
    }

    public function test_summary_without_answers_has_no_index(): void
    {
        $summary = (new SatisfactionRecapService)->summarize(0, 0);

        $this->assertSame(0, $summary['max']);
        $this->assertNull($summary['mean']);
        $this->assertNull($summary['index']);
        $this->assertNull($summary['category']);
    }

    public function test_precision_at_k_is_averaged_over_respondents_who_marked(): void
    {
        $rows = [
            // resp 1: 2 dari 3 cocok â†’ 2/3
            ['respondent_id' => 1, 'is_match' => true],
            ['respondent_id' => 1, 'is_match' => false],
            ['respondent_id' => 1, 'is_match' => true],
            // resp 2: 0 dari 3 â†’ 0
            ['respondent_id' => 2, 'is_match' => false],
            ['respondent_id' => 2, 'is_match' => false],
            ['respondent_id' => 2, 'is_match' => false],
            // resp 3 belum menandai â†’ tidak dihitung
            ['respondent_id' => 3, 'is_match' => null],
            ['respondent_id' => 3, 'is_match' => null],
            // resp 4: 2 dari 2 â†’ 1
            ['respondent_id' => 4, 'is_match' => true],
            ['respondent_id' => 4, 'is_match' => true],
        ];

        $precision = (new SatisfactionRecapService)->precisionAtK($rows);

        // (2/3 + 0 + 1) / 3 = 5/9
        $this->assertEqualsWithDelta(5 / 9, $precision['average'], 1e-12);
        $this->assertSame(3, $precision['respondent_count']);
    }

    public function test_precision_at_k_without_marks(): void
    {
        $precision = (new SatisfactionRecapService)->precisionAtK([['respondent_id' => 1, 'is_match' => null]]);

        $this->assertNull($precision['average']);
        $this->assertSame(0, $precision['respondent_count']);
    }
}
