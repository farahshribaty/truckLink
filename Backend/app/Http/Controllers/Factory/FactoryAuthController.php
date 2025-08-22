<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryAuthService;
use App\Helpers\ResponseHelper;
use App\Enums\AccountStatus;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Authentication\Factory\LoginRequest;
use App\Http\Requests\Authentication\Factory\RegisterRequest;
use App\Http\Requests\Authentication\Factory\ForgotPasswordRequest;
use App\Http\Requests\Authentication\Factory\ResetPasswordRequest;
use App\Http\Requests\Authentication\Factory\ChangePasswordRequest;
use App\Http\Requests\Authentication\Factory\UpdateProfileRequest;
use App\Http\Requests\Authentication\Factory\AddressRequest;
use App\Http\Requests\Authentication\Factory\EmployeeRequest;
use App\Filters\VerificationRequestFilter;
use App\Filters\EmployeeFilter;
use App\Filters\FactoryAddressFilter;
use App\Filters\FactoryFileFilter;
use App\Http\Requests\SaveDeviceTokenRequest;
use App\Http\Resources\Admin\FactoryResource;
use App\Http\Resources\Factory\FactoryProfileResource;
use App\Http\Resources\Factory\FactoryUserResource;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;

class FactoryAuthController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(private FactoryAuthService $factoryAuthService)
    {
    }
    
    /**
     * Register a new factory account.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $userData = $request->userData(); 
        $factoryData = $request->factoryData();
        $commercialRecord = $request->file('commercial_record');
    
        $result = $this->factoryAuthService->register($userData, $factoryData, $commercialRecord);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], $result['data'] ?? null, ['error_type' => $result['error_type'] ?? null, 'errors' => $result['errors'] ?? null]);
    }
    
    /**
     * Login a factory user.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            [$user , $token] = $this->factoryAuthService->login($credentials['username'], $credentials['password']);
            return ResponseHelper::success('messages.login_success' ,['user' => FactoryUserResource::make($user) , 'accessToken' => $token]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.login_failed' , $e->getMessage());
        }
    }
    
    /**
     * Logout the authenticated user.
     */
    public function logout(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->logout($user);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Request password reset.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $result = $this->factoryAuthService->forgotPassword([
            'email' => $request->email
        ]);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'] ?? null)
            : ResponseHelper::error($result['message'], $result['data'] ?? null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Reset password.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $result = $this->factoryAuthService->resetPassword([
            'token' => $request->token,
            'email' => $request->email,
            'password' => $request->password,
        ]);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type'] ?? null]);
    }
    
    /**
     * Change password of authenticated user.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->changePassword($user, [
            'old_password' => $request->old_password,
            'new_password' => $request->new_password,
        ]);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Get authenticated user profile.
     */
    public function getProfile()
    {
        try {
            $user = Auth::guard('factory')->user();
            $profile = $this->factoryAuthService->getFactoryProfile($user);  
            return ResponseHelper::success('messages.profile_fetched', FactoryProfileResource::make($profile));
        } catch (Exception $e) {
            Log::error('Factory profile error: ' . $e->getMessage());
            return ResponseHelper::error('messages.profile_fetch_failed', errors: $e->getMessage());
        }
    }
    
    /**
     * Get verification status.
     */
    public function getVerificationStatus(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->getVerificationStatus($user);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Upload commercial record for verification.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadCommercialRecord(Request $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        
        // Validate the request
        $request->validate([
            'commercial_record' => 'required|file|max:10240', // 10MB max
        ]);
        
        $result = $this->factoryAuthService->uploadCommercialRecord(
            $user->id,
            $request->file('commercial_record')
        );
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], $result['data'] ?? null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Submit a verification request after rejection.
     *
     * @return JsonResponse
     */
    public function submitVerificationRequest(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->submitVerificationRequest($user);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Get verification history with advanced filtering.
     * 
     * Available filters:
     * - status: pending, approved, rejected
     * - date_from: Y-m-d format (filtering by submitted_at)
     * - date_to: Y-m-d format (filtering by submitted_at)
     * - sort: date_asc, date_desc, processed_asc, processed_desc, status_asc, status_desc
     * - perPage: number of items per page (default: 10)
     * 
     * Example: GET /verification-history?status=pending&date_from=2024-01-01&sort=date_desc&perPage=5
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getVerificationHistory(Request $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $filter = new VerificationRequestFilter($request);
        
        $result = $this->factoryAuthService->getVerificationHistory($user, $filter);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Update authenticated user profile.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->updateProfile($user, $request->validated());
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type'], 'errors' => $result['errors'] ?? null]);
    }
    
    /**
     * Delete authenticated user account.
     */
    public function deleteAccount(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->deleteAccount($user);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }

    // ==================== Factory Address Methods ====================

    /**
     * Add a new address for factory.
     */
    public function addAddress(AddressRequest $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        
        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error('messages.no_factory_associated', null, ['error_type' => 'no_factory_associated'], 403);
        }
        
        $result = $this->factoryAuthService->addFactoryAddress(
            $user,
            $request->validated()
        );
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Update an existing address.
     */
    public function updateAddress(int $addressId, AddressRequest $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->updateFactoryAddress($user, $addressId, $request->validated());
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Set an address as the main address.
     *
     * @param int $addressId
     * @return JsonResponse
     */
    public function setAsMainAddress(int $addressId): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        
        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error('messages.no_factory_associated', null, ['error_type' => 'no_factory_associated'], 403);
        }
        
        $result = $this->factoryAuthService->setAsMainAddress($user, $addressId);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Delete an address.
     */
    public function deleteAddress(int $addressId): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        
        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error('messages.no_factory_associated', null, ['error_type' => 'no_factory_associated'], 403);
        }
        
        $result = $this->factoryAuthService->deleteFactoryAddress($user, $addressId);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'] ?? null)
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Get all addresses for the authenticated user's factory with advanced filtering.
     * 
     * Available filters:
     * - is_main: true/false (filter main addresses)
     * - city_id: city ID
     * - search: search in address, street, building_number, city name
     * - sort: address_asc, address_desc, city_asc, city_desc, main_first, created_asc, created_desc
     * - perPage: number of items per page (default: 10)
     * 
     * Example: GET /addresses?city_id=1&is_main=true&sort=main_first&perPage=20
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $filter = new FactoryAddressFilter($request);
        
        $result = $this->factoryAuthService->getAuthFactoryAddresses($user, $filter);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Get a specific address by ID.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->getFactoryAddressById($user, $id);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }

    // ========================= EMPLOYEE MANAGEMENT =========================
    
    /**
     * Register a new employee.
     */
    public function registerEmployee(EmployeeRequest $request): JsonResponse
    {
        $admin = Auth::guard('factory')->user();
        
        // Check if admin is verified based on account status
        if ($admin->account_status !== AccountStatus::VERIFIED->value) {
            return ResponseHelper::error(
                'messages.factory_not_verified',
                null,
                ['error_type' => 'factory_not_verified'],
                403
            );
        }
        
        $result = $this->factoryAuthService->registerEmployee($admin, $request);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Update an employee.
     */
    public function updateEmployee(int $employeeId, EmployeeRequest $request): JsonResponse
    {
        $admin = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->updateEmployee(
            $admin,
            $employeeId,
            $request->validated()
        );
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type'], 'errors' => $result['errors'] ?? null]);
    }
    
    /**
     * Delete an employee account.
     */
    public function deleteEmployee(int $employeeId): JsonResponse
    {
        $admin = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->deleteEmployee($admin, $employeeId);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Get all employees for factory with advanced filtering and search.
     * 
     * Available filters:
     * - status: active, pending, suspended, blocked, verified
     * - search: search in first_name, last_name, user_name, email, phone
     * - sort: name_asc, name_desc, email_asc, email_desc, username_asc, username_desc, 
     *         created_asc, created_desc, status_asc, status_desc
     * - perPage: number of items per page (default: 10)
     * 
     * Example: GET /employees?search=ahmed&status=active&sort=name_asc&perPage=15
     */
    public function getEmployees(Request $request): JsonResponse
    {
        $admin = Auth::guard('factory')->user();
        $filter = new EmployeeFilter($request);
        
        $result = $this->factoryAuthService->getEmployees($admin, $filter);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }
    
    /**
     * Set employee active status.
     */
    public function setEmployeeActiveStatus(int $employeeId, Request $request): JsonResponse
    {
        $admin = Auth::guard('factory')->user();
        
        // Validate request
        $request->validate([
            'active' => 'required|boolean',
        ]);
        
        $result = $this->factoryAuthService->setEmployeeActiveStatus(
            $admin,
            $employeeId,
            $request->active
        );
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }

    // ========================= FILE MANAGEMENT =========================

    /**
     * Get all factory files with advanced filtering.
     * 
     * Available filters:
     * - file_type: commercial_register, other
     * - date_from: Y-m-d format (filtering by created_at)
     * - date_to: Y-m-d format (filtering by created_at)
     * - search: search in original_name, file_name
     * - sort: name_asc, name_desc, size_asc, size_desc, type_asc, type_desc, created_asc, created_desc
     * - perPage: number of items per page (default: 10)
     * 
     * Example: GET /files?file_type=commercial_register&date_from=2024-01-01&sort=created_desc&perPage=25
     */
    public function getFactoryFiles(Request $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $filter = new FactoryFileFilter($request);
        
        $result = $this->factoryAuthService->getFactoryFiles($user, $filter);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }

    /**
     * Get commercial records only with filtering.
     * 
     * Same parameters as getFactoryFiles but limited to commercial register files only.
     * 
     * Example: GET /commercial-records?sort=created_desc&perPage=10
     */
    public function getCommercialRecords(Request $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $filter = new FactoryFileFilter($request);
        
        $result = $this->factoryAuthService->getCommercialRecordsWithFilter($user, $filter);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }

    /**
     * Delete a document/file.
     * 
     * This method handles both regular files and commercial records with proper verification logic.
     */
    public function deleteDocument(int $fileId): JsonResponse
    {
        $result = $this->factoryAuthService->deleteDocument($fileId);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'] ?? null)
            : ResponseHelper::error($result['message'], $result['data'] ?? null, ['error_type' => $result['error_type']]);
    }

    // ========================= STATISTICS =========================

    /**
     * Get factory statistics and analytics.
     */
    public function getFactoryStatistics(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $result = $this->factoryAuthService->getFactoryStatistics($user);
        
        return $result['success'] 
            ? ResponseHelper::success($result['message'], $result['data'])
            : ResponseHelper::error($result['message'], null, ['error_type' => $result['error_type']]);
    }

    public function saveToken(SaveDeviceTokenRequest $request)
    {
        $user = auth('factory')->user(); 
        $deviceToken = $this->factoryAuthService->save($user,$request->token,$request->platform,$request->device_id);

        return ResponseHelper::success('messages.device_token_saved' , $deviceToken);
    }
}