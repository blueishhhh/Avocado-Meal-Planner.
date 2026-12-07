<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planned_meals', function (Blueprint $table) {

            $table->id();

            // User who owns the planned meal
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Food selected from the foods table
            $table->unsignedBigInteger('food_id');

            $table->foreign('food_id')
                ->references('food_id')
                ->on('foods')
                ->cascadeOnDelete();

            // Meal type
            $table->enum('meal_type', [
                'breakfast',
                'lunch',
                'dinner',
                'snack'
            ]);

            $table->date('planned_date');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planned_meals');
    }
};