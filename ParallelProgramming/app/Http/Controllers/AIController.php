<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\Meal;
use App\Models\WaterLog;
use App\Models\ExerciseLog;
use App\Models\StepLog;
use App\Models\WeightLog;
use App\Models\Note;
use App\Models\NutritionGoal;
use App\Models\Setting;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Food;
use App\Models\PlannedMeal;
use Carbon\Carbon;
use Illuminate\Http\Request;
class AIController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Generate Weekly Meal Plan
    |--------------------------------------------------------------------------
    |
    | All meal-generation rules are handled here.
    |
    */

    public function generateWeekPlan(Request $request)
{
    $user = Auth::user();

    if (!$user) {
        return response()->json([
            'message' => 'Unauthenticated.'
        ], 401);
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Calculate calories
    |--------------------------------------------------------------------------
    */

    $calorieData = $this->calculateDailyCalories($user);

    $dailyCalories = $calorieData['daily_calories'];
    $maintenanceCalories = $calorieData['maintenance_calories'];
    $safetyWarning = $calorieData['safety_warning'];


    /*
    |--------------------------------------------------------------------------
    | 2. Calculate macros
    |--------------------------------------------------------------------------
    */

    $macros = $this->calculateMacros(
        $user->goal,
        $dailyCalories
    );


    /*
    |--------------------------------------------------------------------------
    | 3. Water
    |--------------------------------------------------------------------------
    */

    $water = $this->calculateWater(
        $user->weight
    );


    /*
    |--------------------------------------------------------------------------
    | 4. Meal calorie targets
    |--------------------------------------------------------------------------
    */

    $mealTargets = $this->calculateMealTargets(
        $dailyCalories
    );


    /*
    |--------------------------------------------------------------------------
    | 5. Get allowed foods
    |--------------------------------------------------------------------------
    */

    $allowedFoods = $this->getAllowedFoods($user);

    if ($allowedFoods->isEmpty()) {

        return response()->json([
            'message' => 'No suitable foods were found for this user.',
            'daily_calories' => $dailyCalories,
            'water_liters' => $water
        ], 422);
    }


    /*
    |--------------------------------------------------------------------------
    | 6. Delete existing plan for this week
    |--------------------------------------------------------------------------
    */

    $weekStart = Carbon::now()->startOfWeek();

    $weekEnd = Carbon::now()->endOfWeek();

    PlannedMeal::where('user_id', $user->id)
        ->whereBetween('planned_date', [
            $weekStart->toDateString(),
            $weekEnd->toDateString()
        ])
        ->delete();


    /*
    |--------------------------------------------------------------------------
    | 7. Generate week
    |--------------------------------------------------------------------------
    */

    $weeklyPlan = [];
    $lateNight = Carbon::now()->hour >= 21;
    /*
    | Foods already used during this week.
    */

    $usedFoodIds = [];


    /*
    |--------------------------------------------------------------------------
    | 8. Generate 7 days
    |--------------------------------------------------------------------------
    */

    for ($day = 0; $day < 7; $day++) {

        $date = $weekStart->copy()->addDays($day);


        /*
        |--------------------------------------------------------------------------
        | BREAKFAST
        |--------------------------------------------------------------------------
        */

        $breakfast = $this->selectMeal(
    $allowedFoods,
    'breakfast',
    $mealTargets['breakfast'],
    $usedFoodIds,
    null,
    false
);

foreach ($breakfast as $item) {
    $usedFoodIds[] = $item['food']->food_id;
}


        /*
        |--------------------------------------------------------------------------
        | LUNCH
        |--------------------------------------------------------------------------
        */

        $lunch = $this->selectMeal(
    $allowedFoods,
    'lunch',
    $mealTargets['lunch'],
    $usedFoodIds,
    null,
    false
);

foreach ($lunch as $item) {
    $usedFoodIds[] = $item['food']->food_id;
}


        /*
        |--------------------------------------------------------------------------
        | Find lunch protein
        |--------------------------------------------------------------------------
        */

        $lunchProtein = null;

if (!empty($lunch)) {

    /*
    | Use the first/main food as the lunch protein source.
    */

    $lunchProtein = $this->getProteinSource(
        $lunch[0]['food']
    );
}


        /*
        |--------------------------------------------------------------------------
        | DINNER
        |--------------------------------------------------------------------------
        */

        $dinner = $this->selectMeal(
    $allowedFoods,
    'dinner',
    $mealTargets['dinner'],
    $usedFoodIds,
    $lunchProtein,
    $lateNight
);

foreach ($dinner as $item) {
    $usedFoodIds[] = $item['food']->food_id;
}


        /*
        |--------------------------------------------------------------------------
        | SNACK
        |--------------------------------------------------------------------------
        */

        $snack = $this->selectMeal(
    $allowedFoods,
    'snack',
    $mealTargets['snack'],
    $usedFoodIds,
    null,
    false
);

foreach ($snack as $item) {
    $usedFoodIds[] = $item['food']->food_id;
}


        /*
        |--------------------------------------------------------------------------
        | Save foods
        |--------------------------------------------------------------------------
        */

        $dayMeals = [];


        /*
        | Breakfast
        */

        foreach ($breakfast as $item) {

    $dayMeals[] = $this->saveMeal(
        $user,
        $item['food'],
        'breakfast',
        $date,
        $mealTargets['breakfast'],
        $item['serving']
    );
}


        /*
        | Lunch
        */

        foreach ($lunch as $item) {

    $dayMeals[] = $this->saveMeal(
        $user,
        $item['food'],
        'lunch',
        $date,
        $mealTargets['lunch'],
        $item['serving']
    );
}


        /*
        | Dinner
        */

        foreach ($dinner as $item) {

    $dayMeals[] = $this->saveMeal(
        $user,
        $item['food'],
        'dinner',
        $date,
        $mealTargets['dinner'],
        $item['serving']
    );
}


        /*
        | Snack
        */

        foreach ($snack as $item) {

    $dayMeals[] = $this->saveMeal(
        $user,
        $item['food'],
        'snack',
        $date,
        $mealTargets['snack'],
        $item['serving']
    );
}


        /*
        |--------------------------------------------------------------------------
        | Add day to weekly plan
        |--------------------------------------------------------------------------
        */

        $weeklyPlan[] = [

            'date' => $date->toDateString(),

            'meals' => $dayMeals

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | 9. Return
    |--------------------------------------------------------------------------
    */

    return response()->json([

        'message' =>
            'Weekly meal plan generated successfully.',

        'user' => [

            'id' => $user->id,

            'name' =>
                $user->first_name .
                ' ' .
                $user->last_name,

            'goal' => $user->goal,

            'weight' => $user->weight,

            'height' => $user->height,

            'age' => $user->age

        ],

        'nutrition' => [

            'maintenance_calories' =>
                round($maintenanceCalories),

            'daily_calories' =>
                round($dailyCalories),

            'water_liters' =>
                round($water, 2),

            'macros' => $macros,

            'meal_targets' => $mealTargets,

            'safety_warning' => $safetyWarning,

            'late_night_rule' =>
                Carbon::now()->hour >= 21
                    ? 'A light dinner was prioritized because it is after 9 PM.'
                    : null
        ],

        'week' => $weeklyPlan

    ]);
}


    /*
    |--------------------------------------------------------------------------
    | Calculate Daily Calories
    |--------------------------------------------------------------------------
    */

    private function calculateDailyCalories($user)
    {
        $weight = (float) $user->weight;
        $height = (float) $user->height;
        $age = (int) $user->age;

        /*
        |--------------------------------------------------------------------------
        | Mifflin-St Jeor
        |--------------------------------------------------------------------------
        */

        if (strtolower($user->gender) === 'male') {

            $bmr =
                (10 * $weight) +
                (6.25 * $height) -
                (5 * $age) +
                5;

        } else {

            $bmr =
                (10 * $weight) +
                (6.25 * $height) -
                (5 * $age) -
                161;
        }

        /*
        |--------------------------------------------------------------------------
        | Activity factor
        |--------------------------------------------------------------------------
        */

        $maintenance = $bmr * 1.4;

        /*
        |--------------------------------------------------------------------------
        | Apply goal
        |--------------------------------------------------------------------------
        */

        $goal = strtolower(trim($user->goal ?? ''));

        if (
            $goal === 'lose weight' ||
            $goal === 'weight loss' ||
            $goal === 'خسارة وزن' ||
            $goal === 'خسارة الوزن'
        ) {

            // Rule 1
            $dailyCalories = $maintenance - 500;

        } elseif (
            $goal === 'gain weight' ||
            $goal === 'weight gain' ||
            $goal === 'زيادة وزن' ||
            $goal === 'زيادة الوزن'
        ) {

            // Rule 2
            $dailyCalories = $maintenance + 500;

        } else {

            /*
            | Muscle gain or maintenance
            */

            $dailyCalories = $maintenance;
        }

        /*
        |--------------------------------------------------------------------------
        | Rule 13
        |--------------------------------------------------------------------------
        */

        $safetyWarning = false;

        if ($dailyCalories < 1200) {

            $dailyCalories = 1200;

            $safetyWarning = true;
        }

        return [
            'bmr' => $bmr,
            'maintenance_calories' => $maintenance,
            'daily_calories' => $dailyCalories,
            'safety_warning' => $safetyWarning
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Calculate Macros
    |--------------------------------------------------------------------------
    */

    private function calculateMacros($goal, $calories)
    {
        $goal = strtolower(trim($goal ?? ''));

        /*
        |--------------------------------------------------------------------------
        | Rule 3
        |--------------------------------------------------------------------------
        |
        | Muscle gain:
        | Protein = 35%
        | Carbs   = 45%
        | Fat     = 20%
        |
        */

        if (
            $goal === 'muscle gain' ||
            $goal === 'muscle_gain' ||
            $goal === 'بناء عضلات' ||
            $goal === 'بناء العضلات'
        ) {

            $proteinPercent = 0.35;
            $carbsPercent = 0.45;
            $fatPercent = 0.20;

        } else {

            /*
            | Default distribution
            */

            $proteinPercent = 0.25;
            $carbsPercent = 0.50;
            $fatPercent = 0.25;
        }

        $proteinCalories = $calories * $proteinPercent;
        $carbsCalories = $calories * $carbsPercent;
        $fatCalories = $calories * $fatPercent;

        return [
            'protein_g' => round($proteinCalories / 4, 2),
            'carbs_g' => round($carbsCalories / 4, 2),
            'fat_g' => round($fatCalories / 9, 2),

            'protein_percent' => $proteinPercent * 100,
            'carbs_percent' => $carbsPercent * 100,
            'fat_percent' => $fatPercent * 100
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Calculate Water
    |--------------------------------------------------------------------------
    |
    | Rule 14:
    |
    | weight × 0.035
    |
    */

    private function calculateWater($weight)
    {
        return (float) $weight * 0.035;
    }


    /*
    |--------------------------------------------------------------------------
    | Calculate Meal Calorie Targets
    |--------------------------------------------------------------------------
    |
    | Rule 8  = Breakfast 25%
    | Rule 9  = Lunch     35%
    | Rule 10 = Dinner    25%
    | Rule 11 = Snack     15%
    |
    */

    private function calculateMealTargets($dailyCalories)
    {
        return [

            'breakfast' => round($dailyCalories * 0.25),

            'lunch' => round($dailyCalories * 0.35),

            'dinner' => round($dailyCalories * 0.25),

            'snack' => round($dailyCalories * 0.15)

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Get Allowed Foods
    |--------------------------------------------------------------------------
    */

    private function getAllowedFoods($user)
{
    $query = Food::with('image');

    /*
    |--------------------------------------------------------------------------
    | DIET PREFERENCES
    |--------------------------------------------------------------------------
    */

    $preferences = $user->diet_preferences ?? [];

    if (is_string($preferences)) {

        $decoded = json_decode($preferences, true);

        if (is_array($decoded)) {
            $preferences = $decoded;
        } else {
            $preferences = [$preferences];
        }
    }

    $preferences = array_map(
        fn($value) => strtolower(trim($value)),
        $preferences
    );

    /*
    |--------------------------------------------------------------------------
    | Vegetarian
    |--------------------------------------------------------------------------
    */

    if (
        in_array('vegetarian', $preferences) ||
        in_array('نباتي', $preferences)
    ) {
        $query->where('vegetarian', true);
    }

    /*
    |--------------------------------------------------------------------------
    | Vegan
    |--------------------------------------------------------------------------
    */

    if (
        in_array('vegan', $preferences) ||
        in_array('نباتي صرف', $preferences)
    ) {
        $query->where('vegan', true);
    }

    /*
    |--------------------------------------------------------------------------
    | ALLERGIES
    |--------------------------------------------------------------------------
    */

    $allergies = $user->allergies ?? [];

    /*
    | Your saveHealth() stores allergies as a STRING.
    |
    | Example:
    | "Beans"
    |
    | So convert it into an array.
    */

    if (is_string($allergies)) {

        $decoded = json_decode($allergies, true);

        if (is_array($decoded)) {
            $allergies = $decoded;
        } else {

            /*
            | Support:
            | "Beans"
            | "Beans, Milk, Nuts"
            */

            $allergies = preg_split(
                '/[,;]+/',
                $allergies
            );
        }
    }

    $allergies = array_map(
        fn($value) => strtolower(trim($value)),
        $allergies
    );

    /*
    |--------------------------------------------------------------------------
    | REMOVE FOODS CONTAINING ALLERGENS
    |--------------------------------------------------------------------------
    */

    foreach ($allergies as $allergy) {

        /*
        |--------------------------------------------------------------------------
        | Beans
        |--------------------------------------------------------------------------
        |
        | There isn't currently a contains_beans column in foods.
        |
        | Therefore search food_name, ingredients and food_category.
        |
        */

        if (
            in_array($allergy, [
                'beans',
                'bean',
                'فاصوليا',
                'الفاصوليا'
            ])
        ) {

            $query->where(function ($q) {

                $q->where(function ($q) {

                    $q->whereNull('food_name')
                        ->orWhere(
                            'food_name',
                            'not like',
                            '%bean%'
                        )
                        ->where(
                            'food_name',
                            'not like',
                            '%beans%'
                        );

                })
                ->where(function ($q) {

                    $q->whereNull('ingredients')
                        ->orWhere(
                            'ingredients',
                            'not like',
                            '%bean%'
                        )
                        ->where(
                            'ingredients',
                            'not like',
                            '%beans%'
                        );

                })
                ->where(function ($q) {

                    $q->whereNull('food_category')
                        ->orWhere(
                            'food_category',
                            'not like',
                            '%bean%'
                        )
                        ->where(
                            'food_category',
                            'not like',
                            '%beans%'
                        );

                });

            });

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | Lactose / Dairy
        |--------------------------------------------------------------------------
        */

        if (
            in_array($allergy, [
                'lactose',
                'lactose intolerance',
                'dairy',
                'milk',
                'حساسية لاكتوز',
                'حليب',
                'ألبان'
            ])
        ) {

            $query->where(
                'contains_dairy',
                false
            );

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | Gluten
        |--------------------------------------------------------------------------
        */

        if (
            in_array($allergy, [
                'gluten',
                'gluten intolerance',
                'حساسية جلوتين'
            ])
        ) {

            $query->where(
                'contains_gluten',
                false
            );

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | Nuts
        |--------------------------------------------------------------------------
        */

        if (
            in_array($allergy, [
                'nuts',
                'nut',
                'nut allergy',
                'المكسرات',
                'مكسرات'
            ])
        ) {

            $query->where(
                'contains_nuts',
                false
            );

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | Soy
        |--------------------------------------------------------------------------
        */

        if (
            in_array($allergy, [
                'soy',
                'soy allergy',
                'الصويا'
            ])
        ) {

            $query->where(
                'contains_soy',
                false
            );

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | Seafood
        |--------------------------------------------------------------------------
        */

        if (
            in_array($allergy, [
                'seafood',
                'shellfish',
                'سمك',
                'مأكولات بحرية'
            ])
        ) {

            $query->where(
                'contains_seafood',
                false
            );

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | Eggs
        |--------------------------------------------------------------------------
        */

        if (
            in_array($allergy, [
                'egg',
                'eggs',
                'egg allergy',
                'بيض'
            ])
        ) {

            $query->where(
                'contains_eggs',
                false
            );

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | Generic allergy
        |--------------------------------------------------------------------------
        |
        | If there is no dedicated database boolean column,
        | search the food information and exclude matches.
        |
        */

        $query->where(function ($q) use ($allergy) {

            $q->where(function ($q) use ($allergy) {

                $q->whereNull('food_name')
                    ->orWhere(
                        'food_name',
                        'not like',
                        '%' . $allergy . '%'
                    );

            })
            ->where(function ($q) use ($allergy) {

                $q->whereNull('ingredients')
                    ->orWhere(
                        'ingredients',
                        'not like',
                        '%' . $allergy . '%'
                    );

            })
            ->where(function ($q) use ($allergy) {

                $q->whereNull('food_category')
                    ->orWhere(
                        'food_category',
                        'not like',
                        '%' . $allergy . '%'
                    );

            });

        });
    }

    /*
    |--------------------------------------------------------------------------
    | DISLIKED INGREDIENTS FROM DIET PREFERENCES
    |--------------------------------------------------------------------------
    */

    $specialPreferences = [
        'vegetarian',
        'vegan',
        'نباتي',
        'نباتي صرف'
    ];

    foreach ($preferences as $preference) {

        if (!in_array($preference, $specialPreferences)) {

            $query->where(function ($q) use ($preference) {

                $q->whereNull('ingredients')
                    ->orWhere(
                        'ingredients',
                        'not like',
                        '%' . $preference . '%'
                    );

            });
        }
    }

    return $query->get();
}

    /*
    |--------------------------------------------------------------------------
    | Select Meal
    |--------------------------------------------------------------------------
    */
private function selectMeal(
    $allowedFoods,
    $mealType,
    $targetCalories,
    $usedFoodIds = [],
    $excludedProtein = null,
    $lateNight = false
) {
    /*
    |--------------------------------------------------------------------------
    | Get foods suitable for this meal type
    |--------------------------------------------------------------------------
    */

    $foods = $allowedFoods->filter(function ($food) use ($mealType) {

        return (bool) $food->{$mealType}
            && (float) $food->calories > 0;
    });

    /*
    |--------------------------------------------------------------------------
    | Remove foods already used this week
    |--------------------------------------------------------------------------
    */

    if (!empty($usedFoodIds)) {

        $unusedFoods = $foods->filter(function ($food) use ($usedFoodIds) {

            return !in_array($food->food_id, $usedFoodIds);
        });

        /*
        | Only use unused foods if there are enough.
        | If the database is small, allow repetition.
        */

        if ($unusedFoods->isNotEmpty()) {
            $foods = $unusedFoods;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Lunch/Dinner protein rule
    |--------------------------------------------------------------------------
    */

    if ($excludedProtein) {

        $differentProteinFoods = $foods->filter(function ($food) use ($excludedProtein) {

            return $this->getProteinSource($food) !== $excludedProtein;
        });

        if ($differentProteinFoods->isNotEmpty()) {
            $foods = $differentProteinFoods;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Late night rule
    |--------------------------------------------------------------------------
    */

    if ($lateNight) {

        $lightFoods = $foods->filter(function ($food) {

            return (bool) $food->low_calorie;
        });

        if ($lightFoods->isNotEmpty()) {
            $foods = $lightFoods;
        }
    }

    if ($foods->isEmpty()) {
        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | Build multiple foods until calorie target is reached
    |--------------------------------------------------------------------------
    */

    $selectedFoods = [];

    $remainingCalories = (float) $targetCalories;

    /*
    | Maximum number of different foods in one meal.
    | Change this to 2, 3, 4, etc.
    */

    $maxFoods = 3;

    for ($i = 0; $i < $maxFoods; $i++) {

        if ($remainingCalories <= 1) {
            break;
        }

        /*
        |----------------------------------------------------------------------
        | Find the food closest to the remaining calories
        |----------------------------------------------------------------------
        */

        $food = $foods
            ->sortBy(function ($food) use ($remainingCalories) {

                return abs(
                    (float) $food->calories - $remainingCalories
                );

            })
            ->first();

        if (!$food) {
            break;
        }

        $foodCalories = (float) $food->calories;

        if ($foodCalories <= 0) {
            break;
        }

        /*
        |--------------------------------------------------------------------------
        | Calculate serving required
        |--------------------------------------------------------------------------
        */

        $serving = $remainingCalories / $foodCalories;

        /*
        | Don't allow absurd serving sizes.
        */

        $serving = max(
            0.25,
            min($serving, 4)
        );

        /*
        |--------------------------------------------------------------------------
        | Calculate actual calories
        |--------------------------------------------------------------------------
        */

        $actualCalories = $foodCalories * $serving;

        /*
        |--------------------------------------------------------------------------
        | If this food would exceed the remaining calories,
        | reduce its serving.
        |--------------------------------------------------------------------------
        */

        if ($actualCalories > $remainingCalories) {

            $serving =
                $remainingCalories / $foodCalories;

            $actualCalories =
                $foodCalories * $serving;
        }

        $selectedFoods[] = [
            'food' => $food,
            'serving' => $serving,
            'calories' => $actualCalories
        ];

        /*
        |--------------------------------------------------------------------------
        | Update remaining calories
        |--------------------------------------------------------------------------
        */

        $remainingCalories -= $actualCalories;

        /*
        |--------------------------------------------------------------------------
        | Don't select the exact same food twice
        | in the same meal.
        |--------------------------------------------------------------------------
        */

        $foods = $foods->reject(function ($candidate) use ($food) {

            return $candidate->food_id == $food->food_id;
        });
    }

    return $selectedFoods;
}
    private function getProteinSource($food)
    {
        $name = strtolower(
            ($food->food_name ?? '') . ' ' .
            ($food->ingredients ?? '') . ' ' .
            ($food->food_category ?? '')
        );

        /*
        |--------------------------------------------------------------------------
        | Chicken
        |--------------------------------------------------------------------------
        */

        if (
            str_contains($name, 'chicken') ||
            str_contains($name, 'دجاج')
        ) {
            return 'chicken';
        }

        /*
        |--------------------------------------------------------------------------
        | Beef
        |--------------------------------------------------------------------------
        */

        if (
            str_contains($name, 'beef') ||
            str_contains($name, 'steak') ||
            str_contains($name, 'لحم')
        ) {
            return 'beef';
        }

        /*
        |--------------------------------------------------------------------------
        | Fish
        |--------------------------------------------------------------------------
        */

        if (
            str_contains($name, 'fish') ||
            str_contains($name, 'salmon') ||
            str_contains($name, 'tuna') ||
            str_contains($name, 'سمك')
        ) {
            return 'fish';
        }

        /*
        |--------------------------------------------------------------------------
        | Eggs
        |--------------------------------------------------------------------------
        */

        if (
            (bool) $food->contains_eggs ||
            str_contains($name, 'egg') ||
            str_contains($name, 'بيض')
        ) {
            return 'eggs';
        }

        /*
        |--------------------------------------------------------------------------
        | Seafood
        |--------------------------------------------------------------------------
        */

        if (
            (bool) $food->contains_seafood ||
            str_contains($name, 'shrimp') ||
            str_contains($name, 'prawn') ||
            str_contains($name, 'seafood')
        ) {
            return 'seafood';
        }

        /*
        |--------------------------------------------------------------------------
        | Soy
        |--------------------------------------------------------------------------
        */

        if (
            (bool) $food->contains_soy ||
            str_contains($name, 'soy') ||
            str_contains($name, 'tofu')
        ) {
            return 'soy';
        }

        /*
        |--------------------------------------------------------------------------
        | Legumes
        |--------------------------------------------------------------------------
        */

        if (
            str_contains($name, 'bean') ||
            str_contains($name, 'lentil') ||
            str_contains($name, 'chickpea') ||
            str_contains($name, 'عدس') ||
            str_contains($name, 'حمص') ||
            str_contains($name, 'فاصوليا')
        ) {
            return 'legumes';
        }

        /*
        |--------------------------------------------------------------------------
        | Dairy
        |--------------------------------------------------------------------------
        */

        if (
            (bool) $food->contains_dairy ||
            str_contains($name, 'milk') ||
            str_contains($name, 'cheese') ||
            str_contains($name, 'yogurt')
        ) {
            return 'dairy';
        }

        /*
        |--------------------------------------------------------------------------
        | Nuts
        |--------------------------------------------------------------------------
        */

        if (
            (bool) $food->contains_nuts ||
            str_contains($name, 'almond') ||
            str_contains($name, 'peanut') ||
            str_contains($name, 'walnut')
        ) {
            return 'nuts';
        }

        return 'other';
    }


    /*
    |--------------------------------------------------------------------------
    | Save Planned Meal
    |--------------------------------------------------------------------------
    */

    private function saveMeal(
    $user,
    $food,
    $mealType,
    $date,
    $targetCalories,
    $servingMultiplier
) {

   


    /*
    |--------------------------------------------------------------------------
    | Calculate this food's share
    |--------------------------------------------------------------------------
    |
    | Example:
    |
    | Target = 500
    |
    | Food A = 200
    | Food B = 150
    | Food C = 140
    |
    | Total = 490
    |
    | Food A gets:
    | 500 / 490 = 1.02 servings
    |
    |--------------------------------------------------------------------------
    */

    


    


    /*
    |--------------------------------------------------------------------------
    | Keep serving size reasonable
    |--------------------------------------------------------------------------
    */

    $servingMultiplier = max(
        0.25,
        min($servingMultiplier, 4)
    );


    /*
    |--------------------------------------------------------------------------
    | Save relationship
    |--------------------------------------------------------------------------
    */

    $plannedMeal = PlannedMeal::create([

        'user_id' => $user->id,

        'food_id' => $food->food_id,

        'meal_type' => $mealType,

        'planned_date' => $date->toDateString(),

    ]);


    /*
    |--------------------------------------------------------------------------
    | Return nutrition
    |--------------------------------------------------------------------------
    */

    return [

        'id' => $plannedMeal->id,

        'image' => $food->image
            ? 'http://127.0.0.1:9000/storage' . $food->image->image_path
            : null,
        'meal_type' => $mealType,

        'food_id' => $food->food_id,

        'food_name' => $food->food_name,

        'serving' => round(
            $servingMultiplier,
            2
        ),

        'calories' => round(
            $food->calories * $servingMultiplier,
            2
        ),

        'protein' => round(
            $food->protein_g * $servingMultiplier,
            2
        ),

        'carbs' => round(
            $food->carbs_g * $servingMultiplier,
            2
        ),

        'fat' => round(
            $food->fat_g * $servingMultiplier,
            2
        ),

        'target_calories' => $targetCalories,

        'planned_date' =>
            $date->toDateString(),

    ];
}
}