<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\Meal;
use App\Models\WaterLog;
use App\Models\ExerciseLog;
use App\Models\StepLog;
use App\Models\WeightLog;
use App\Models\Note;
use App\Models\NutritionGoal;
use App\Models\Setting;
use App\Models\PlannedMeal;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ProgressController extends Controller
{
    /**
     * Progress dashboard
     */
    public function index()
{
    $user = Auth::user();

    /*
    |--------------------------------------------------------------------------
    | Latest weight
    |--------------------------------------------------------------------------
    */

    $latestWeight = WeightLog::where(
        'user_id',
        $user->id
    )
    ->latest('log_date')
    ->first();

    /*
    |--------------------------------------------------------------------------
    | Last 90 days
    |--------------------------------------------------------------------------
    */

    $weightHistory = WeightLog::where(
        'user_id',
        $user->id
    )
    ->where(
        'log_date',
        '>=',
        now()->subDays(90)->toDateString()
    )
    ->orderBy('log_date')
    ->get([
        'log_date',
        'weight'
    ]);

    /*
    |--------------------------------------------------------------------------
    | Goal weight
    |--------------------------------------------------------------------------
    |
    | If you have a goal_weight column in nutrition_goals,
    | this will use it.
    |
    */

    $nutritionGoal = NutritionGoal::where(
        'user_id',
        $user->id
    )->first();

    $goalWeight = $nutritionGoal->goal_weight ?? null;

    /*
    |--------------------------------------------------------------------------
    | Current weight
    |--------------------------------------------------------------------------
    */

    $currentWeight =
        $latestWeight?->weight
        ?? $user->weight;

    return response()->json([

        'status' => true,

        'data' => [

            'current_weight' => $currentWeight,

            'goal_weight' => $goalWeight,

            'weight' => $weightHistory,

            'today' => [

                'calories' => 0,

                'protein' => 0,

                'carbs' => 0,

                'fat' => 0,

            ],

            'weekly' => [

                'calories' => [],

                'weight' => $weightHistory,

            ],

            'streak' => 0,

        ]

    ]);
}
    /**
     * Weight history
     */
    public function weightHistory()
{
    $data = WeightLog::where(
        'user_id',
        Auth::id()
    )
    ->orderBy('log_date')
    ->get([
        'log_date',
        'weight'
    ]);

    return response()->json([
        'status' => true,
        'data' => $data
    ]);
}

    /**
     * Calorie history
     */
    
    /**
     * Water history
     */
    public function waterHistory()
    {
        return response()->json([
            'status' => true,
            'data' => WaterLog::where('user_id', Auth::id())
                ->latest('log_date')
                ->get()
        ]);
    }

    /**
     * Steps history
     */
    public function stepsHistory()
    {
        return response()->json([
            'status' => true,
            'data' => StepLog::where('user_id', Auth::id())
                ->latest('log_date')
                ->get()
        ]);
    }

    /**
     * Exercise history
     */
    public function exerciseHistory()
    {
        return response()->json([
            'status' => true,
            'data' => ExerciseLog::where('user_id', Auth::id())
                ->latest('log_date')
                ->get()
        ]);
    }

    /**
     * Update weight manually
     */
    public function updateWeight(Request $request)
{
    $validator = Validator::make($request->all(), [
        'weight' => 'required|numeric|min:1'
    ]);

    if ($validator->fails()) {

        return response()->json([
            'status' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    WeightLog::create([
        'user_id' => Auth::id(),
        'weight' => $request->weight,
        'log_date' => today()
    ]);

    Auth::user()->update([
        'weight' => $request->weight
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Weight updated successfully.',
        'weight' => $request->weight
    ]);
}
}