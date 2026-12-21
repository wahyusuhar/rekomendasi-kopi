<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur Precision@K tidak dipakai lagi: hapus tanda cocok/tidak cocok per rekomendasi dan pengaturannya.
 * Data lain (rekomendasi, responden, jawaban kepuasan) tetap utuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('recommendations', 'is_match')) {
            Schema::table('recommendations', function (Blueprint $table) {
                $table->dropColumn('is_match');
            });
        }

        DB::table('settings')->where('key', 'precision_at_k')->delete();
    }

    public function down(): void
    {
        if (! Schema::hasColumn('recommendations', 'is_match')) {
            Schema::table('recommendations', function (Blueprint $table) {
                $table->boolean('is_match')->nullable()->after('calculation_detail');
            });
        }

        if (! DB::table('settings')->where('key', 'precision_at_k')->exists()) {
            DB::table('settings')->insert([
                'key' => 'precision_at_k',
                'value' => json_encode(false),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
