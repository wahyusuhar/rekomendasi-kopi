<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('segments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('determinant_attributes');
            $table->json('related_servings');
            $table->unsignedTinyInteger('priority');
            $table->timestamps();
        });

        Schema::create('weight_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('segment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rater_id')->constrained()->restrictOnDelete();
            foreach (array_keys(config('coffee.attributes')) as $attribute) {
                $table->unsignedTinyInteger($attribute);
            }
            $table->timestamps();

            $table->unique(['segment_id', 'rater_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_ratings');
        Schema::dropIfExists('segments');
    }
};
