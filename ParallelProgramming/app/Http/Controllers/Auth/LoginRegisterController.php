<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class LoginRegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | AUTH
    |--------------------------------------------------------------------------
    */

    // ==========================
    // Register
    // ==========================
    public function register(Request $request)
{
    $validator = Validator::make($request->all(), [
        'first_name' => 'required|string|max:255',
        'last_name' => 'required|string|max:255',
        'gender' => 'required|string',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:8|confirmed',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation Error',
            'errors' => $validator->errors()
        ], 422);
    }

    $user = User::create([
        'first_name' => $request->first_name,
        'last_name' => $request->last_name,
        'gender' => $request->gender,
        'email' => $request->email,
        'password' => Hash::make($request->password),
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Account created successfully. Please log in.',
        'user' => $user
    ], 201); // <-- Token removed completely
}
    // ==========================
    // Login
    // ==========================
    public function login(Request $request)
    {

        $validator = Validator::make($request->all(),[

            'email'=>'required|email',

            'password'=>'required'

        ]);

        if($validator->fails()){

            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);

        }

        $user = User::where('email',$request->email)->first();

        if(!$user || !Hash::check($request->password,$user->password)){

            return response()->json([
                'status'=>false,
                'message'=>'Invalid email or password.'
            ],401);

        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([

            'status'=>true,

            'message'=>'Login successful.',

            'token'=>$token,

            'user'=>$user

        ]);
    }

    // ==========================
    // Logout
    // ==========================
    public function logout(Request $request)
    {

        $request->user()->tokens()->delete();

        return response()->json([

            'status'=>true,

            'message'=>'Logged out successfully.'

        ]);

    }

    /*
    |--------------------------------------------------------------------------
    | STEP 1 - PERSONAL
    |--------------------------------------------------------------------------
    */

    public function savePersonal(Request $request)
    {

        $validator = Validator::make($request->all(),[

            'age'=>'required|integer|min:1',

            'height'=>'required|numeric',

            'weight'=>'required|numeric',

        ]);

        if($validator->fails()){

            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);

        }

        $user = Auth::user();

        $user->update([

            'age'=>$request->age,

            'height'=>$request->height,

            'weight'=>$request->weight,

        ]);

        return response()->json([

            'status'=>true,

            'message'=>'Personal information saved.',

            'user'=>$user

        ]);

    }

    /*
    |--------------------------------------------------------------------------
    | STEP 2 - LIFESTYLE
    |--------------------------------------------------------------------------
    */

    public function saveLifestyle(Request $request)
    {

        $validator = Validator::make($request->all(),[

            'diet_preferences'=>'nullable|array',

            'daily_meals'=>'required',

            'daily_water'=>'required|string',

        ]);

        if($validator->fails()){

            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);

        }

        $user = Auth::user();

        $user->update([

            'diet_preferences'=>$request->diet_preferences,

            'daily_meals'=>$request->daily_meals,

            'daily_water'=>$request->daily_water,

        ]);

        return response()->json([

            'status'=>true,

            'message'=>'Lifestyle information saved.',

            'user'=>$user

        ]);

    }

    /*
    |--------------------------------------------------------------------------
    | STEP 3 - HEALTH
    |--------------------------------------------------------------------------
    */

    public function saveHealth(Request $request)
    {

        $validator = Validator::make($request->all(),[

            'allergies'=>'nullable|string',

            'diseases'=>'nullable|array',

        ]);

        if($validator->fails()){

            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);

        }

        $user = Auth::user();

        $user->update([

            'allergies'=>$request->allergies,

            'diseases'=>$request->diseases,

        ]);

        return response()->json([

            'status'=>true,

            'message'=>'Health information saved.',

            'user'=>$user

        ]);

    }

    /*
    |--------------------------------------------------------------------------
    | STEP 4 - GOAL
    |--------------------------------------------------------------------------
    */

    public function saveGoal(Request $request)
    {

        $validator = Validator::make($request->all(),[

            'goal'=>'required|string',

        ]);

        if($validator->fails()){

            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);

        }

        $user = Auth::user();

        $user->update([

            'goal'=>$request->goal,

            // Optional
            'profile_completed'=>true,

        ]);

        return response()->json([

            'status'=>true,

            'message'=>'Profile completed successfully.',

            'user'=>$user

        ]);

    }

    /*
    |--------------------------------------------------------------------------
    | PROFILE
    |--------------------------------------------------------------------------
    */

    public function profile()
    {

        return response()->json([

            'status'=>true,

            'user'=>Auth::user()

        ]);

    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PROFILE
    |--------------------------------------------------------------------------
    */

    public function updateProfile(Request $request)
    {

        $user = Auth::user();

        $validator = Validator::make($request->all(),[

            'first_name'=>'sometimes|string|max:255',

            'last_name'=>'sometimes|string|max:255',

            'gender' => 'sometimes|in:male,female',

            'email'=>'sometimes|email|unique:users,email,'.$user->id,

            'password'=>'sometimes|min:8',

            'age'=>'sometimes|integer',

            'height'=>'sometimes|numeric',

            'weight'=>'sometimes|numeric',

            'diet_preferences'=>'sometimes|array',

            'daily_meals'=>'sometimes',

            'daily_water'=>'sometimes|string',

            'allergies'=>'sometimes|string',

            'diseases'=>'sometimes|array',

            'goal' => 'sometimes|in:lose weight,maintain weight,gain weight',

        ]);

        if($validator->fails()){

            return response()->json([
                'status'=>false,
                'errors'=>$validator->errors()
            ],422);

        }

        $data = $request->except('password');

        if($request->filled('password')){

            $data['password'] = Hash::make($request->password);

        }

        $user->update($data);

        return response()->json([

            'status'=>true,

            'message'=>'Profile updated successfully.',

            'user'=>$user

        ]);

    }

}