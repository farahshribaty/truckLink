<?php

namespace api;

use App\Http\Controllers\ShippingCompany\AuthController;
use App\Http\Controllers\ShippingCompany\BranchesController;
use Illuminate\Support\Facades\Route;

Route::prefix('shipping-company')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::middleware('auth:shipping')->group(function () { 
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('profile', [AuthController::class, 'profile']);
        Route::apiResource('branches', BranchesController::class);

    });
});