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

    Route::middleware(['auth:shipping','smart.auth:shipping'])->group(function () { 
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('profile', [AuthController::class, 'profile']);
        Route::post('device-token', [AuthController::class, 'saveToken']);
        Route::post('/test-notification', [NotificationController::class, 'sendTest']);
        Route::post('change-availability/{status}', [AuthController::class, 'changeAvailability']);
        Route::post('makeVerifyRequest', [AuthController::class, 'makeVerifyRequest']);
        Route::post('updateProfile', [AuthController::class, 'updateProfile']);
        Route::get('market-place', [ShippingOfferController::class, 'showMarketPlace']);
        Route::get('market-place/{id}', [ShippingOfferController::class, 'showRequestDetails'])->name('shipment.details');
        Route::post('/send/driver-link', [WhatsappController::class, 'sendToDriver']);
        Route::get('dashboard' , [DashboardController::class , 'index']);
        Route::get('notification' , [NotificationController::class , 'getAllForCompany']);

        
        Route::prefix('offers')->group(function () {
            Route::get('/', [ShippingOfferController::class, 'index']);
            Route::get('{shippingOffer}', [ShippingOfferController::class, 'show']);
            Route::post('store', [ShippingOfferController::class, 'store']);
            Route::post('{shippingOffer}', [ShippingOfferController::class, 'update']);
            Route::delete('{shippingOffer}', [ShippingOfferController::class, 'destroy']);
        });
        Route::prefix('clarifications')->group(function () {
            Route::post('/', [ClarificationController::class, 'store']);
            Route::get('/shipment-request/{id}', [ClarificationController::class, 'showByShipmentRequest']);
        });

        Route::prefix('documents')->group(function () {
            Route::get('/', [DocumentController::class, 'index']);
            Route::get('/latest', [DocumentController::class, 'show']);
            Route::post('/update-request', [DocumentController::class, 'updateRequest']);
            Route::post('/delete-request', [DocumentController::class, 'deleteRequest']);
            Route::get('/download/{file}', [DocumentController::class, 'download'])->name('shipping.documents.download');
            Route::get('/{id}/view', [DocumentController::class, 'viewDocument']);
        });

        // Customs Declaration Routes
        Route::prefix('customs-declaration')->group(function () {
            Route::get('/{shipmentRequestId}/view', [ShipmentController::class, 'viewCustomsDeclaration'])
                ->name('shipping.customs-declaration.view');
            Route::get('/{shipmentRequestId}/download', [ShipmentController::class, 'downloadCustomsDeclaration'])
                ->name('shipping.customs-declaration.download');
        });
        Route::prefix('factory/documents')->group(function () {
            Route::get('/{fileId}/view', [FactoryDocumentController::class, 'viewDocument']);
        });


        Route::prefix('shipments')->group(function () {
            Route::get('', [ShipmentController::class, 'index']);
            Route::get('{id}', [ShipmentController::class, 'show']);
            Route::post('store', [ShipmentController::class, 'store']);
            Route::get('to-factory/{factoryId}',[ShipmentController::class, 'shipmentsToFactory']);
            Route::get('{id}/average-rating', [ShipmentController::class, 'averageRating']);
            Route::get('all/ratings', [ShipmentController::class, 'allShipmentsRatings']);
            Route::post('change-status', [ShipmentController::class, 'changeStatus']);
            Route::get('product-images/{fileId}/view', [DocumentController::class, 'viewProductImage']);
        });
        Route::prefix('requests')->group(function () {
            Route::get('assigned-requests', [ShipmentController::class, 'assignedRequests']);
        });

        Route::prefix('invoice')->group(function() {
            Route::post('change-status/{invoiceId}' , [ShipmentController::class , 'changeInvoiceStatus']);
        });

        Route::prefix('branches')->group(function () {
            Route::get('with-cities', [BranchesController::class , 'getMainBranchesWithCities']);
            Route::get('', [BranchesController::class , 'index']);
            Route::get('{id}', [BranchesController::class , 'show']);
            Route::post('store', [BranchesController::class , 'store']);
            Route::post('update/{id}', [BranchesController::class , 'update'])->name('branches.update');
            Route::delete('{id}', [BranchesController::class , 'destroy']);
        });

        Route::prefix('employee')->group(function () {
            Route::get('/', [EmployeeController::class, 'index']);
            Route::get('/{id}', [EmployeeController::class, 'show']);
            Route::post('/', [EmployeeController::class, 'store']);
            Route::post('/{employeeId}', [EmployeeController::class, 'update'])->name('employee.update');
            Route::delete('/{employeeId}', [EmployeeController::class, 'destroy']);
            Route::post('/{employeeId}/{status}', [EmployeeController::class, 'changeStatus']);
        });

        Route::prefix('driver')->group(function () {
            Route::get('/', [DriverController::class, 'index']);
            Route::get('/{id}', [DriverController::class, 'show']);
            Route::post('/', [DriverController::class, 'store']);
            Route::post('/{driverId}', [DriverController::class, 'update'])->name('driver.update');
            Route::delete('/{driverId}', [DriverController::class, 'destroy']);
            Route::post('/{driverId}/{status}', [DriverController::class, 'changeStatus']);
        });

        Route::prefix('truck')->group(function () {
            Route::get('/', [TruckController::class, 'index']);
            Route::get('/{id}', [TruckController::class, 'show']);
            Route::post('/', [TruckController::class, 'store']);
            Route::post('/{truckId}', [TruckController::class, 'update'])->name('truck.update');
            Route::delete('/{truckId}', [TruckController::class, 'destroy']);
            Route::post('/{truckId}/{status}', [TruckController::class, 'changeStatus']);
        });

        Route::prefix('trips')->name('shipping_company.trips.')->group(function () {
            Route::get('/', [TripController::class, 'index']);
            Route::get('/{id}', [TripController::class, 'show']);
            Route::post('/', [TripController::class, 'store']);
            Route::post('/{tripId}', [TripController::class, 'update'])->name('trip.update');
            Route::post('/{tripId}', [TripController::class, 'changeStatus']);
            Route::get('shipments/{tripId}', [TripController::class, 'tripShipments']);
        });

        Route::prefix('factories')->group(function () {
            Route::get('/', [FactoryController::class, 'index']);
            Route::get('/{id}', [FactoryController::class, 'show']);
        });

        Route::prefix('complaint-types')->group(function () {
            Route::get('/', [ComplaintController::class, 'complaintTypes']);
        });

        Route::prefix('complaints')->group(function () {
            Route::get('/', [ComplaintController::class, 'index']);
            Route::post('/', [ComplaintController::class, 'store']);
            Route::get('{complaint}', [ComplaintController::class, 'show']);
            Route::post('{complaint}/messages', [ComplaintController::class, 'sendMessage']);
            Route::post('{complaint}/status', [ComplaintController::class, 'updateStatus']);
            Route::delete('{complaint}', [ComplaintController::class, 'destroy']);
        });
    });
    
    Route::middleware('auth:api,shipping,factory')->group(function () { 
        Route::get('public-profile/{id}', [AuthController::class, 'publicProfile']);  
    });

    Route::post('/send-whatsapp', [WhatsappController::class, 'send']);
    Route::post('/send-whatsapp/group', [WhatsappController::class, 'sendGroup']);
    Route::post('/send-whatsapp/create-instance', [WhatsappController::class, 'createInstance']);
    Route::get('/send-whatsapp/QR', [WhatsappController::class, 'getQr']);
    Route::get('/send-whatsapp/check-status', [WhatsappController::class, 'checkStatus']);

}); 
