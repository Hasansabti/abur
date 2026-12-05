<?php

use App\Http\Controllers\Agency\AgencyController;
use App\Http\Controllers\Agency\BookingController;
use App\Http\Controllers\Agency\AgencyTripController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok']));

    Route::get('/agencies', [AgencyController::class, 'index']);
    Route::post('/agencies', [AgencyController::class, 'store']);

    Route::get('/trips', [AgencyTripController::class, 'index']);
    Route::post('/trips', [AgencyTripController::class, 'store']);
    Route::get('/trips/{trip}', [AgencyTripController::class, 'show']);
    Route::match(['put', 'patch'], '/trips/{trip}', [AgencyTripController::class, 'update']);
    Route::delete('/trips/{trip}', [AgencyTripController::class, 'destroy']);

    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/bookings/{booking}', [BookingController::class, 'show']);
    Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus']);
});
