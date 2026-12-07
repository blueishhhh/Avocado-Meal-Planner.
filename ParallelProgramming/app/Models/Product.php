<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class product extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'price',
        //'image',
        'description',
        'store_id',
        'quantity'
        ];
        public function images()
    {
        return $this->hasMany(Images::class);
    }
        public function store()
        { 
            return $this->belongsTo(Store::class); 
        }
        public function favoritedBy()
        {
             return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
        }

}
