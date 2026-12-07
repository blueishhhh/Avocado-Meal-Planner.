<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table) {

            // ==========================================================
            // IDs
            // ==========================================================

            $table->unsignedBigInteger('food_id')->primary();

            $table->unsignedBigInteger('fdc_id')->unique();

            // ==========================================================
            // Basic information
            // ==========================================================

            $table->string('food_name');

            $table->string('data_type')->nullable();

            $table->string('food_category')->nullable();

            $table->string('brand_owner')->nullable();

            $table->string('brand_name')->nullable();

            $table->longText('ingredients')->nullable();

            $table->string('food_type')->nullable();

            // ==========================================================
            // Serving information
            // ==========================================================

            $table->float('serving_size')->nullable();

            $table->string('serving_unit')->nullable();

            $table->string('household_serving')->nullable();

            // ==========================================================
            // Nutrition
            // ==========================================================

            $table->float('calories')->nullable();

            $table->float('carbs_g')->nullable();

            $table->float('calcium_mg')->nullable();

            $table->float('fat_g')->nullable();

            $table->float('protein_g')->nullable();

            $table->float('saturated_fat_g')->nullable();

            $table->float('vitamin_c_mg')->nullable();

            $table->float('fiber_g')->nullable();

            $table->float('iron_mg')->nullable();

            $table->float('sodium_mg')->nullable();

            $table->float('sugar_g')->nullable();

            $table->float('cholesterol_mg')->nullable();

            $table->float('health_score')->nullable();

            // ==========================================================
            // Meal type
            // ==========================================================

            $table->boolean('breakfast')->default(false);

            $table->boolean('lunch')->default(false);

            $table->boolean('dinner')->default(false);

            $table->boolean('snack')->default(false);

            // ==========================================================
            // Diet classification
            // ==========================================================

            $table->boolean('vegetarian')->default(false);

            $table->boolean('vegan')->default(false);

            // ==========================================================
            // Religious / ingredient restrictions
            // ==========================================================

            $table->boolean('contains_alcohol')->default(false);

            $table->boolean('contains_pork')->default(false);

            // NULL = unknown / not confidently determined
            $table->boolean('halal')->nullable();

            // ==========================================================
            // Goal classification
            // ==========================================================

            $table->boolean('weight_loss')->default(false);

            $table->boolean('weight_gain')->default(false);

            $table->boolean('muscle_gain')->default(false);

            $table->boolean('diabetes_friendly')->default(false);

            // ==========================================================
            // Nutrition classifications
            // ==========================================================

            $table->boolean('high_protein')->default(false);

            $table->boolean('high_fiber')->default(false);

            $table->boolean('low_calorie')->default(false);

            $table->boolean('high_calorie')->default(false);

            $table->boolean('heart_healthy')->default(false);

            // ==========================================================
            // Allergens
            // ==========================================================

            $table->boolean('contains_dairy')->default(false);

            $table->boolean('contains_eggs')->default(false);

            $table->boolean('contains_gluten')->default(false);

            $table->boolean('contains_nuts')->default(false);

            $table->boolean('contains_soy')->default(false);

            $table->boolean('contains_seafood')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};