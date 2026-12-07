<?php

namespace App\Services;

class MealPlannerService
{
    protected NutritionCalculator $calculator;
    protected FoodFilterService $filter;
    protected MealScorer $scorer;
    protected MealGenerator $generator;

    public function __construct(
        NutritionCalculator $calculator,
        FoodFilterService $filter,
        MealScorer $scorer,
        MealGenerator $generator
    ) {
        $this->calculator = $calculator;
        $this->filter = $filter;
        $this->scorer = $scorer;
        $this->generator = $generator;
    }

    public function generate($user): array
    {
        /*
        |--------------------------------------------------------------------------
        | Calculate nutrition
        |--------------------------------------------------------------------------
        */

        $targets = $this->calculator->calculate($user);

        /*
        |--------------------------------------------------------------------------
        | Get suitable foods
        |--------------------------------------------------------------------------
        */

        $foods = $this->filter->filter($user);

        /*
        |--------------------------------------------------------------------------
        | Score every food
        |--------------------------------------------------------------------------
        */

        foreach ($foods as $food) {

            $food->score =
                $this->scorer->score($food);
        }

        /*
        |--------------------------------------------------------------------------
        | Highest score first
        |--------------------------------------------------------------------------
        */

        $foods = $foods
            ->sortByDesc('score')
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Generate meals
        |--------------------------------------------------------------------------
        */

        $plan = $this->generator->generate(
            $foods,
            $targets,
            $user->daily_meals ?? 3
        );

        return [

            'targets' => $targets,

            'plan' => $plan
        ];
    }
}