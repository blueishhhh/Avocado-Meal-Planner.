<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_images', function (Blueprint $table) {

            $table->id();

            // Must match foods.food_id
            $table->unsignedBigInteger('food_id');

            $table->string('image_path');

            $table->timestamps();

            $table->foreign('food_id')
                ->references('food_id')
                ->on('foods')
                ->onDelete('cascade');

            // One image per food
            $table->unique('food_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_images');
    }
};