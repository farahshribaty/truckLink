<?php
namespace api;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Factory\FactoryAuthController;

/*
|--------------------------------------------------------------------------
| Factory API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register factory-related API routes for your application.
|
*/

// Factory Auth Routes (Public)
Route::prefix('factory')->group(function () {
    Route::post('/register', [FactoryAuthController::class, 'register']);
    Route::post('/login', [FactoryAuthController::class, 'login']);
    Route::post('/forgot-password', [FactoryAuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [FactoryAuthController::class, 'resetPassword']);
});

// Factory Auth Routes (Protected)
Route::prefix('factory')->middleware(['auth:factory'])->group(function () {
    Route::post('/logout', [FactoryAuthController::class, 'logout']);
    
    // Profile management
    Route::get('/profile', [FactoryAuthController::class, 'getProfile']);
    Route::put('/profile', [FactoryAuthController::class, 'updateProfile']);
    Route::post('/change-password', [FactoryAuthController::class, 'changePassword']);
    Route::delete('/account', [FactoryAuthController::class, 'deleteAccount']);
    
    // Verification status
    Route::get('/verification-status', [FactoryAuthController::class, 'getVerificationStatus']);
    
    // Commercial record upload
    Route::post('/commercial-record', [FactoryAuthController::class, 'uploadCommercialRecord']);
    
    // Address management
    Route::prefix('address')->group(function () {
        Route::post('/', [FactoryAuthController::class, 'addAddress']);
        Route::put('/{addressId}', [FactoryAuthController::class, 'updateAddress']);
        Route::delete('/{addressId}', [FactoryAuthController::class, 'deleteAddress']);
    });
    
    // Employee management
    Route::prefix('employee')->group(function () {
        Route::get('/', [FactoryAuthController::class, 'getEmployees']);
        Route::post('/', [FactoryAuthController::class, 'registerEmployee']);
        Route::put('/{employeeId}', [FactoryAuthController::class, 'updateEmployee']);
        Route::delete('/{employeeId}', [FactoryAuthController::class, 'deleteEmployee']);
        Route::post('/{employeeId}/status', [FactoryAuthController::class, 'setEmployeeActiveStatus']);
    });
});

// Admin Routes for Factory Management (Protected by admin guard - to be implemented separately)
Route::prefix('admin/factories')->middleware(['auth:admin'])->group(function () {
    // These routes would be implemented in a separate admin controller
    // Route::get('/', [AdminController::class, 'getAllFactories']);
    // Route::post('/{factoryId}/verify', [AdminController::class, 'verifyFactory']);
    // Route::post('/users/{userId}/block', [AdminController::class, 'blockFactoryUser']);
    // Route::post('/users/{userId}/unblock', [AdminController::class, 'unblockFactoryUser']);
});