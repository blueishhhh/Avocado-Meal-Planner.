<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginRegisterController;
use App\Http\Controllers\AIController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\ImageAnalysisController;
use Illuminate\Http\Request;
/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::post('/register', [
    LoginRegisterController::class,
    'register'
]);

Route::post('/login', [
    LoginRegisterController::class,
    'login'
]);



/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

Route::get('/user', function (Request $request) {
    return $request->user();
});
    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [
        LoginRegisterController::class,
        'logout'
    ]);



    /*
    |--------------------------------------------------------------------------
    | AI
    |--------------------------------------------------------------------------
    */

    
    Route::post('/plan/generate', [
    AIController::class,
    'generateWeekPlan'
]);


    /*
    |--------------------------------------------------------------------------
    | Onboarding
    |--------------------------------------------------------------------------
    */


    // Personal information

    Route::post('/personal', [
        LoginRegisterController::class,
        'savePersonal'
    ]);


    // Lifestyle

    Route::post('/lifestyle', [
        LoginRegisterController::class,
        'saveLifestyle'
    ]);


    // Health

    Route::post('/health', [
        LoginRegisterController::class,
        'saveHealth'
    ]);


    // Goal

    Route::post('/goal', [
        LoginRegisterController::class,
        'saveGoal'
    ]);



    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [
        LoginRegisterController::class,
        'profile'
    ]);


    Route::put('/profile', [
        LoginRegisterController::class,
        'updateProfile'
    ]);




    /*
    |--------------------------------------------------------------------------
    | Nutrition Plan
    |--------------------------------------------------------------------------
    */

    Route::get('/progress', [
        ProgressController::class,
        'index'
    ]);

    Route::get('/progress/weight', [
        ProgressController::class,
        'weightHistory'
    ]);

    Route::post('/progress/updateWeight', [
        ProgressController::class,
        'updateWeight'
    ]);

    
    

    Route::get('/foods', [
    PlanController::class,
    'foods'
]);

    Route::get('/foods/{foodId}', [
        PlanController::class,
        'showFood'
    ]);
    Route::get('/plan', [
        PlanController::class,
        'index'
    ]);


    Route::post('/plan/goals', [
        PlanController::class,
        'saveGoals'
    ]);


    Route::post('/plan/Food', [
        PlanController::class,
        'addFood'
    ]);


    Route::delete('/plan/meal/{id}', [
        PlanController::class,
        'deleteMeal'
    ]);


    Route::get('/plan/weekly', [
        PlanController::class,
        'weeklyPlan'
    ]);




    /*
    |--------------------------------------------------------------------------
    | Today Dashboard
    |--------------------------------------------------------------------------
    */


    Route::get('/today', [
        TodayController::class,
        'index'
    ]);


    Route::post('/today/meal', [
        TodayController::class,
        'logMeal'
    ]);


    Route::post('/today/water', [
        TodayController::class,
        'updateWater'
    ]);






   
Route::post('/analyze-image', [
    ImageAnalysisController::class,
    'analyze'
]);

}

);