<?php

namespace App\Console\Commands;

use App\Models\Coffee;
use App\Models\Rater;
use App\Models\Recommendation;
use App\Models\Respondent;
use App\Models\SatisfactionAnswer;
use App\Models\Segment;
use App\Models\SensoryRating;
use App\Models\WeightRating;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReplaceInitialData extends Command
{
    protected $signature = 'data:ganti-awal
        {--hapus-responden : Hapus juga semua responden beserta rekomendasi dan jawaban kepuasannya}
        {--force : Jalankan tanpa meminta konfirmasi}';

    protected $description = 'Ganti kopi, penilai, dan nilai kepentingan segmen dengan isi data/data-awal.json tanpa migrate:fresh';

    public function handle(InitialDataSeeder $seeder): int
    {
        $data = InitialDataSeeder::data();
        $respondents = Respondent::count();
        $deleteRespondents = (bool) $this->option('hapus-responden');

        if ($respondents > 0 && ! $deleteRespondents) {
            $this->error("Sudah ada {$respondents} responden. Rekomendasi mereka merujuk ke kopi lama, jadi data awal tidak bisa diganti.");
            $this->line('Jalankan ulang dengan --hapus-responden untuk menghapus responden, rekomendasi, dan jawaban kepuasan mereka.');

            return self::FAILURE;
        }

        // Nilai kepentingan dipasang ke segmen yang sudah ada berdasarkan nama, jadi semua harus cocok.
        $segments = Segment::all()->keyBy('name');
        $fileSegments = collect($data['segmen'])->keyBy('nama');
        $missing = $fileSegments->keys()->diff($segments->keys());
        $unknown = $segments->keys()->diff($fileSegments->keys());

        if ($missing->isNotEmpty() || $unknown->isNotEmpty()) {
            if ($missing->isNotEmpty()) {
                $this->error('Segmen di data-awal.json tidak ada di database: '.$missing->implode(', '));
            }
            if ($unknown->isNotEmpty()) {
                $this->error('Segmen di database tidak ada di data-awal.json: '.$unknown->implode(', '));
            }
            $this->line('Samakan nama segmen dulu. Tidak ada data yang diubah.');

            return self::FAILURE;
        }

        $this->line('Yang akan dihapus:');
        $this->line('- '.Coffee::count().' kopi beserta nilai sensori dan fotonya');
        $this->line('- '.Rater::count().' penilai beserta '.WeightRating::count().' nilai kepentingan segmen');
        if ($deleteRespondents) {
            $this->line("- {$respondents} responden beserta rekomendasi dan jawaban kepuasannya");
        }
        $this->line('Yang dimasukkan: '.count($data['penilai']).' penilai, '.count($data['kopi']).' kopi, dan nilai kepentingan '.$segments->count().' segmen.');
        $this->line('Akun admin, segmen, butir kuesioner, dan pengaturan tidak diubah.');

        if (! $this->option('force') && ! $this->confirm('Lanjutkan?')) {
            $this->line('Dibatalkan. Tidak ada data yang diubah.');

            return self::FAILURE;
        }

        $photos = Coffee::whereNotNull('photo_path')->pluck('photo_path');

        DB::transaction(function () use ($seeder, $data, $segments, $fileSegments, $deleteRespondents) {
            if ($deleteRespondents) {
                SatisfactionAnswer::query()->delete();
                Recommendation::query()->delete();
                Respondent::query()->delete();
            }

            SensoryRating::query()->delete();
            WeightRating::query()->delete();
            Coffee::query()->delete();
            Rater::query()->delete();

            $rater = $seeder->seedRater($data);
            $seeder->seedCoffees($data, $rater);

            foreach ($segments as $name => $segment) {
                $seeder->seedSegmentWeight($segment, $fileSegments[$name], $rater);
            }
        });

        // File foto tidak ikut transaksi, jadi baru dihapus setelah data tersimpan.
        Storage::disk('public')->delete($photos->all());

        $this->info('Data awal sudah diganti: '.Coffee::count().' kopi dan '.Rater::count().' penilai.');

        return self::SUCCESS;
    }
}
