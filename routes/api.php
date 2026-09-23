<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\EmergencyContactController;
use App\Http\Controllers\API\TripController;
use App\Http\Controllers\API\ThresholdConfigController;
use App\Http\Controllers\API\AccidentAlertController;
use App\Http\Controllers\API\PoiController;
use App\Http\Controllers\API\GroupController;
use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\API\ProductController;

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

    Route::post('/trips', [TripController::class, 'store']);                       // start
    Route::post('/trips/{trip}/sensor-batch', [TripController::class, 'storeSensorBatch']); // periodic upload
    Route::patch('/trips/{trip}/end', [TripController::class, 'end']);

    Route::get('/trips', [TripController::class, 'index']);
    Route::get('/trips/{trip}', [TripController::class, 'show']);
    Route::patch('/trips/{trip}', [TripController::class, 'end']);
});

Route::middleware(['auth:api', 'profile.complete'])->group(function () {
    // Riders/app — read-only
    Route::get('/config/thresholds', [ThresholdConfigController::class, 'index']);

    Route::post('/trips/{trip}/accident-alerts', [AccidentAlertController::class, 'store']);
    Route::patch('/accident-alerts/{accidentAlert}', [AccidentAlertController::class, 'update']);
    Route::get('/accident-alerts/{accidentAlert}', [AccidentAlertController::class, 'show']);

    Route::get('/pois/nearby', [PoiController::class, 'nearby']);
    Route::post('/pois', [PoiController::class, 'store']); // rider submission

    Route::get('/groups', [GroupController::class, 'index']);
    Route::post('/groups', [GroupController::class, 'store']);
    Route::post('/groups/{group}/invite', [GroupController::class, 'invite']);
    Route::patch('/groups/{group}/respond', [GroupController::class, 'respond']);
    Route::get('/groups/{group}/members', [GroupController::class, 'members']);
    Route::delete('/groups/{group}/leave', [GroupController::class, 'leave']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);

    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
});

Route::middleware(['auth:api', 'admin'])->prefix('admin')->group(function () {
    Route::get('/thresholds', [ThresholdConfigController::class, 'adminIndex']);
    Route::patch('/thresholds/{thresholdConfig}', [ThresholdConfigController::class, 'update']);

    Route::get('/pois', [PoiController::class, 'adminIndex']);
    Route::patch('/pois/{poi}/review', [PoiController::class, 'review']);

    Route::get('/products', [ProductController::class, 'adminIndex']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::patch('/products/{product}', [ProductController::class, 'update']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);


    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
});

