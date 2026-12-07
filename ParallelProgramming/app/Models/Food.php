<?php

namespace App\Models;
use App\Models\FoodImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
class Food extends Model
{
    protected $table = 'foods';

    protected $primaryKey = 'food_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'food_id',
        'fdc_id',
        'food_name',
        'data_type',
        'food_category',
        'brand_owner',
        'brand_name',
        'ingredients',
        'serving_size',
        'serving_unit',
        'household_serving',

        'calories',
        'carbs_g',
        'calcium_mg',
        'fat_g',
        'protein_g',
        'saturated_fat_g',
        'vitamin_c_mg',
        'fiber_g',
        'iron_mg',
        'sodium_mg',
        'sugar_g',
        'cholesterol_mg',
        'health_score',
        'food_type',

        'breakfast',
        'lunch',
        'dinner',
        'snack',

        'vegetarian',
        'vegan',
        'contains_alcohol',
        'contains_pork',
        'halal',

        'weight_loss',
        'weight_gain',
        'muscle_gain',
        'diabetes_friendly',

        'high_protein',
        'high_fiber',
        'low_calorie',
        'high_calorie',
        'heart_healthy',

        'contains_dairy',
        'contains_eggs',
        'contains_gluten',
        'contains_nuts',
        'contains_soy',
        'contains_seafood',
    ];

    protected $casts = [
        'breakfast' => 'boolean',
        'lunch' => 'boolean',
        'dinner' => 'boolean',
        'snack' => 'boolean',

        'vegetarian' => 'boolean',
        'vegan' => 'boolean',
        'contains_alcohol' => 'boolean',
        'contains_pork' => 'boolean',
        'halal' => 'boolean',

        'weight_loss' => 'boolean',
        'weight_gain' => 'boolean',
        'muscle_gain' => 'boolean',
        'diabetes_friendly' => 'boolean',

        'high_protein' => 'boolean',
        'high_fiber' => 'boolean',
        'low_calorie' => 'boolean',
        'high_calorie' => 'boolean',
        'heart_healthy' => 'boolean',

        'contains_dairy' => 'boolean',
        'contains_eggs' => 'boolean',
        'contains_gluten' => 'boolean',
        'contains_nuts' => 'boolean',
        'contains_soy' => 'boolean',
        'contains_seafood' => 'boolean',

        'serving_size' => 'float',
        'calories' => 'float',
        'carbs_g' => 'float',
        'calcium_mg' => 'float',
        'fat_g' => 'float',
        'protein_g' => 'float',
        'saturated_fat_g' => 'float',
        'vitamin_c_mg' => 'float',
        'fiber_g' => 'float',
        'iron_mg' => 'float',
        'sodium_mg' => 'float',
        'sugar_g' => 'float',
        'cholesterol_mg' => 'float',
        'health_score' => 'float',
    ];
    public function image()
    {
        return $this->hasOne(FoodImage::class, 'food_id', 'food_id');
    }
    public function plannedMeals(): HasMany
    {
        return $this->hasMany(
            PlannedMeal::class,
            'food_id',
            'food_id'
        );
    }
}