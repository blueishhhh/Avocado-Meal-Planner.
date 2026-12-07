<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Food;
use App\Models\User;

class PlannedMeal extends Model
{
    protected $table = 'planned_meals';

    protected $fillable = [
        'user_id',
        'food_id',
        'meal_type',
        'planned_date',
    ];

    protected $casts = [
        'planned_date' => 'date',
    ];

    public function food()
    {
        return $this->belongsTo(
            Food::class,
            'food_id',
            'food_id'
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}