<?php

namespace api;

use App\Events\TestReverbEvent;
use App\Http\Controllers\Factory\FactoryDocumentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ShippingCompany\AuthController;
use App\Http\Controllers\ShippingCompany\BranchesController;
use App\Http\Controllers\ShippingCompany\ClarificationController;
use App\Http\Controllers\ShippingCompany\ComplaintController;
use App\Http\Controllers\ShippingCompany\DashboardController;
use App\Http\Controllers\ShippingCompany\DocumentController;
use App\Http\Controllers\ShippingCompany\DriverController;
use App\Http\Controllers\ShippingCompany\EmployeeController;
use App\Http\Controllers\ShippingCompany\FactoryController;
use App\Http\Controllers\ShippingCompany\ShipmentController;
use App\Http\Controllers\ShippingCompany\ShippingOfferController;
use App\Http\Controllers\ShippingCompany\TripController;
use App\Http\Controllers\ShippingCompany\TruckController;
use App\Http\Controllers\TransferredMaterialController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

Route::prefix('shipping-company')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    
    Route::get('materials-dropdown', [TransferredMaterialController::class, 'getDropdownOptions']);
    Route::post('forgot-password', [AuthController::class, 'forgetPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');

    // Public routes accessible even for unverified shipping companies
    Route::middleware(['smart.auth:shipping'])->group(function () { 
        // Profile and basic info (read-only for unverified)
        Route::get('profile', [AuthController::class, 'profile']);
        Route::post('/test-notification', [NotificationController::class, 'sendTest']);

        // Public data access (show, index operations)
        Route::get('market-place', [ShippingOfferController::class, 'showMarketPlace']);
        Route::get('market-place/{id}', [ShippingOfferController::class, 'showRequestDetails'])->name('shipment.details');
        
        Route::prefix('factories')->group(function () {
            Route::get('/', [FactoryController::class, 'index']);
            Route::get('/{id}', [FactoryController::class, 'show']);
        });

        Route::prefix('complaint-types')->group(function () {
            Route::get('/', [ComplaintController::class, 'complaintTypes']);
        });

        Route::prefix('complaints')->group(function () {
            Route::get('/', [ComplaintController::class, 'index']);
            Route::get('{complaint}', [ComplaintController::class, 'show']);
        });

        // Documents (read access)
        Route::prefix('documents')->group(function () {
            Route::get('/', [DocumentController::class, 'index']);
            Route::get('/latest', [DocumentController::class, 'show']);
            Route::get('/download/{file}', [DocumentController::class, 'download'])->name('shipping.documents.download');
            Route::get('/{id}/view', [DocumentController::class, 'viewDocument']);
        });

        // Customs Declaration (read access)
        Route::prefix('customs-declaration')->group(function () {
            Route::get('/{shipmentRequestId}/view', [ShipmentController::class, 'viewCustomsDeclaration'])
                ->name('shipping.customs-declaration.view');
            Route::get('/{shipmentRequestId}/download', [ShipmentController::class, 'downloadCustomsDeclaration'])
                ->name('shipping.customs-declaration.download');
        });

        Route::prefix('factory/documents')->group(function () {
            Route::get('/{fileId}/view', [FactoryDocumentController::class, 'viewDocument']);
        });

        // Shipments (read access)
        Route::prefix('shipments')->group(function () {
            Route::get('', [ShipmentController::class, 'index']);
            Route::get('{id}', [ShipmentController::class, 'show']);
            Route::get('to-factory/{factoryId}',[ShipmentController::class, 'shipmentsToFactory']);
            Route::get('{id}/average-rating', [ShipmentController::class, 'averageRating']);
            Route::get('all/ratings', [ShipmentController::class, 'allShipmentsRatings']);
            Route::get('product-images/{fileId}/view', [DocumentController::class, 'viewProductImage']);
        });

        Route::prefix('requests')->group(function () {
            Route::get('assigned-requests', [ShipmentController::class, 'assignedRequests']);
        });

        // Branches (read access)
        Route::prefix('branches')->group(function () {
            Route::get('with-cities', [BranchesController::class , 'getMainBranchesWithCities']);
            Route::get('', [BranchesController::class , 'index']);
            Route::get('{id}', [BranchesController::class , 'show']);
        });

        // Employee (read access)
        Route::prefix('employee')->group(function () {
            Route::get('/', [EmployeeController::class, 'index']);
            Route::get('/{id}', [EmployeeController::class, 'show']);
        });

        // Driver (read access)
        Route::prefix('driver')->group(function () {
            Route::get('/', [DriverController::class, 'index']);
            Route::get('/{id}', [DriverController::class, 'show']);
        });

        // Truck (read access)
        Route::prefix('truck')->group(function () {
            Route::get('/', [TruckController::class, 'index']);
            Route::get('/{id}', [TruckController::class, 'show']);
        });

        // Trips (read access)
        Route::prefix('trips')->name('shipping_company.trips.')->group(function () {
            Route::get('/', [TripController::class, 'index']);
            Route::get('/{id}', [TripController::class, 'show']);
            Route::get('shipments/{tripId}', [TripController::class, 'tripShipments']);
        });

        // OFFERS - READ ACCESS (for unverified)
        Route::prefix('offers')->group(function () {
            Route::get('/', [ShippingOfferController::class, 'index']);
            Route::get('{shippingOffer}', [ShippingOfferController::class, 'show']);
        });
    });
});

// Protected routes that require authentication and verification
Route::prefix('shipping-company')->middleware(['smart.auth:shipping'])->group(function () {
    // Authentication required operations
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('dashboard', [DashboardController::class, 'index']);
    Route::get('notifications', [NotificationController::class, 'getAllForCompany']);
    Route::post('device-token', [AuthController::class, 'saveToken']);
    
    // Profile management (requires authentication)
    Route::post('updateProfile', [AuthController::class, 'updateProfile']);
    Route::post('change-availability/{status}', [AuthController::class, 'changeAvailability']);
    Route::post('makeVerifyRequest', [AuthController::class, 'makeVerifyRequest']);

    // Document management (requires authentication - not verified)
    Route::prefix('documents')->group(function () {
        Route::post('/upload', [DocumentController::class, 'upload']);
    });

    // Branches management (requires authentication - not verified)
    Route::prefix('branches')->group(function () {
        Route::post('store', [BranchesController::class , 'store']);
    });

    // Verified shipping company operations
    Route::middleware(['shipping.verified'])->group(function () {
            // OFFERS - ACTIONS (requires verification)
            Route::prefix('offers')->group(function () {
                Route::post('store', [ShippingOfferController::class, 'store']);
                Route::post('{shippingOffer}', [ShippingOfferController::class, 'update']);
                Route::delete('{shippingOffer}', [ShippingOfferController::class, 'destroy']);
            });

            // Clarifications (requires verification)
            Route::prefix('clarifications')->group(function () {
                Route::post('/', [ClarificationController::class, 'store']);
                Route::get('/shipment-request/{id}', [ClarificationController::class, 'showByShipmentRequest']);
            });

            // Documents (create, update, delete - requires verification)
            Route::prefix('documents')->group(function () {
                Route::post('/update-request', [DocumentController::class, 'updateRequest']);
                Route::post('/delete-request', [DocumentController::class, 'deleteRequest']);
            });

            // Shipments (create, update - requires verification)
            Route::prefix('shipments')->group(function () {
                Route::post('store', [ShipmentController::class, 'store']);
                Route::post('change-status', [ShipmentController::class, 'changeStatus']);
            });

            Route::prefix('invoice')->group(function() {
                Route::post('change-status/{invoiceId}' , [ShipmentController::class , 'changeInvoiceStatus']);
            });

            // Branches (update, delete - requires verification)
            Route::prefix('branches')->group(function () {
                Route::post('update/{id}', [BranchesController::class , 'update'])->name('branches.update');
                Route::delete('{id}', [BranchesController::class , 'destroy']);
            });

            // Employee (create, update, delete - requires verification)
            Route::prefix('employee')->group(function () {
                Route::post('/', [EmployeeController::class, 'store']);
                Route::post('/{employeeId}', [EmployeeController::class, 'update'])->name('employee.update');
                Route::delete('/{employeeId}', [EmployeeController::class, 'destroy']);
                Route::post('/{employeeId}/{status}', [EmployeeController::class, 'changeStatus']);
            });

            // Driver (create, update, delete - requires verification)
            Route::prefix('driver')->group(function () {
                Route::post('/', [DriverController::class, 'store']);
                Route::post('/{driverId}', [DriverController::class, 'update'])->name('driver.update');
                Route::delete('/{driverId}', [DriverController::class, 'destroy']);
                Route::post('/{driverId}/{status}', [DriverController::class, 'changeStatus']);
            });

            // Truck (create, update, delete - requires verification)
            Route::prefix('truck')->group(function () {
                Route::post('/', [TruckController::class, 'store']);
                Route::post('/{truckId}', [TruckController::class, 'update'])->name('truck.update');
                Route::delete('/{truckId}', [TruckController::class, 'destroy']);
                Route::post('/{truckId}/{status}', [TruckController::class, 'changeStatus']);
            });

            // Trips (create, update - requires verification)
            Route::prefix('trips')->name('shipping_company.trips.')->group(function () {
                Route::post('/', [TripController::class, 'store']);
                Route::post('/{tripId}', [TripController::class, 'update'])->name('trip.update');
                Route::post('/{tripId}', [TripController::class, 'changeStatus']);
            });

            // Complaints (create, update, delete - requires verification)
            Route::prefix('complaints')->group(function () {
                Route::post('/', [ComplaintController::class, 'store']);
                Route::post('{complaint}/messages', [ComplaintController::class, 'sendMessage']);
                Route::post('{complaint}/status', [ComplaintController::class, 'updateStatus']);
                Route::delete('{complaint}', [ComplaintController::class, 'destroy']);
            });

            // WhatsApp operations (requires verification)
            Route::post('/send/driver-link', [WhatsappController::class, 'sendToDriver']);
        });
    });

Route::middleware('auth:api,shipping,factory')->group(function () { 
    Route::get('shipping-company/public-profile/{id}', [AuthController::class, 'publicProfile']);  
});

Route::post('shipping-company/send-whatsapp', [WhatsappController::class, 'send']);
Route::post('shipping-company/send-whatsapp/group', [WhatsappController::class, 'sendGroup']);
Route::post('shipping-company/send-whatsapp/create-instance', [WhatsappController::class, 'createInstance']);
Route::get('shipping-company/send-whatsapp/QR', [WhatsappController::class, 'getQr']);
Route::get('shipping-company/send-whatsapp/check-status', [WhatsappController::class, 'checkStatus']);
