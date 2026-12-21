<?php

namespace Database\Seeders;

use App\Models\Coffee;
use App\Models\QuestionnaireItem;
use App\Models\Rater;
use App\Models\Segment;
use App\Models\Setting;
use App\Support\AttributeVector;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        $data = self::data();

        DB::transaction(function () use ($data) {
            $rater = $this->seedRater($data);
            $this->seedCoffees($data, $rater);

            foreach ($data['segmen'] as $segmentData) {
                $segment = Segment::create([
                    'name' => $segmentData['nama'],
                    'description' => $segmentData['gambaran'],
                    'determinant_attributes' => $segmentData['atribut_penentu'],
                    'related_servings' => $segmentData['penyajian_terkait'],
                    'priority' => $segmentData['prioritas'],
                ]);

                $this->seedSegmentWeight($segment, $segmentData, $rater);
            }

            foreach ($data['kuesioner_2']['butir'] as $index => $item) {
                QuestionnaireItem::create([
                    'code' => $item['kode'],
                    'aspect' => $item['aspek'],
                    'statement' => $item['pernyataan'],
                    'order' => $index + 1,
                ]);
            }

            foreach ($data['pengaturan'] as $key => $value) {
                Setting::create(['key' => $key, 'value' => $value]);
            }

            Setting::create([
                'key' => 'research_title',
                'value' => 'Recommendation Personalized Coffee Berbasis Profil Sensori dan Segmentasi Konsumen Menggunakan Metode Weighted Cosine Similarity',
            ]);
        });
    }

    /**
     * Isi data/data-awal.json.
     *
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        return json_decode(File::get(base_path('data/data-awal.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Simpan penilai; data-awal.json memuat nilai dari satu penilai saja.
     *
     * @param  array<string, mixed>  $data
     */
    public function seedRater(array $data): Rater
    {
        return collect($data['penilai'])->map(fn (array $rater) => Rater::create([
            'name' => $rater['nama'],
            'shop' => $rater['kedai'],
            'position' => $rater['jabatan'],
            'experience_years' => $rater['pengalaman_tahun'],
            'certification' => $rater['sertifikasi'],
            'assessed_at' => $rater['tanggal_penilaian'],
        ]))->sole();
    }

    /**
     * Simpan semua kopi beserta nilai sensori dari penilai.
     *
     * @param  array<string, mixed>  $data
     */
    public function seedCoffees(array $data, Rater $rater): void
    {
        foreach ($data['kopi'] as $coffeeData) {
            $coffee = Coffee::create([
                'name' => $coffeeData['nama'],
                'bean_origin' => $coffeeData['jenis_asal'],
                'brew_method' => $coffeeData['metode_seduh'],
                'notes' => $coffeeData['catatan'],
            ]);

            $coffee->sensoryRatings()->create(
                ['rater_id' => $rater->id] + AttributeVector::from($coffeeData['nilai'])
            );
        }
    }

    /**
     * Simpan nilai kepentingan satu segmen dari penilai.
     *
     * @param  array<string, mixed>  $segmentData
     */
    public function seedSegmentWeight(Segment $segment, array $segmentData, Rater $rater): void
    {
        $segment->weightRatings()->create(
            ['rater_id' => $rater->id] + AttributeVector::from($segmentData['kepentingan'])
        );
    }
}
