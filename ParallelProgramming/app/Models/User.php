<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [

        // Account
        'first_name',
        'last_name',
        'gender',
        'email',
        'password',

        // Personal
        'age',
        'height',
        'weight',

        // Lifestyle
        'diet_preferences',
        'daily_meals',
        'daily_water',

        // Health
        'allergies',
        'diseases',

        // Goal
        'goal',

        // Optional
        'profile_completed',

    ];

    protected $hidden = [

        'password',
        'remember_token',

    ];

    protected $casts = [

        'diet_preferences' => 'array',

        'diseases' => 'array',

        'profile_completed' => 'boolean',

        'email_verified_at' => 'datetime',

    ];
    public function meals()
{
    return $this->hasMany(Meal::class);
}

public function nutritionGoal()
{
    return $this->hasOne(NutritionGoal::class);
}

public function waterLogs()
{
    return $this->hasMany(WaterLog::class);
}

public function exercises()
{
    return $this->hasMany(Exercise::class);
}

public function weightLogs()
{
    return $this->hasMany(WeightLog::class);
}

public function notes()
{
    return $this->hasMany(Note::class);
}

public function setting()
{
    return $this->hasOne(Setting::class);
}
}