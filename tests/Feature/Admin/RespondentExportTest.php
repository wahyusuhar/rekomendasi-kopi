<?php

namespace Tests\Feature\Admin;

use App\Models\QuestionnaireItem;
use App\Models\Respondent;
use App\Models\User;
use App\Services\RecommendationService;
use App\Services\SatisfactionRecapService;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Concerns\CreatesCoffeeData;
use Tests\TestCase;

class RespondentExportTest extends TestCase
{
    use CreatesCoffeeData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRecommendationData();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.respondents.export'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_downloads_an_xlsx_file_named_with_todays_date(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 21));
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('admin.respondents.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertDownload('hasil-responden-2026-12-21.xlsx');

        $this->assertSame(['Responden', 'Rekomendasi', 'Kepuasan', 'Butir Kuesioner'], array_keys($this->readWorkbook($response)));
    }

    public function test_pages_show_the_export_button(): void
    {
        $this->actingAs(User::factory()->create());
        $href = 'href="'.route('admin.respondents.export').'"';

        $this->get(route('admin.respondents.index'))->assertOk()->assertSee('Export Excel')->assertSee($href, false);
        $this->get(route('admin.satisfaction.index'))->assertOk()->assertSee('Export Excel')->assertSee($href, false);
    }

    public function test_without_respondents_every_sheet_has_only_its_header(): void
    {
        $this->actingAs(User::factory()->create());

        $sheets = $this->readWorkbook($this->get(route('admin.respondents.export'))->assertOk());

        $this->assertSame(
            ['No', 'Kode', 'Inisial', 'Tanggal isi', 'Usia', 'Jenis kelamin', 'Pekerjaan', 'Frekuensi minum kopi', 'Penyajian favorit', 'Jenis biji favorit',
                'Asam', 'Pahit', 'Manis', 'Body', 'Aroma', 'Aftertaste', 'Segmen', 'Skor Segmen Uji', 'Alasan segmen'],
            $sheets['Responden'][0],
        );
        $this->assertCount(1, $sheets['Responden']);
        $this->assertSame([['Kode responden', 'Segmen', 'Peringkat', 'Nama kopi', 'Similarity', 'Ditampilkan (Top-N)']], $sheets['Rekomendasi']);
        $this->assertSame([['Kode responden', 'P1', 'P2', 'Total skor', 'Rata-rata']], $sheets['Kepuasan']);
        // Butir kuesioner tetap tercantum walau belum ada responden.
        $this->assertSame(['Kode', 'Aspek', 'Pernyataan', 'Status'], $sheets['Butir Kuesioner'][0]);
        $this->assertSame(['P3', 'Aspek Uji', 'Pernyataan nonaktif', 'Nonaktif'], $sheets['Butir Kuesioner'][3]);
    }

    public function test_satisfaction_sheet_matches_test_data_and_the_recap_page(): void
    {
        $this->actingAs(User::factory()->create());

        // R-001: P1 = 5, P2 = 4 (P3 nonaktif = 1 diabaikan); R-002: P1 = 3, P2 = 2; R-003 belum mengisi.
        $this->respondentWithScores(5, 4, inactive: 1);
        $this->respondentWithScores(3, 2);
        $this->respondentWithScores(null, null);

        $sheet = $this->readWorkbook($this->get(route('admin.respondents.export'))->assertOk())['Kepuasan'];

        $this->assertSame(['Kode responden', 'P1', 'P2', 'Total skor', 'Rata-rata'], $sheet[0]);
        $this->assertSame(['R-001', 5, 4, 9, 4.5], $sheet[1]);
        $this->assertSame(['R-002', 3, 2, 5, 2.5], $sheet[2]);

        // Total 14 dari 4 jawaban: skor maksimal 20, rata-rata 3,5, indeks 70% (Puas).
        // Pembaca mengisi sel kosong agar setiap baris selebar tabel, jadi cukup ambil dua kolom pertama.
        $this->assertSame('Ringkasan keseluruhan', $sheet[3][0]);
        $summary = collect(array_slice($sheet, 4))->mapWithKeys(fn (array $row) => [$row[0] => $row[1]]);
        $this->assertSame([
            'Jumlah responden' => 2,
            'Jumlah butir aktif' => 2,
            'Total skor keseluruhan' => 14,
            'Skor maksimal' => 20,
            'Rata-rata' => 3.5,
            'Indeks kepuasan (%)' => 70,
            'Kategori' => 'Puas',
        ], $summary->all());

        $overall = app(SatisfactionRecapService::class)->recap()['overall'];
        $this->assertEquals($overall['index'], $summary['Indeks kepuasan (%)']);
        $this->assertSame($overall['category'], $summary['Kategori']);
    }

    public function test_respondent_and_recommendation_sheets_store_numbers_as_numbers(): void
    {
        $this->actingAs(User::factory()->create());
        $respondent = $this->respondentWithScores(4, 4);

        $sheets = $this->readWorkbook($this->get(route('admin.respondents.export'))->assertOk());

        $row = $sheets['Responden'][1];
        $this->assertSame([1, 'R-001', 'UJ'], array_slice($row, 0, 3));
        $this->assertInstanceOf(DateTimeInterface::class, $row[3]);
        $this->assertSame(['21–25', 'Perempuan', 'Karyawan', 'Setiap hari', 'Espresso', 'Arabika'], array_slice($row, 4, 6));
        $this->assertSame([3, 3, 3, 3, 3, 3], array_slice($row, 10, 6));
        $this->assertSame('Segmen Uji', $row[16]);
        $this->assertEqualsWithDelta($respondent->segment_scores[0]['score'], $row[17], 1e-12);
        $this->assertSame($respondent->segment_reason, $row[18]);

        $recommendations = array_slice($sheets['Rekomendasi'], 1);
        $this->assertCount(3, $recommendations);
        $this->assertSame([1, 2, 3], array_column($recommendations, 2));
        $this->assertSame(['R-001', 'Segmen Uji'], array_slice($recommendations[0], 0, 2));
        $this->assertEqualsWithDelta($respondent->recommendations()->where('rank', 1)->value('similarity'), $recommendations[0][4], 1e-12);
        $this->assertSame(['Ya', 'Ya', 'Tidak'], array_column($recommendations, 5));
    }

    private function respondentWithScores(?int $p1, ?int $p2, ?int $inactive = null): Respondent
    {
        $respondent = app(RecommendationService::class)->createForRespondent($this->profileAnswers() + $this->scores());

        foreach (['P1' => $p1, 'P2' => $p2, 'P3' => $inactive] as $code => $score) {
            if ($score !== null) {
                $respondent->satisfactionAnswers()->create(['questionnaire_item_id' => QuestionnaireItem::where('code', $code)->value('id'), 'score' => $score]);
            }
        }

        return $respondent;
    }

    /**
     * Baca file hasil unduhan: nama sheet => daftar baris (nilai sel).
     *
     * @return array<string, list<list<mixed>>>
     */
    private function readWorkbook(TestResponse $response): array
    {
        $path = $response->baseResponse->getFile()->getPathname();
        $reader = new Reader;
        $reader->open($path);

        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            $sheets[$sheet->getName()] = $rows;
        }

        $reader->close();
        @unlink($path);

        return $sheets;
    }
}
