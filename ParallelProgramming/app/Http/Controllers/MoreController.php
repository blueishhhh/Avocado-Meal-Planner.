<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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

class MoreController extends Controller
{
    /**
     * User profile
     */
    public function profile()
    {
        return response()->json([
            'status' => true,
            'user' => Auth::user()
        ]);
    }

    /**
     * Update profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'first_name' => 'sometimes|string|max:255',
            'last_name'  => 'sometimes|string|max:255',
            'email' => [
                'sometimes',
                'email',
                Rule::unique('users')->ignore($user->id)
            ],
            'gender'     => 'sometimes|string',
            'age'        => 'sometimes|integer|min:1',
            'height'     => 'sometimes|numeric|min:1',
            'weight'     => 'sometimes|numeric|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user->update(
            $request->only([
                'first_name',
                'last_name',
                'email',
                'gender',
                'age',
                'height',
                'weight',
                'goal_weight',
                'goal',
                'allergies',
                'diet_preferences',
                'daily_meals'
            ])
        );

        return response()->json([
            'status' => true,
            'message' => 'Profile updated successfully.',
            'user' => $user->fresh()
        ]);

        
    }

    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Current password is incorrect.'
            ], 400);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Password changed successfully.'
        ]);
    }

    /**
     * App settings
     */
    public function settings()
    {
        $settings = Setting::firstOrCreate(
            ['user_id' => Auth::id()],
            [
                'notifications' => true,
                'dark_mode' => false,
                'language' => 'English',
                'units' => 'Metric'
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $settings
        ]);
    }

    /**
     * Update settings
     */
    public function updateSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'notifications' => 'sometimes|boolean',
            'dark_mode' => 'sometimes|boolean',
            'language' => 'sometimes|string',
            'units' => 'sometimes|in:Metric,Imperial',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $settings = Setting::updateOrCreate(
            ['user_id' => Auth::id()],
            $request->only([
                'notifications',
                'dark_mode',
                'language',
                'units'
            ])
        );

        return response()->json([
            'status' => true,
            'message' => 'Settings updated successfully.',
            'data' => $settings
        ]);

        
    }

    /**
     * About page
     */
    public function about()
    {
        return response()->json([
            'status' => true,
            'data' => [
                'app_name' => 'Nutrition Tracker',
                'version' => '1.0.0',
                'developer' => 'Your Team'
            ]
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully.'
        ]);
    }
}