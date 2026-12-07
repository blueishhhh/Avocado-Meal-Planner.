<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'exercise',
        'duration',
        'calories_burned',
        'exercise_date',
    ];

    protected $casts = [
        'exercise_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}