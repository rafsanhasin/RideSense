<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\UserController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//    return $request->user();
//});

Route::post('/signup-otp', [UserController::class, 'getOTP']);
Route::post('/signup', [UserController::class, 'signup']);

Route::get('/get-cache', function (Request $request){
    dd(\Illuminate\Support\Facades\Cache::get($request->get('email')));
});

// Protected routes
Route::middleware('auth:api')->group(function () {
    Route::get('/user', [UserController::class, 'getProfile']);
    Route::patch('/user', [UserController::class, 'updateProfile']);

});


