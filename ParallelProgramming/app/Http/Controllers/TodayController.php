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

class TodayController extends Controller
{
    /**
     * Dashboard data for Today page
     */
    public function index()
{
    $user = Auth::user();

    return response()->json([
        'status' => true,
        'data' => [
            'user' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'age' => $user->age,
                'gender' => $user->gender,
                'height' => $user->height,
                'weight' => $user->weight,
                'goal' => $user->goal,
                'diet_preferences' => $user->diet_preferences,
                'daily_meals' => $user->daily_meals,
                'daily_water' => $user->daily_water,
                'allergies' => $user->allergies,
            ],

            'calories' => [
                'consumed' => 0,
                'goal' => 0,
                'remaining' => 0,
            ],

            'macros' => [
                'carbs' => [
                    'current' => 0,
                    'goal' => 0,
                ],
                'fat' => [
                    'current' => 0,
                    'goal' => 0,
                ],
                'protein' => [
                    'current' => 0,
                    'goal' => 0,
                ],
            ],

            'diary' => [
                'breakfast' => [],
                'lunch' => [],
                'dinner' => [],
                'snacks' => [],
            ],

            'healthy_habits' => [
                'water' => 0,
                'exercise' => 0,
                'steps' => 0,
            ],

            'weight' => $user->weight,

            'notes' => [],
        ]
    ]);
}
    /**
     * Log food
     */
    public function logMeal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'meal' => 'required|in:breakfast,lunch,dinner,snacks',
            'food_name' => 'required|string|max:255',
            'serving' => 'required|string|max:100',
            'calories' => 'required|numeric|min:0',
            'carbs' => 'nullable|numeric|min:0',
            'fat' => 'nullable|numeric|min:0',
            'protein' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ],422);
        }

        $meal = Meal::create([
            'user_id' => Auth::id(),
            'meal_type' => $request->meal,
            'food_name' => $request->food_name,
            'serving' => $request->serving,
            'calories' => $request->calories,
            'protein' => $request->protein ?? 0,
            'carbs' => $request->carbs ?? 0,
            'fat' => $request->fat ?? 0,
            'meal_date' => today(),
        ]);

        return response()->json([
            'status' => true,
            'message' => ucfirst($request->meal).' logged successfully.',
            'data' => $meal
        ]);
        
    }

    /**
     * Update water intake
     */
    public function updateWater(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'water' => 'required|numeric|min:0'
        ]);

        if($validator->fails()){
            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);
        }

        $water = WaterLog::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'log_date' => today()
            ],
            [
                'amount' => $request->water
            ]
        );

        

        return response()->json([
            'status'=>true,
            'message'=>'Water updated.',
            'water'=>$request->water
        ]);
    }

    /**
     * Update exercise
     */
    public function updateExercise(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'exercise' => 'required|string|max:255',
            'duration' => 'required|numeric|min:1',
            'calories_burned' => 'nullable|numeric|min:0'
        ]);

        if($validator->fails()){
            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);
        }

        $exercise = ExerciseLog::create([
            'user_id' => Auth::id(),
            'exercise' => $request->exercise,
            'duration' => $request->duration,
            'calories_burned' => $request->calories_burned ?? 0,
            'log_date' => today()
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Exercise saved.',
            'data' => $exercise
        ]);

        
    }

    /**
     * Update steps
     */
    public function updateSteps(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'steps'=>'required|integer|min:0'
        ]);

        if($validator->fails()){
            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);
        }

        $steps = StepLog::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'log_date' => today()
            ],
            [
                'steps' => $request->steps
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Steps updated.',
            'data' => $steps
        ]);

        
    }

    /**
     * Update weight
     */
    public function updateWeight(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'weight'=>'required|numeric|min:1'
        ]);

        if($validator->fails()){
            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);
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
            'message' => 'Weight updated.',
            'weight' => $request->weight
        ]);

        
    }

    /**
     * Add note
     */
    public function addNote(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'note'=>'required|string|max:500'
        ]);

        if($validator->fails()){
            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);
        }

        // TODO Save note

        return response()->json([
            'status'=>true,
            'message'=>'Note added.',
            'note'=>$request->note
        ]);
    }
}