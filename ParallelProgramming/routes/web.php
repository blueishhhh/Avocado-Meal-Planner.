<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\productController;
use Illuminate\Http\Request;
use App\Models\Store;

use App\Http\Controllers\StoreController;
//use App\Http\Controllers\Auth\LoginRegisterController;
//use App\Http\Controllers\CartController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});
Route::post('store%0A', function (Request $request) { 
        // $request->validate([ 
        //     'name' => 'required|string|max:255',
        //     'location' => 'required|string|max:255', ]); 
            Store::create([ 
            'name' => $request->name,
            'price' => $request->price, ]); 
            return response()->json(['success' => 'store created successfully.']); });