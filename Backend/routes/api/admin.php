<?php

namespace api;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminFactoryManagementController;


Route::prefix('admin/factories')->middleware(['auth:admin'])->group(function () {
    Route::get('/', [AdminFactoryManagementController::class, 'getAllFactories']);
    Route::get('/pending-verification', [AdminFactoryManagementController::class, 'getPendingVerifications']);
    Route::get('/{factoryId}', [AdminFactoryManagementController::class, 'getFactoryDetails']);
    Route::post('/{factoryId}/verify', [AdminFactoryManagementController::class, 'verifyFactory']);
    Route::post('/users/{userId}/block', [AdminFactoryManagementController::class, 'blockUser']);
    Route::post('/users/{userId}/unblock', [AdminFactoryManagementController::class, 'unblockUser']);
});