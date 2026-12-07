<?php

namespace App\Http\Controllers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\PlannedMeal;
use App\Models\Food;
use App\Models\NutritionGoal;
use Illuminate\Support\Facades\Validator;
class PlanController extends Controller
{





    public function index()
{
    $user = Auth::user();

    $goal = NutritionGoal::where(
        'user_id',
        $user->id
    )->first();

    return response()->json([
        'status' => true,

        'goal' => $goal,

        'user' => [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'gender' => $user->gender,
            'age' => $user->age,
            'height' => $user->height,
            'weight' => $user->weight,
            'goal' => $user->goal,
            'diet_preferences' => $user->diet_preferences,
            'allergies' => $user->allergies,
        ],
    ]);
}

public function saveGoals(Request $request)
{
    $validator = Validator::make($request->all(), [

        'calories' => 'required|numeric|min:1',

        'protein' => 'nullable|numeric|min:0',

        'carbs' => 'nullable|numeric|min:0',

        'fat' => 'nullable|numeric|min:0',

    ]);

    if ($validator->fails()) {

        return response()->json([
            'status' => false,
            'message' => 'Validation Error',
            'errors' => $validator->errors(),
        ], 422);
    }

    $goal = NutritionGoal::updateOrCreate(

        [
            'user_id' => Auth::id(),
        ],

        [
            'calories' => $request->calories,

            'protein' => $request->protein,

            'carbs' => $request->carbs,

            'fat' => $request->fat,
        ]
    );

    return response()->json([

        'status' => true,

        'message' => 'Nutrition goals saved successfully',

        'goal' => $goal,

    ]);
}


public function addFood(Request $request)
{
    $validator = Validator::make($request->all(), [

        'food_id' => 'required|exists:foods,food_id',

        'meal_type' => 'required|in:breakfast,lunch,dinner,snack',

        'planned_date' => 'required|date',

    ]);

    if ($validator->fails()) {

        return response()->json([
            'status' => false,
            'message' => 'Validation Error',
            'errors' => $validator->errors(),
        ], 422);
    }

    $food = Food::where(
        'food_id',
        $request->food_id
    )->first();

    if (!$food) {

        return response()->json([
            'status' => false,
            'message' => 'Food not found',
        ], 404);
    }

    $meal = PlannedMeal::create([

        'user_id' => Auth::id(),

        'food_id' => $food->food_id,

        'meal_type' => $request->meal_type,

        'planned_date' => $request->planned_date,

    ]);

    return response()->json([

        'status' => true,

        'message' => 'Food added successfully',

        'meal' => $meal->load('food'),

    ]);
}

public function deleteMeal($id)
{
    $meal = PlannedMeal::where(
        'user_id',
        Auth::id()
    )->find($id);

    if (!$meal) {

        return response()->json([
            'status' => false,
            'message' => 'Planned meal not found',
        ], 404);
    }

    $meal->delete();

    return response()->json([

        'status' => true,

        'message' => 'Meal removed successfully',

    ]);
}


    /*
    |--------------------------------------------------------------------------
    | Generate weekly meal plan
    |--------------------------------------------------------------------------
    */




    /*
    |--------------------------------------------------------------------------
    | Find suitable food
    |--------------------------------------------------------------------------
    */



    /*
    |--------------------------------------------------------------------------
    | Apply diet rules
    |--------------------------------------------------------------------------
    */


    /*
    |--------------------------------------------------------------------------
    | View weekly plan
    |--------------------------------------------------------------------------
    */

    public function weeklyPlan()
{
    $user = Auth::user();

    $startOfWeek = now()->startOfWeek();
    $endOfWeek = now()->endOfWeek();

    $meals = PlannedMeal::with('food.image')
        ->where('user_id', $user->id)
        ->whereBetween('planned_date', [
            $startOfWeek->toDateString(),
            $endOfWeek->toDateString()
        ])
        ->orderBy('planned_date')
        ->orderBy('meal_type')
        ->get();

    $week = [];

    for ($i = 0; $i < 7; $i++) {

        $date = $startOfWeek->copy()->addDays($i);

        $dayName = strtolower($date->format('l'));

        $dayMeals = $meals
            ->filter(function ($meal) use ($date) {

                return Carbon::parse($meal->planned_date)
                    ->isSameDay($date);

            })
            ->values()
            ->map(function ($meal) {

                $food = $meal->food;

                return [
                    'id' => $meal->id,

                    'meal_type' => $meal->meal_type,

                    'food_id' => $meal->food_id,

                    'food_name' => $food?->food_name,

                    'image' => $food->image
                        ? 'http://127.0.0.1:9000/storage' . $food->image->image_path
                        : null,

                    'serving' => $food?->serving_size,

                    'calories' => $food?->calories,

                    'protein' => $food?->protein_g,

                    'carbs' => $food?->carbs_g,

                    'fat' => $food?->fat_g,

                    'planned_date' => $meal->planned_date,
                ];
            });

        $week[$dayName] = $dayMeals;
    }

    return response()->json([
        'status' => true,
        'week' => $week
    ]);
}

    /*
    |--------------------------------------------------------------------------
    | Get one food
    |--------------------------------------------------------------------------
    |
    | This is useful for the "Add Food" screen.
    |
    */

    public function showFood($foodId)
    {
        $food = Food::with('image')
            ->where('food_id', $foodId)
            ->first();

        if (!$food) {

            return response()->json([

                'status' => false,

                'message' => 'Food not found'

            ], 404);
        }

        return response()->json([

            'status' => true,
            
            'food' => [

                'food_id' => $food->food_id,

                'food_name' => $food->food_name,
                'image' => $food->image
                    ? 'http://127.0.0.1:9000/storage' . $food->image->image_path
                    : null,
                'meal' => [

                    'breakfast' => $food->breakfast,

                    'lunch' => $food->lunch,

                    'dinner' => $food->dinner,

                    'snack' => $food->snack,

                ],

                'serving' => [

                    'size' => $food->serving_size,

                    'unit' => $food->serving_unit,

                    'household' =>
                        $food->household_serving,

                ],

                'nutrition' => [

                    'calories' => $food->calories,

                    'carbs' => $food->carbs_g,

                    'fat' => $food->fat_g,

                    'protein' => $food->protein_g,

                    'fiber' => $food->fiber_g,

                    'sugar' => $food->sugar_g,

                ],

                'allergens' => [

                    'dairy' => $food->contains_dairy,

                    'eggs' => $food->contains_eggs,

                    'gluten' => $food->contains_gluten,

                    'nuts' => $food->contains_nuts,

                    'soy' => $food->contains_soy,

                    'seafood' =>
                        $food->contains_seafood,

                ],

            ]

        ]);
    }


    public function foods(Request $request)
{
    $query = Food::with('image');

    // Search by food name
    if ($request->filled('search')) {
        $query->where(
            'food_name',
            'like',
            '%' . $request->search . '%'
        );
    }

    // Filter by meal type
    if ($request->filled('meal_type')) {

        $mealType = $request->meal_type;

        if (in_array($mealType, [
            'breakfast',
            'lunch',
            'dinner',
            'snack'
        ])) {
            $query->where($mealType, true);
        }
    }

    // Return foods
    $foods = $query
        ->orderBy('food_name')
        ->paginate(20);

    $foods->getCollection()->transform(function ($food) {

        return [
            'food_id' => $food->food_id,

            'food_name' => $food->food_name,

            'image' => $food->image
                ? 'http://127.0.0.1:9000/storage' . $food->image->image_path
                : null,

            'meal' => [
                'breakfast' => $food->breakfast,
                'lunch' => $food->lunch,
                'dinner' => $food->dinner,
                'snack' => $food->snack,
            ],

            'serving' => [
                'size' => $food->serving_size,
                'unit' => $food->serving_unit,
                'household' => $food->household_serving,
            ],

            'nutrition' => [
                'calories' => $food->calories,
                'carbs' => $food->carbs_g,
                'fat' => $food->fat_g,
                'protein' => $food->protein_g,
                'fiber' => $food->fiber_g,
                'sugar' => $food->sugar_g,
            ],
        ];
    });

    return response()->json([
        'status' => true,
        'foods' => $foods
    ]);
}
}







































