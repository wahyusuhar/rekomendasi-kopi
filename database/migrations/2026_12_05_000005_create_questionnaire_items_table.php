<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questionnaire_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('aspect');
            $table->text('statement');
            $table->unsignedSmallInteger('order');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('satisfaction_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('respondent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('questionnaire_item_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('score');
            $table->timestamps();

            $table->unique(['respondent_id', 'questionnaire_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satisfaction_answers');
        Schema::dropIfExists('questionnaire_items');
    }
};
