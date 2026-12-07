<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'location',
        ];

       public function products()
{
    return $this->hasMany(Product::class);
}

// الوصول لجميع العناصر المباعة التابعة لهذا المتجر عبر المنتجات
public function soldItems()
{
    return $this->hasManyThrough(OrderItem::class, Product::class);
}
}
