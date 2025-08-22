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
});

Route::prefix('factory')->middleware(['smart.auth:factory'])->group(function () {
    Route::post('/logout', [FactoryAuthController::class, 'logout']);
    Route::get('dashboard' , [DashboardController::class , 'index']);
    Route::get('notification' , [NotificationController::class , 'getAllForFactory']);
    Route::post('device-token', [FactoryAuthController::class, 'saveToken']);

    Route::get('/profile', [FactoryAuthController::class, 'getProfile']);
    Route::post('/profile', [FactoryAuthController::class, 'updateProfile']);
    Route::post('/change-password', [FactoryAuthController::class, 'changePassword']);
    Route::delete('/account', [FactoryAuthController::class, 'deleteAccount']);

    Route::get('/verification-status', [FactoryAuthController::class, 'getVerificationStatus']);

    Route::post('/commercial-record', [FactoryAuthController::class, 'uploadCommercialRecord']);
    Route::get('companies/{companyId}',[AuthController::class, 'publicProfile']);

    Route::prefix('address')->group(function () {
        Route::post('/', [FactoryAuthController::class, 'addAddress']);
        Route::post('/{addressId}', [FactoryAuthController::class, 'updateAddress']);
        Route::delete('/{addressId}', [FactoryAuthController::class, 'deleteAddress']);
        Route::get('/show-my-address', [FactoryAuthController::class, 'index']);
        Route::get('/show/{id}', [FactoryAuthController::class, 'show']);
        Route::post('/{addressId}/set-as-main', [FactoryAuthController::class, 'setAsMainAddress']);
    });
    

    Route::prefix('documents')->group(function () {
        Route::get('/{fileId}/download', [FactoryDocumentController::class, 'downloadDocument']);
        Route::get('/{fileId}/view', [FactoryDocumentController::class, 'viewDocument']);
        Route::post('/upload', [FactoryDocumentController::class, 'uploadDocument']);
        Route::delete('/{fileId}', [FactoryDocumentController::class, 'deleteDocument']);

        Route::get('product-images/{itemId}/view', [FactoryDocumentController::class, 'viewProductImage'])
        ->name('factory.product-images.view');
        Route::get('product-images/{itemId}/download', [FactoryDocumentController::class, 'downloadProductImage'])
        ->name('factory.product-images.download');

    });

    // Customs Declaration Routes
    Route::prefix('customs-declaration')->group(function () {
        Route::get('/{shipmentRequestId}/view', [ShipmentRequestController::class, 'viewCustomsDeclaration'])
            ->name('factory.customs-declaration.view');
        Route::get('/{shipmentRequestId}/download', [ShipmentRequestController::class, 'downloadCustomsDeclaration'])
            ->name('factory.customs-declaration.download');
    });

    // Shipment Requests
    Route::middleware(['factory.verified'])->group(function () {
    Route::prefix('shipment-requests')->group(function () {
        Route::get('/', [ShipmentRequestController::class, 'index'])->name('shipment-requests.index');
        Route::post('/', [ShipmentRequestController::class, 'store'])->name('shipment-requests.store');
        Route::get('/marketplace', [ShipmentRequestController::class, 'marketplace'])->name('shipment-requests.marketplace');
        Route::get('/{id}', [ShipmentRequestController::class, 'show'])->name('shipment-requests.show');
        Route::post('/{id}', [ShipmentRequestController::class, 'update'])->name('shipment-requests.update');
        Route::delete('/{id}', [ShipmentRequestController::class, 'destroy'])->name('shipment-requests.destroy');
        Route::patch('/{id}/cancel', [ShipmentRequestController::class, 'cancel']);
    });

    Route::prefix('clarification-replies')->group(function () {
        Route::post('/', [ClarificationReplyController::class, 'submitClarificationReply']);
        Route::get('/shipment-request/{id}', [ClarificationController::class, 'showByShipmentRequest']);
    });
    
    Route::prefix('shipments')->group(function () {
        Route::get('',[ShipmentController::class, 'index']);
        Route::get('{id}',[ShipmentController::class, 'show']);
        Route::post('store',[ShipmentController::class, 'store']);
        Route::get('from-company/{companyId}',[ShipmentController::class, 'shipmentsFromCompany']);
        Route::post('{shipmentId}/rate', [ShipmentController::class, 'rateShipment']);
        Route::get('/company/{companyId}/ratings', [ShipmentController::class, 'companyShipmentsRatings']);

    });
    Route::get('get-companies',[CompanyController::class, 'getAllCompanies']);
    
    Route::prefix('trips')->group(function(){
        Route::get('details/{tripId}' , [TripController::class , 'getTripDetails'])->name('factory.trip');
    }); 

    // Employee management
    Route::prefix('employee')->group(function () {
        Route::get('/', [FactoryAuthController::class, 'getEmployees']);
        Route::post('/', [FactoryAuthController::class, 'registerEmployee']);
        Route::post('/{employeeId}', [FactoryAuthController::class, 'updateEmployee']);
        Route::delete('/{employeeId}', [FactoryAuthController::class, 'deleteEmployee']);
        Route::post('/{employeeId}/status', [FactoryAuthController::class, 'setEmployeeActiveStatus']);
    });

    Route::prefix('factories')->group(function () {
        Route::get('/', [FactoryProfileController::class, 'publicFactoryList']);
        Route::get('/{factoryId}', [FactoryProfileController::class, 'publicProfile']);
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
    Route::get('/materials', [TransferredMaterialController::class, 'index']);

    Route::get('/offers', [FactoryOfferController::class, 'getReceivedOffers']);
    Route::get('/shipment-requests/{requestId}/offers', [FactoryOfferController::class, 'getOffersForRequest']);
    Route::post('/offers/{offerId}/accept', [FactoryOfferController::class, 'acceptOffer']);
    Route::post('/offers/{offerId}/reject', [FactoryOfferController::class, 'rejectOffer']);

    Route::post('/send/receiver-link', [WhatsappController::class, 'sendToCustomer']);

    Route::post('/send-whatsapp', [WhatsappController::class, 'send']);
    Route::post('/send-whatsapp/group', [WhatsappController::class, 'sendGroup']);
    Route::post('/send-whatsapp/create-instance', [WhatsappController::class, 'createInstance']);
    Route::get('/send-whatsapp/QR', [WhatsappController::class, 'getQr']);
    Route::get('/send-whatsapp/check-status', [WhatsappController::class, 'checkStatus']);
   
});

