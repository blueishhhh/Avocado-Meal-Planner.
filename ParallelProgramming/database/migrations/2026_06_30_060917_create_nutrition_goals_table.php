<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nutrition_goals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->integer('calories')->default(1200);
            $table->integer('protein')->default(60);
            $table->integer('carbs')->default(150);
            $table->integer('fat')->default(40);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nutrition_goals');
    }
};