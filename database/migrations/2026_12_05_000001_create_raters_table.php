<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('shop')->nullable();
            $table->string('position')->nullable();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->string('certification')->nullable();
            $table->date('assessed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raters');
    }
};
