<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Account
            |--------------------------------------------------------------------------
            */

            $table->string('first_name');

            $table->string('last_name');

            $table->enum('gender', ['Male', 'Female']);

            $table->string('email')->unique();

            $table->string('password');

            /*
            |--------------------------------------------------------------------------
            | Personal
            |--------------------------------------------------------------------------
            */

            $table->unsignedTinyInteger('age')->nullable();

            $table->decimal('height',5,2)->nullable();

            $table->decimal('weight',5,2)->nullable();

            /*
            |--------------------------------------------------------------------------
            | Lifestyle
            |--------------------------------------------------------------------------
            */

            $table->json('diet_preferences')->nullable();

            $table->unsignedTinyInteger('daily_meals')->nullable();

            $table->string('daily_water')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Health
            |--------------------------------------------------------------------------
            */

            $table->text('allergies')->nullable();

            $table->json('diseases')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Goal
            |--------------------------------------------------------------------------
            */

            $table->enum('goal',[
                'lose weight',
                'maintain weight',
                'gain weight',
                'muscle gain'
            ])->default('maintain weight');

            $table->boolean('profile_completed')->default(false);

            $table->rememberToken();

            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};