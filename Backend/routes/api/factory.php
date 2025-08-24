<?php
namespace api;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Factory\FactoryAuthController;
use App\Http\Controllers\Factory\FactoryDocumentController;
use App\Http\Controllers\Factory\ShipmentRequestController;
use App\Http\Controllers\Factory\TransferredMaterialController;
use App\Http\Controllers\Factory\FactoryProfileController;
use App\Http\Controllers\Factory\FactoryOfferController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\Factory\ClarificationReplyController;
use App\Http\Controllers\Factory\CompanyController;
use App\Http\Controllers\Factory\ComplaintController;
use App\Http\Controllers\Factory\DashboardController;
use App\Http\Controllers\Factory\ShipmentController;
use App\Http\Controllers\Factory\TripController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ShippingCompany\AuthController;
use App\Http\Controllers\ShippingCompany\ClarificationController;
use App\Http\Controllers\WhatsappController;

/*
|--------------------------------------------------------------------------
| Factory API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register factory-related API routes for your application.
|
*/

Route::get('/cities/select', [CityController::class, 'select']);
Route::get('materials-dropdown', [TransferredMaterialController::class, 'getDropdownOptions']);

Route::prefix('factory')->group(function () {
    Route::post('/register', [FactoryAuthController::class, 'register']);
    Route::post('/login', [FactoryAuthController::class, 'login']);
    Route::post('/forgot-password', [FactoryAuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [FactoryAuthController::class, 'resetPassword']);
    
    // Public routes accessible even for unverified factories
    Route::middleware(['smart.auth:factory'])->group(function () {
        // Profile and basic info (read-only for unverified)
        Route::get('/profile', [FactoryAuthController::class, 'getProfile']);
        Route::get('/verification-status', [FactoryAuthController::class, 'getVerificationStatus']);
        
        // Public data access (show, index operations)
        Route::get('/materials', [TransferredMaterialController::class, 'index']);
        Route::get('companies/{companyId}',[AuthController::class, 'publicProfile']);
        Route::get('get-companies',[CompanyController::class, 'getAllCompanies']);
        
        // Factory listings
        Route::prefix('factories')->group(function () {
            Route::get('/', [FactoryProfileController::class, 'publicFactoryList']);
            Route::get('/{factoryId}', [FactoryProfileController::class, 'publicProfile']);
        });
        
        // Shipment requests (read access)
        Route::prefix('shipment-requests')->group(function () {
            Route::get('/', [ShipmentRequestController::class, 'index'])->name('shipment-requests.index');
            Route::get('/marketplace', [ShipmentRequestController::class, 'marketplace'])->name('shipment-requests.marketplace');
            Route::get('/{id}', [ShipmentRequestController::class, 'show'])->name('shipment-requests.show');
        });
        
        // Shipments (read access)
        Route::prefix('shipments')->group(function () {
            Route::get('', [ShipmentController::class, 'index']);
            Route::get('{id}', [ShipmentController::class, 'show']);
            Route::get('from-company/{companyId}', [ShipmentController::class, 'shipmentsFromCompany']);
            Route::get('/company/{companyId}/ratings', [ShipmentController::class, 'companyShipmentsRatings']);
        });
        
        // Trips (read access)
        Route::prefix('trips')->group(function(){
            Route::get('details/{tripId}', [TripController::class, 'getTripDetails'])->name('factory.trip');
        });
        
        // Complaints (read access)
        Route::prefix('complaint-types')->group(function () {
            Route::get('/', [ComplaintController::class, 'complaintTypes']);
        });
        Route::prefix('complaints')->group(function () {
            Route::get('/', [ComplaintController::class, 'index']);
            Route::get('{complaint}', [ComplaintController::class, 'show']);
        });
        
        // Documents (read access)
        Route::prefix('documents')->group(function () {
            Route::get('/{fileId}/view', [FactoryDocumentController::class, 'viewDocument']);
            Route::get('/{fileId}/download', [FactoryDocumentController::class, 'downloadDocument']);
            Route::get('product-images/{itemId}/view', [FactoryDocumentController::class, 'viewProductImage'])
                ->name('factory.product-images.view');
            Route::get('product-images/{itemId}/download', [FactoryDocumentController::class, 'downloadProductImage'])
                ->name('factory.product-images.download');
        });
        
        // Customs Declaration (read access)
        Route::prefix('customs-declaration')->group(function () {
            Route::get('/{shipmentRequestId}/view', [ShipmentRequestController::class, 'viewCustomsDeclaration'])
                ->name('factory.customs-declaration.view');
            Route::get('/{shipmentRequestId}/download', [ShipmentRequestController::class, 'downloadCustomsDeclaration'])
                ->name('factory.customs-declaration.download');
        });
    });
});

// Protected routes that require authentication and verification
Route::prefix('factory')->middleware(['smart.auth:factory'])->group(function () {
    // Authentication required operations
    Route::post('/logout', [FactoryAuthController::class, 'logout']);
    Route::get('dashboard', [DashboardController::class, 'index']);
    Route::get('notifications', [NotificationController::class, 'getAllForFactory']);
    Route::post('device-token', [FactoryAuthController::class, 'saveToken']);
    
    // Profile management (requires authentication)
    Route::post('/profile', [FactoryAuthController::class, 'updateProfile']);
    Route::post('/change-password', [FactoryAuthController::class, 'changePassword']);
    Route::delete('/account', [FactoryAuthController::class, 'deleteAccount']);
    Route::post('/commercial-record', [FactoryAuthController::class, 'uploadCommercialRecord']);
    
    // Address management (requires authentication)
    Route::prefix('address')->group(function () {
        Route::post('/', [FactoryAuthController::class, 'addAddress']);
        Route::post('/{addressId}', [FactoryAuthController::class, 'updateAddress']);
        Route::delete('/{addressId}', [FactoryAuthController::class, 'deleteAddress']);
        Route::get('/show-my-address', [FactoryAuthController::class, 'index']);
        Route::get('/show/{id}', [FactoryAuthController::class, 'show']);
        Route::post('/{addressId}/set-as-main', [FactoryAuthController::class, 'setAsMainAddress']);
    });
    
    // Document management (requires authentication)
    Route::prefix('documents')->group(function () {
        Route::post('/upload', [FactoryDocumentController::class, 'uploadDocument']);
        Route::delete('/{fileId}', [FactoryDocumentController::class, 'deleteDocument']);
    });
    
    // Employee management (requires authentication)
    Route::prefix('employee')->group(function () {
        Route::get('/', [FactoryAuthController::class, 'getEmployees']);
        Route::post('/', [FactoryAuthController::class, 'registerEmployee']);
        Route::post('/{employeeId}', [FactoryAuthController::class, 'updateEmployee']);
        Route::delete('/{employeeId}', [FactoryAuthController::class, 'deleteEmployee']);
        Route::post('/{employeeId}/status', [FactoryAuthController::class, 'setEmployeeActiveStatus']);
    });
    
    // Complaint management (requires authentication)
    Route::prefix('complaints')->group(function () {
        Route::post('/', [ComplaintController::class, 'store']);
        Route::post('{complaint}/messages', [ComplaintController::class, 'sendMessage']);
        Route::post('{complaint}/status', [ComplaintController::class, 'updateStatus']);
        Route::delete('{complaint}', [ComplaintController::class, 'destroy']);
    });
    
    // WhatsApp operations (requires authentication)
    Route::post('/send/receiver-link', [WhatsappController::class, 'sendToCustomer']);
    Route::post('/send-whatsapp', [WhatsappController::class, 'send']);
    Route::post('/send-whatsapp/group', [WhatsappController::class, 'sendGroup']);
    Route::post('/send-whatsapp/create-instance', [WhatsappController::class, 'createInstance']);
    Route::get('/send-whatsapp/QR', [WhatsappController::class, 'getQr']);
    Route::get('/send-whatsapp/check-status', [WhatsappController::class, 'checkStatus']);

    // Verified factory operations
    Route::middleware(['factory.verified'])->group(function () {
        // Shipment requests (create, update, delete)
        Route::prefix('shipment-requests')->group(function () {
            Route::post('/', [ShipmentRequestController::class, 'store'])->name('shipment-requests.store');
            Route::post('/{id}', [ShipmentRequestController::class, 'update'])->name('shipment-requests.update');
            Route::delete('/{id}', [ShipmentRequestController::class, 'destroy'])->name('shipment-requests.destroy');
            Route::patch('/{id}/cancel', [ShipmentRequestController::class, 'cancel']);
        });

        // Clarification replies (requires verification)
        Route::prefix('clarification-replies')->group(function () {
            Route::post('/', [ClarificationReplyController::class, 'submitClarificationReply']);
            Route::get('/shipment-request/{id}', [ClarificationController::class, 'showByShipmentRequest']);
        });
        
        // Shipment operations (create, rate)
        Route::prefix('shipments')->group(function () {
            Route::post('store', [ShipmentController::class, 'store']);
            Route::post('{shipmentId}/rate', [ShipmentController::class, 'rateShipment']);
        });

        // OFFERS - PROTECTED (requires verification)
        Route::get('/offers', [FactoryOfferController::class, 'getReceivedOffers']);
        Route::get('/shipment-requests/{requestId}/offers', [FactoryOfferController::class, 'getOffersForRequest']);
        Route::post('/offers/{offerId}/accept', [FactoryOfferController::class, 'acceptOffer']);
        Route::post('/offers/{offerId}/reject', [FactoryOfferController::class, 'rejectOffer']);
    });
});

