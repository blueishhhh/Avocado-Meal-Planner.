<?php

namespace App\Services;

class MealGenerator
{
    public function generate($foods, array $targets, int $meals = 3): array
    {
        /*
        |--------------------------------------------------------------------------
        | Meal names
        |--------------------------------------------------------------------------
        */

        $mealNames = match ($meals) {
            2 => ['breakfast', 'dinner'],
            3 => ['breakfast', 'lunch', 'dinner'],
            default => ['breakfast', 'lunch', 'dinner', 'snacks'],
        };

        /*
        |--------------------------------------------------------------------------
        | Calorie distribution
        |--------------------------------------------------------------------------
        */

        $distribution = match ($meals) {

            2 => [
                'breakfast' => 0.40,
                'dinner' => 0.60,
            ],

            3 => [
                'breakfast' => 0.25,
                'lunch' => 0.40,
                'dinner' => 0.35,
            ],

            default => [
                'breakfast' => 0.25,
                'lunch' => 0.35,
                'dinner' => 0.30,
                'snacks' => 0.10,
            ],
        };

        $usedFoods = [];

        $plan = [];

        foreach ($mealNames as $meal) {

            $targetCalories = $targets['calories'] * $distribution[$meal];

            $currentCalories = 0;

            $selectedFoods = [];

            foreach ($foods as $food) {

                if (in_array($food->food_id, $usedFoods)) {
                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | Stop when meal is close enough
                |--------------------------------------------------------------------------
                */

                if ($currentCalories >= ($targetCalories * 0.95)) {
                    break;
                }

                /*
                |--------------------------------------------------------------------------
                | Skip foods that would exceed target too much
                |--------------------------------------------------------------------------
                */

                if (
                    ($currentCalories + $food->calories)
                    > ($targetCalories * 1.10)
                ) {
                    continue;
                }

                $selectedFoods[] = [

                    'food_id' => $food->food_id,

                    'food_name' => $food->food_name,

                    'serving' => $food->household_serving,

                    'calories' => round($food->calories),

                    'protein' => round($food->protein_g, 1),

                    'carbs' => round($food->carbs_g, 1),

                    'fat' => round($food->fat_g, 1),
                ];

                $usedFoods[] = $food->food_id;

                $currentCalories += $food->calories;
            }

            $plan[$meal] = [

                'target_calories' => round($targetCalories),

                'total_calories' => round($currentCalories),

                'foods' => $selectedFoods
            ];
        }

        return $plan;
    }
}