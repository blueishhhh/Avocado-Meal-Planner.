<?php

namespace App\Services;

class NutritionCalculator
{
    public function calculate($user): array
    {
        /*
        |--------------------------------------------------------------------------
        | BMR (Mifflin St Jeor)
        |--------------------------------------------------------------------------
        */

        if (strtolower($user->gender) === 'male') {

            $bmr =
                (10 * $user->weight) +
                (6.25 * $user->height) -
                (5 * $user->age) +
                5;

        } else {

            $bmr =
                (10 * $user->weight) +
                (6.25 * $user->height) -
                (5 * $user->age) -
                161;
        }

        /*
        |--------------------------------------------------------------------------
        | Activity multiplier
        |--------------------------------------------------------------------------
        */

        $maintenance = $bmr * 1.4;

        /*
        |--------------------------------------------------------------------------
        | Goal adjustment
        |--------------------------------------------------------------------------
        */

        switch ($user->goal) {

            case 'lose weight':
                $calories = $maintenance - 500;
                break;

            case 'gain weight':
                $calories = $maintenance + 500;
                break;

            default:
                $calories = $maintenance;
        }

        /*
        |--------------------------------------------------------------------------
        | Macros
        |--------------------------------------------------------------------------
        */

        $protein = round($user->weight * 1.8);

        $fat = round(($calories * 0.25) / 9);

        $carbs = round(
            ($calories - ($protein * 4) - ($fat * 9)) / 4
        );

        return [

            'calories' => round($calories),

            'protein' => $protein,

            'carbs' => $carbs,

            'fat' => $fat
        ];
    }
}