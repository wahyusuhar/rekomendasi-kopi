<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('respondents', function (Blueprint $table) {
            $table->text('segment_reason')->nullable()->after('segment_scores');
        });

        Schema::table('recommendations', function (Blueprint $table) {
            $table->boolean('is_top')->default(false)->after('similarity');
        });
    }

    public function down(): void
    {
        Schema::table('recommendations', function (Blueprint $table) {
            $table->dropColumn('is_top');
        });

        Schema::table('respondents', function (Blueprint $table) {
            $table->dropColumn('segment_reason');
        });
    }
};
