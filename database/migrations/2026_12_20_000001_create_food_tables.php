<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nutrition is per 100 g, or per 100 ml for drinks.
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->string('barcode', 14)->nullable()->unique();
            $table->string('name');
            $table->string('brand')->nullable();
            $table->decimal('kcal', 5, 1);
            $table->decimal('protein', 4, 1)->nullable();
            $table->decimal('carbs', 4, 1)->nullable();
            $table->decimal('fat', 4, 1)->nullable();
            $table->decimal('serving', 6, 1)->nullable();
            $table->timestamps();
        });

        Schema::create('food_logs', function (Blueprint $table) {
            $table->id();
            // Chosen by the phone, so a retried save can't add the food twice.
            $table->uuid()->unique();
            $table->foreignId('food_id')->constrained('foods');
            // The calendar day on the phone, not a UTC time.
            $table->date('eaten_on')->index();
            $table->decimal('grams', 6, 1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_logs');
        Schema::dropIfExists('foods');
    }
};
