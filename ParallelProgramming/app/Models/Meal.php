<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meal extends Model
{
    use HasFactory;

    protected $fillable = [

        'user_id',
        'recipe_id',
        'meal_type',
        'meal_date',

    ];

    protected $casts = [

        'meal_date' => 'date',

    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function recipe()
    {
        return $this->belongsTo(
            Recipe::class,
            'recipe_id',
            'recipe_id'
        );
    }
}