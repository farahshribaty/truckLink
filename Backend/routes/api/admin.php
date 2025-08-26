<?php

namespace api;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminFactoryManagementController;
use App\Http\Controllers\Admin\FactoryVerificationController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\CompanyManagementController;
use App\Http\Controllers\Admin\ShipmentRequestController;
use App\Http\Controllers\Admin\AdminProductImageController;
use App\Http\Controllers\TransferredMaterialController;
use App\Http\Controllers\Admin\AdminCityController;
use App\Http\Controllers\Admin\ComplaintController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShippingOfferController;
use App\Http\Controllers\Admin\TripController;
use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ShippingCompany\ClarificationController;

Route::prefix('admin/factories')->middleware(['smart.auth:api'])->group(function () {

    Route::get('/', [AdminFactoryManagementController::class, 'getAllFactoriesNoFileFilter'])->name('admin.factories');
    Route::get('all-shipment-request/{factoryId}', [AdminFactoryManagementController::class, 'getFactoryRequests']);
    Route::get('all-shipments/{factoryId}', [AdminFactoryManagementController::class, 'getFactoryShipments']);
    Route::get('/pending-verification', [FactoryVerificationController::class, 'getPendingVerifications']);
    Route::get('/{factoryId}', [AdminFactoryManagementController::class, 'getFactoryDetails']);
    Route::post('/{factoryId}/verify', [FactoryVerificationController::class, 'verifyFactory']);
    Route::post('change-accounts-status' , [AdminFactoryManagementController::class , 'changeStatus']);
    
    Route::post('/users/{userId}/block', [AdminFactoryManagementController::class, 'blockUser']);
    Route::post('/users/{userId}/unblock', [AdminFactoryManagementController::class, 'unblockUser']);

    Route::post('/{factoryId}/status', [AdminFactoryManagementController::class, 'updateFactoryStatus']);
    Route::get('/{factoryId}/rejections', [FactoryVerificationController::class, 'getRejectionHistory']);
    Route::get('/export/csv', [AdminFactoryManagementController::class, 'exportFactoriesData']);
    Route::get('{id}/statistics', [AdminFactoryManagementController::class, 'getFactoryStatistics']);
    Route::get('/commercial-record/pending-updates', [FactoryVerificationController::class, 'getPendingCommercialRecordUpdates']);

    Route::get('/{factoryId}/commercial-records', [FactoryVerificationController::class, 'getFactoryCommercialRecords']);
    Route::get('/documents/{fileId}/view', [AdminFactoryManagementController::class, 'viewFactoryDocument']);
    Route::get('/documents/{fileId}/download', [AdminFactoryManagementController::class, 'downloadFactoryDocument']);
    
    // Factory users
    // Route::get('/users', [AdminFactoryManagementController::class, 'getAllFactoryUsers']);
    // Route::get('/users/{userId}', [AdminFactoryManagementController::class, 'getFactoryUserDetails']);
    
    Route::get('/{factoryId}/employees', [AdminFactoryManagementController::class, 'getFactoryEmployees']);
    
    Route::get('/{factoryId}/notifications', [AdminFactoryManagementController::class, 'getFactoryNotifications']);
    Route::post('/{factoryId}/notifications', [AdminFactoryManagementController::class, 'sendFactoryNotification']);
    Route::post('/users/{userId}/notifications', [AdminFactoryManagementController::class, 'sendEmployeeNotification']);
    Route::get('/{factoryId}/addresses', [AdminFactoryManagementController::class, 'getFactoryAddresses']);
});

Route::prefix('admin/companies')->middleware(['smart.auth:api'])->group(function () {
    Route::get('/', [CompanyManagementController::class , 'getAllCompanies'])->name('admin.companies');;
    Route::get('details/{companyId}', [CompanyManagementController::class , 'getCompanyDetails']);
    Route::post('{companyId}/edit-profile', [CompanyManagementController::class , 'updateCompanyProfile']);
    Route::get('{companyId}/offers', [CompanyManagementController::class , 'getCompanyOffers']);
    Route::get('{companyId}/offers/{offerId}', [CompanyManagementController::class , 'getCompanyOffer']);
    Route::get('{companyId}/shipments', [CompanyManagementController::class , 'getCompanyShipments']);
    Route::get('{companyId}/shipments/{shipmentId}', [CompanyManagementController::class , 'getCompanyShipment']);
    Route::get('pending-verification', [CompanyManagementController::class, 'verificationsRequests']);
    Route::get('pending-verification/{id}', [CompanyManagementController::class, 'verificationsRequest']);
    Route::get('verification-documents/{companyId}', [CompanyManagementController::class, 'showVerificationDocuments']);
    Route::post('verification-requests/{id}/accept', [CompanyManagementController::class, 'acceptVerificationRequest']);
    Route::post('verification-requests/{id}/reject', [CompanyManagementController::class, 'rejectVerificationRequest']);
    Route::get('/documents/{fileId}/view', [CompanyManagementController::class, 'viewCompanyDocument']);
    Route::post('change-accounts-status' , [CompanyManagementController::class , 'changeStatus']);
    
    Route::prefix('invoice')->group(function() {
        Route::post('change-status/{invoiceId}' , [ShipmentController::class , 'changeInvoiceStatus']);
    });
});

Route::prefix('admin/shipment-requests')->middleware(['smart.auth:api'])->group(function () {
    Route::get('/', [ShipmentRequestController::class, 'index']);
    Route::get('/details/{id}', [ShipmentRequestController::class, 'show']);
    Route::get('/marketplace', [ShipmentRequestController::class, 'marketPlace']);

});
Route::prefix('admin/customs-declaration')->middleware(['smart.auth:api'])->group(function () {
    Route::get('/{shipmentRequestId}/view', [ShipmentRequestController::class, 'viewCustomsDeclaration'])
        ->name('admin.customs-declaration.view');
    Route::get('/{shipmentRequestId}/download', [ShipmentRequestController::class, 'downloadCustomsDeclaration'])
        ->name('admin.customs-declaration.download');
});

Route::prefix('admin/clarifications')->middleware(['smart.auth:api'])->group(function () {
    Route::get('/shipment-request/{id}', [ClarificationController::class, 'showByShipmentRequest']);
});

Route::prefix('admin/product-images')->middleware(['smart.auth:api'])->group(function () {
    Route::get('/{itemId}/view', [AdminProductImageController::class, 'viewProductImage']);
    Route::get('/{itemId}/download', [AdminProductImageController::class, 'downloadProductImage']);
});

Route::prefix('admin/auth')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login']);
    Route::post('/forgot-password', [AdminAuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AdminAuthController::class, 'resetPassword']);
    
    Route::middleware(['smart.auth:api'])->group(function () {
        Route::get('/profile', [AdminAuthController::class, 'getProfile']);
        Route::post('/profile', [AdminAuthController::class, 'updateProfile']);
        Route::post('/change-password', [AdminAuthController::class, 'changePassword']);
        Route::post('/logout', [AdminAuthController::class, 'logout']);
        Route::get('/check', [AdminAuthController::class, 'checkAuth']);

        // Super admin management (only for super admins) --//impotent maybe I will delete this section
        // Route::middleware('super.admin')->group(function () {
        Route::post('/create', [AdminAuthController::class, 'createAdmin']);
        Route::post('/update/{adminId}', [AdminAuthController::class, 'updateAdmin'])->name('admin.update');
        Route::get('/admins', [AdminAuthController::class, 'getAllAdmins']);
        Route::delete('/admins/{adminId}', [AdminAuthController::class, 'deleteAdmin']);
        // });
    });
});

Route::prefix('/admin')->middleware(['smart.auth:api'])->group(function () {
    Route::apiResource('materials', TransferredMaterialController::class);
    Route::post('/materials/{materialId}', [TransferredMaterialController::class, 'update']);
    Route::get('/cities', [AdminCityController::class, 'index']);
    Route::post('/cities', [AdminCityController::class, 'store']);
    Route::match(['put', 'patch'], '/cities/{id}', [AdminCityController::class, 'update']);
    Route::delete('/cities/{id}', [AdminCityController::class, 'destroy']);
    Route::get('/all-cities', [AdminCityController::class, 'allCities']);
    Route::get('dashboard' , [DashboardController::class , 'index']);
    Route::get('notifications' , [NotificationController::class , 'getAllForAdmin']);
    Route::post('device-token', [AdminAuthController::class, 'saveToken']);


    Route::prefix('complaint-types')->group(function () {
        Route::get('/', [ComplaintController::class, 'complaintTypes']);
    });
    Route::prefix('complaints')->group(function () {
        Route::get('/', [ComplaintController::class, 'index']);
        Route::get('{complaint}', [ComplaintController::class, 'show']);
        Route::post('{complaint}/status', [ComplaintController::class, 'updateStatus']);
        Route::delete('{complaint}', [ComplaintController::class, 'destroy']);
    });

});

Route::prefix('admin/offers')->middleware(['smart.auth:api'])->group(function () {
    Route::get('/', [ShippingOfferController::class, 'index']);
    Route::get('/{offerId}', [ShippingOfferController::class, 'show']);
    Route::get('/by-shipment-request/{shipmentRequestId}', [ShippingOfferController::class, 'getByShipmentRequest']);
    Route::post('/', [ShippingOfferController::class, 'store']);
    Route::put('/{offerId}', [ShippingOfferController::class, 'update']);
    Route::patch('/{offerId}', [ShippingOfferController::class, 'update']);
    Route::delete('/{offerId}', [ShippingOfferController::class, 'destroy']);
});

Route::prefix('admin/trips')->name('admin.trips.')->middleware(['smart.auth:api'])->group(function () {
    Route::get('/', [TripController::class, 'index']);
    Route::get('/{id}', [TripController::class, 'show']);
    Route::get('/{tripId}/shipments', [TripController::class, 'getTripShipments']);
});

Route::prefix('admin/shipments')->middleware(['smart.auth:api'])->group(function () {
    Route::get('/', [ShipmentController::class, 'index']);
    Route::get('/{id}', [ShipmentController::class, 'show']);
    Route::get('/{id}/ratings', [ShipmentController::class, 'ratings']);
    Route::get('/{id}/average-rating', [ShipmentController::class, 'averageRating']);
    Route::get('/company/{companyId}/ratings', [ShipmentController::class, 'companyShipmentsRatings']);
});

Route::prefix('admin/settings')->middleware(['smart.auth:api'])->group(function () {
    Route::get('/', [SettingController::class, 'index']);
    Route::get('/{key}', [SettingController::class, 'show']);
    Route::patch('/{key}', [SettingController::class, 'update']);
});