<?php

namespace api;

use App\Http\Controllers\Driver\TripController;
use Illuminate\Support\Facades\Route;

Route::prefix('driver')->group(function () {
    Route::middleware('verify.trip')->group(function () {
        Route::get('/trip', [TripController::class, 'show']);
        Route::get('/trip/shipments', [TripController::class, 'tripShipments']);
        Route::post('/trip/update-status', [TripController::class, 'updateStatus']);
    });
});