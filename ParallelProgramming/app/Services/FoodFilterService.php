<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class FoodFilterService
{
    public function filter($user)
    {
        $foods = DB::table('foods')
            ->join('nutrition', 'foods.food_id', '=', 'nutrition.food_id')
            ->leftJoin('health_info', 'foods.food_id', '=', 'health_info.food_id')
            ->select(
                'foods.*',
                'nutrition.calories',
                'nutrition.protein_g',
                'nutrition.carbs_g',
                'nutrition.fat_g',
                'health_info.nutriscore_grade',
                'health_info.nova_group'
            );

        /*
        |--------------------------------------------------------------------------
        | Diet preference filtering
        |--------------------------------------------------------------------------
        */

        if (!empty($user->diet_preferences)) {

            foreach ($user->diet_preferences as $diet) {

                switch (strtolower($diet)) {

                    case 'vegetarian':

                        $foods->where(function ($q) {

                            $q->whereNull('ingredients')
                              ->orWhere('ingredients', 'NOT LIKE', '%chicken%')
                              ->where('ingredients', 'NOT LIKE', '%beef%')
                              ->where('ingredients', 'NOT LIKE', '%pork%')
                              ->where('ingredients', 'NOT LIKE', '%fish%');
                        });

                        break;

                    case 'vegan':

                        $foods->where(function ($q) {

                            $q->whereNull('ingredients')
                              ->orWhere('ingredients', 'NOT LIKE', '%milk%')
                              ->where('ingredients', 'NOT LIKE', '%egg%')
                              ->where('ingredients', 'NOT LIKE', '%cheese%')
                              ->where('ingredients', 'NOT LIKE', '%meat%');
                        });

                        break;
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Allergy filtering
        |--------------------------------------------------------------------------
        */

        if (!empty($user->allergies)) {

            $allergies = explode(',', strtolower($user->allergies));

            foreach ($allergies as $allergy) {

                $foods->where(function ($q) use ($allergy) {

                    $q->whereNull('ingredients')
                        ->orWhereRaw(
                            'LOWER(ingredients) NOT LIKE ?',
                            ['%' . trim($allergy) . '%']
                        );
                });
            }
        }

        return $foods->get();
    }
}