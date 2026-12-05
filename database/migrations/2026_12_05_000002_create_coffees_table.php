<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coffees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('bean_origin');
            $table->string('brew_method');
            $table->text('notes')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('price')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('sensory_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coffee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rater_id')->constrained()->restrictOnDelete();
            foreach (array_keys(config('coffee.attributes')) as $attribute) {
                $table->unsignedTinyInteger($attribute);
            }
            $table->timestamps();

            $table->unique(['coffee_id', 'rater_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensory_ratings');
        Schema::dropIfExists('coffees');
    }
};
