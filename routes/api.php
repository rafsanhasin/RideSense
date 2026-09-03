<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\EmergencyContactController;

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

// Protected routes
Route::middleware('auth:api')->group(function () {
    Route::get('/user', [UserController::class, 'getProfile']);
    Route::patch('/user', [UserController::class, 'updateProfile']);
    Route::post('/logout', [UserController::class, 'logout']);

    Route::get('/emergency-contacts', [EmergencyContactController::class, 'index']);
    Route::post('/emergency-contacts', [EmergencyContactController::class, 'store']);
    Route::patch('/emergency-contacts/{emergencyContact}', [EmergencyContactController::class, 'update']);
    Route::delete('/emergency-contacts/{emergencyContact}', [EmergencyContactController::class, 'destroy']);
});


