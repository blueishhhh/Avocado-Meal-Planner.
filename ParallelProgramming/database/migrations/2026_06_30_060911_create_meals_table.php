<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meals', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->enum('meal_type', [
                'breakfast',
                'lunch',
                'dinner',
                'snacks'
            ]);

            $table->string('food_name');
            $table->string('serving');

            $table->integer('calories')->default(0);

            $table->decimal('protein',8,2)->default(0);
            $table->decimal('carbs',8,2)->default(0);
            $table->decimal('fat',8,2)->default(0);

            $table->date('meal_date');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meals');
    }
};