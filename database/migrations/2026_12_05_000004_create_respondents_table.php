<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respondents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('initials', 20);
            $table->string('age_range');
            $table->string('gender');
            $table->string('occupation');
            $table->string('frequency');
            $table->string('serving_preference');
            $table->string('bean_preference');
            foreach (array_keys(config('coffee.attributes')) as $attribute) {
                $table->unsignedTinyInteger($attribute);
            }
            $table->foreignId('segment_id')->constrained()->restrictOnDelete();
            $table->json('segment_scores');
            $table->timestamps();
        });

        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('respondent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coffee_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rank');
            $table->double('similarity');
            $table->json('calculation_detail');
            $table->boolean('is_match')->nullable();
            $table->timestamps();

            $table->unique(['respondent_id', 'coffee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendations');
        Schema::dropIfExists('respondents');
    }
};
