<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Symfony\Component\Process\Process;
use App\Models\NutritionGoal;
use Illuminate\Support\Facades\Storage;
class ImageAnalysisController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Analyze Food Image
    |--------------------------------------------------------------------------
    |
    | Flow:
    |
    | Postman / Flutter
    |       ↓
    | uploaded image
    |       ↓
    | Laravel
    |       ↓
    | Python analyze_image.py
    |       ↓
    | dish + ingredients + calories
    |       ↓
    | Check user's allergies
    |       ↓
    | Check meal calorie limit
    |       ↓
    | accepted / rejected
    |
    */

   public function analyze(Request $request)
{
    /*
    |--------------------------------------------------------------------------
    | 1. Get authenticated user
    |--------------------------------------------------------------------------
    */

    $user = Auth::user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated.'
        ], 401);
    }


    /*
    |--------------------------------------------------------------------------
    | 2. Validate request
    |--------------------------------------------------------------------------
    */

    $request->validate([
        'image' => [
            'required',
            'image',
            'mimes:jpg,jpeg,png,jfif,webp',
            'max:10240'
        ],

        'meal_type' => [
            'required',
            Rule::in([
                'breakfast',
                'lunch',
                'dinner',
                'snack'
            ])
        ]
    ]);


    /*
    |--------------------------------------------------------------------------
    | 3. Save uploaded image
    |--------------------------------------------------------------------------
    */

    $image = $request->file('image');

    $imagePath = $image->store(
        'image_analysis',
        'local'
    );

    $fullImagePath =
        Storage::disk('local')->path($imagePath);


    /*
    |--------------------------------------------------------------------------
    | 4. Python configuration
    |--------------------------------------------------------------------------
    |
    | THIS IS YOUR WORKING .venv
    |
    */

$pythonProject =
    'C:\\Users\\P14s\\School\\analyze\\analyze\\analyze';

$pythonExecutable =
    $pythonProject . '\\.venv\\Scripts\\python.exe';

$pythonScript =
    $pythonProject . '\\analyze_image.py';
    /*
    |--------------------------------------------------------------------------
    | 5. Verify Python executable
    |--------------------------------------------------------------------------
    */

    if (!file_exists($pythonExecutable)) {

        return response()->json([
            'success' => false,
            'message' => 'Python executable not found.',
            'python' => $pythonExecutable
        ], 500);
    }


    /*
    |--------------------------------------------------------------------------
    | 6. Verify Python script
    |--------------------------------------------------------------------------
    */

    if (!file_exists($pythonScript)) {

        return response()->json([
            'success' => false,
            'message' => 'Python analysis script not found.',
            'script' => $pythonScript
        ], 500);
    }


    /*
    |--------------------------------------------------------------------------
    | 7. Verify uploaded image
    |--------------------------------------------------------------------------
    */

    if (!file_exists($fullImagePath)) {

        return response()->json([
            'success' => false,
            'message' => 'Uploaded image could not be found.',
            'image' => $fullImagePath
        ], 500);
    }


    /*
    |--------------------------------------------------------------------------
    | 8. Run Python
    |--------------------------------------------------------------------------
    */

  $process = new Process([
    $pythonExecutable,
    '-X',
    'utf8',
    $pythonScript,
    $fullImagePath
]);

$process->setWorkingDirectory($pythonProject);

$process->setTimeout(180);

$process->run();

    /*
    |--------------------------------------------------------------------------
    | 9. Python failed
    |--------------------------------------------------------------------------
    */

    if (!$process->isSuccessful()) {

        return response()->json([
            'success' => false,
            'message' => 'Python analysis failed.',
            'exit_code' => $process->getExitCode(),
            'output' => $process->getOutput(),
            'error' => $process->getErrorOutput()
        ], 500);
    }


    /*
    |--------------------------------------------------------------------------
    | 10. Read Python output
    |--------------------------------------------------------------------------
    */

    $pythonOutput =
        trim($process->getOutput());


    /*
    |--------------------------------------------------------------------------
    | 11. Find JSON
    |--------------------------------------------------------------------------
    */

    $jsonStart =
        strpos($pythonOutput, '{');


    if ($jsonStart === false) {

        return response()->json([
            'success' => false,
            'message' => 'Python did not return valid JSON.',
            'python_output' => $pythonOutput
        ], 500);
    }


    /*
    |--------------------------------------------------------------------------
    | 12. Extract JSON
    |--------------------------------------------------------------------------
    */

    $json =
        substr(
            $pythonOutput,
            $jsonStart
        );


    $analysis =
        json_decode(
            $json,
            true
        );


    if (!is_array($analysis)) {

        return response()->json([
            'success' => false,
            'message' => 'Could not decode Python response.',
            'python_output' => $pythonOutput,
            'json_error' => json_last_error_msg()
        ], 500);
    }


    /*
    |--------------------------------------------------------------------------
    | 13. Python analysis failed
    |--------------------------------------------------------------------------
    */

    if (!($analysis['success'] ?? false)) {

        return response()->json([
            'success' => false,
            'accepted' => false,
            'message' => 'The image could not be analyzed.',
            'analysis' => $analysis
        ], 422);
    }


    /*
    |--------------------------------------------------------------------------
    | 14. Get detected food information
    |--------------------------------------------------------------------------
    */

    $dish =
        $analysis['dish'] ?? null;

    $confidence =
        (float) ($analysis['confidence'] ?? 0);

    $caloriesPer100g =
        (float) ($analysis['calories_per_100g'] ?? 0);

    $ingredients =
        strtolower(
            trim(
                $analysis['main_ingredients'] ?? ''
            )
        );


    /*
    |--------------------------------------------------------------------------
    | 15. Confidence check
    |--------------------------------------------------------------------------
    */

    if ($confidence < 50) {

        return response()->json([
            'success' => true,
            'accepted' => false,
            'reason' => 'low_confidence',
            'message' =>
                'The food could not be identified with enough confidence.',
            'dish' => $dish,
            'confidence' => round($confidence, 2),
            'ingredients' => $ingredients
        ], 422);
    }


    /*
    |--------------------------------------------------------------------------
    | 16. Get user allergies
    |--------------------------------------------------------------------------
    */

    $allergies =
        $this->getUserAllergies($user);


    /*
    |--------------------------------------------------------------------------
    | 17. Check allergies
    |--------------------------------------------------------------------------
    */

    $allergyFound =
        $this->findAllergy(
            $allergies,
            $ingredients
        );


    /*
    |--------------------------------------------------------------------------
    | 18. Get daily calorie goal
    |--------------------------------------------------------------------------
    */

    $nutritionGoal =
        NutritionGoal::where(
            'user_id',
            $user->id
        )->first();


    if ($nutritionGoal) {

        $dailyCalories =
            (float) $nutritionGoal->calories;

    } else {

        $calorieData =
            $this->calculateDailyCalories($user);

        $dailyCalories =
            $calorieData['daily_calories'];
    }


    /*
    |--------------------------------------------------------------------------
    | 19. Meal calorie target
    |--------------------------------------------------------------------------
    */

    $mealTargets =
        $this->calculateMealTargets(
            $dailyCalories
        );

    $mealType =
        $request->meal_type;

    $mealLimit =
        $mealTargets[$mealType];


    /*
    |--------------------------------------------------------------------------
    | 20. Calorie check
    |--------------------------------------------------------------------------
    |
    | Python gives calories per 100g.
    |
    */

    $calorieRejected =
        $caloriesPer100g > $mealLimit;


    /*
    |--------------------------------------------------------------------------
    | 21. Allergy rejection
    |--------------------------------------------------------------------------
    */

    if ($allergyFound !== null) {

        return response()->json([
            'success' => true,
            'accepted' => false,
            'reason' => 'allergy',
            'message' =>
                'This food is rejected because it contains an ingredient related to your allergy.',
            'dish' => $dish,
            'confidence' => round($confidence, 2),
            'allergy' => $allergyFound,
            'ingredients' => $ingredients,
            'calories_per_100g' => $caloriesPer100g,
            'meal_type' => $mealType,
            'meal_calorie_limit' => $mealLimit,
            'top_predictions' =>
                $analysis['top_predictions'] ?? []
        ], 422);
    }


    /*
    |--------------------------------------------------------------------------
    | 22. Calorie rejection
    |--------------------------------------------------------------------------
    */

    if ($calorieRejected) {

        return response()->json([
            'success' => true,
            'accepted' => false,
            'reason' => 'calories',
            'message' =>
                'This food exceeds the calorie limit for this meal.',
            'dish' => $dish,
            'confidence' => round($confidence, 2),
            'ingredients' => $ingredients,
            'calories_per_100g' => $caloriesPer100g,
            'meal_type' => $mealType,
            'meal_calorie_limit' => $mealLimit,
            'top_predictions' =>
                $analysis['top_predictions'] ?? []
        ], 422);
    }


    /*
    |--------------------------------------------------------------------------
    | 23. Food accepted
    |--------------------------------------------------------------------------
    */

    return response()->json([
        'success' => true,
        'accepted' => true,
        'message' => 'Food accepted.',
        'dish' => $dish,
        'confidence' => round($confidence, 2),
        'ingredients' => $ingredients,
        'calories_per_100g' => $caloriesPer100g,
        'meal_type' => $mealType,
        'meal_calorie_limit' => $mealLimit,
        'top_predictions' =>
            $analysis['top_predictions'] ?? []
    ]);
}
}