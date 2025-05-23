<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryAuthService;
use App\Helpers\ResponseHelper;
use App\Enums\AccountStatus;
use App\Http\Requests\Authentication\Factory\LoginRequest;
use App\Http\Requests\Authentication\Factory\RegisterRequest;
use App\Http\Requests\Authentication\Factory\ForgotPasswordRequest;
use App\Http\Requests\Authentication\Factory\ResetPasswordRequest;
use App\Http\Requests\Authentication\Factory\ChangePasswordRequest;
use App\Http\Requests\Authentication\Factory\UpdateProfileRequest;
use App\Http\Requests\Authentication\Factory\AddressRequest;
use App\Http\Requests\Authentication\Factory\EmployeeRequest;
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
    
        return $this->factoryAuthService->register($userData, $factoryData, $commercialRecord);
    }
    
    /**
     * Login a factory user.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        return $this->factoryAuthService->login($credentials['username'], $credentials['password']);
    }
    
    /**
     * Logout the authenticated user.
     */
    public function logout(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        return $this->factoryAuthService->logout($user);
    }
    
    /**
     * Request password reset.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        return $this->factoryAuthService->forgotPassword([
            'email' => $request->email
        ]);
    }
    
    /**
     * Reset password.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        return $this->factoryAuthService->resetPassword([
            'token' => $request->token,
            'email' => $request->email,
            'password' => $request->password,
        ]);
    }
    
    /**
     * Change password of authenticated user.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        return $this->factoryAuthService->changePassword($user, [
            'old_password' => $request->old_password,
            'new_password' => $request->new_password,
        ]);
    }
    
    /**
     * Get authenticated user profile.
     */
    public function getProfile(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        return $this->factoryAuthService->getFactoryProfile($user);
    }
    
    /**
     * Get verification status.
     */
    public function getVerificationStatus(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        return $this->factoryAuthService->getVerificationStatus($user);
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
        
        return $this->factoryAuthService->uploadCommercialRecord(
            $user->id,
            $request->file('commercial_record')
        );
    }
    
    /**
     * Submit a verification request after rejection.
     *
     * @return JsonResponse
     */
    public function submitVerificationRequest(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        return $this->factoryAuthService->submitVerificationRequest($user);
    }
    
    /**
     * Get verification history.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getVerificationHistory(Request $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        $perPage = $request->input('per_page', 10);
        
        return $this->factoryAuthService->getVerificationHistory($user, $perPage);
    }
    
    /**
     * Update authenticated user profile.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        return $this->factoryAuthService->updateProfile($user, $request->validated());
    }
    
    /**
     * Delete authenticated user account.
     */
    public function deleteAccount(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        return $this->factoryAuthService->deleteAccount($user);
    }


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
        
        return $this->factoryAuthService->addFactoryAddress(
            $user,
            $request->validated()
        );
    }
    
    /**
     * Update an existing address.
     */
    public function updateAddress(int $addressId, AddressRequest $request): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        return $this->factoryAuthService->updateFactoryAddress($user, $addressId, $request->validated());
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
    
    return $this->factoryAuthService->setAsMainAddress($user, $addressId);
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
        
        return $this->factoryAuthService->deleteFactoryAddress($user, $addressId);
    }
    
    /**
     * Get all addresses for the authenticated user's factory.
     */
    public function index(): JsonResponse
    {
        $user = Auth::guard('factory')->user();
        return $this->factoryAuthService->getAuthFactoryAddresses($user);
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
        return $this->factoryAuthService->getFactoryAddressById($user, $id);
    }
    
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
        
        return $this->factoryAuthService->registerEmployee($admin, $request);
    }
    
    /**
     * Update an employee.
     */
    public function updateEmployee(int $employeeId, EmployeeRequest $request): JsonResponse
    {
        $admin = Auth::guard('factory')->user();
        return $this->factoryAuthService->updateEmployee(
            $admin,
            $employeeId,
            $request->validated()
        );
    }
    
    /**
     * Delete an employee account.
     */
    public function deleteEmployee(int $employeeId): JsonResponse
    {
        $admin = Auth::guard('factory')->user();
        return $this->factoryAuthService->deleteEmployee($admin, $employeeId);
    }
    
    /**
     * Get all employees for factory.
     */
    public function getEmployees(Request $request): JsonResponse
    {
        $admin = Auth::guard('factory')->user();
        return $this->factoryAuthService->getEmployees($admin , $request);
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
        
        return $this->factoryAuthService->setEmployeeActiveStatus(
            $admin,
            $employeeId,
            $request->active
        );
    }
}