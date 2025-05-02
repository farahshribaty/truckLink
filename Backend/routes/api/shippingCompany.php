<?php

namespace api;

use App\Http\Controllers\ShippingCompany\AuthController;
use App\Http\Controllers\ShippingCompany\BranchesController;
use App\Http\Controllers\ShippingCompany\FilesController;
use App\Http\Controllers\TransferredMaterialController;
use Illuminate\Support\Facades\Route;

Route::prefix('shipping-company')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::middleware('auth:shipping')->group(function () { 
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('profile', [AuthController::class, 'profile']);
        Route::apiResource('branches', BranchesController::class);
        Route::post('makeVerifyRequest', [AuthController::class, 'makeVerifyRequest']);
        Route::get('files', [FilesController::class, 'getFiles']);
        Route::get('materials-dropdown', [TransferredMaterialController::class, 'getDropdownOptions']);
    });
    Route::post('forgot-password', [AuthController::class, 'forgetPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');
});
