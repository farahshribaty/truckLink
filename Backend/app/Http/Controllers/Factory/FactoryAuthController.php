<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryAuthService;
use App\Helpers\ResponseHelper;
use App\Http\Requests\Authentication\Factory\LoginRequest;
use App\Http\Requests\Authentication\Factory\RegisterRequest;
use App\Http\Requests\Authentication\Factory\ForgotPasswordRequest;
use App\Http\Requests\Authentication\Factory\ResetPasswordRequest;
use App\Http\Requests\Authentication\Factory\ChangePasswordRequest;
use App\Http\Requests\Authentication\Factory\UpdateProfileRequest;
use App\Http\Requests\Authentication\Factory\AddressRequest;
use App\Http\Requests\Authentication\Factory\EmployeeRequest;
use App\Http\Resources\Factory\FactoryUserResource;
use App\Http\Resources\Factory\FactoryAddressResource;
use App\Http\Resources\Factory\FactoryFileResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
    public function register(RegisterRequest $request)
    {
        // Prepare user data
        $userData = [
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'user_name' => $request->user_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => $request->password,
        ];
        
        // Prepare factory data
        $factoryData = [
            'factory_name' => $request->factory_name,
        ];
        
        // Register the factory
        $result = $this->factoryAuthService->register(
            $userData,
            $factoryData,
            $request->hasFile('commercial_record') ? $request->file('commercial_record') : null
        );
        
        return ResponseHelper::success('messages.factory_registered_success', [
            'user' => new FactoryUserResource($result['user']),
            'token' => $result['token']
        ]);
    }
    
    /**
     * Login a factory user.
     */
    public function login(LoginRequest $request)
    {
        $result = $this->factoryAuthService->login(
            $request->username,
            $request->password
        );
        
        return ResponseHelper::success('messages.login_success', [
            'user' => new FactoryUserResource($result['user']),
            'factory' => $result['factory'] ? new FactoryUserResource($result['factory']) : null,
            'addresses' => $result['addresses'] ? FactoryAddressResource::collection($result['addresses']) : null,
            'token' => $result['token']
        ]);
    }
    
    /**
     * Logout the authenticated user.
     */
    public function logout()
    {
        $user = Auth::guard('factory')->user();
        
        $this->factoryAuthService->logout($user);
        
        return ResponseHelper::success('messages.logout_success');
    }
    
    /**
     * Request password reset.
     */
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        $result = $this->factoryAuthService->forgotPassword([
            'email' => $request->email
        ]);
        
        if ($result['success'] === true) {
            return ResponseHelper::success($result['message'] ?? 'messages.password_reset_link_sent', [
                'email' => $result['email'] ?? $request->email
            ]);
        } else {
            return ResponseHelper::error($result['message'] ?? 'messages.password_reset_link_failed', [
                'email' => $result['email'] ?? $request->email,
                'error' => $result['error'] ?? null
            ]);
        }
    }
    
    /**
     * Reset password.
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        $this->factoryAuthService->resetPassword([
            'token' => $request->token,
            'email' => $request->email,
            'password' => $request->password,
        ]);
        
        return ResponseHelper::success('messages.password_reset_success');
    }
    
    /**
     * Change password of authenticated user.
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        $user = Auth::guard('factory')->user();
        
        $this->factoryAuthService->changePassword($user, [
            'old_password' => $request->old_password,
            'new_password' => $request->new_password,
        ]);
        
        return ResponseHelper::success('messages.password_changed');
    }
    
    /**
     * Get authenticated user profile.
     */
    public function getProfile()
    {
        $user = Auth::guard('factory')->user();
        
        $result = $this->factoryAuthService->getFactoryProfile($user);
        
        return ResponseHelper::success('messages.profile_fetched', [
            'user' => new FactoryUserResource($result['user']),
            'factory' => $result['factory'] ? new FactoryUserResource($result['factory']) : null,
            'addresses' => $result['addresses'] ? FactoryAddressResource::collection($result['addresses']) : null,
            'commercial_records' => $result['commercial_records'] ? FactoryFileResource::collection($result['commercial_records']) : null,
            'employees' => isset($result['employees']) ? FactoryUserResource::collection($result['employees']) : null,
            'verification_status' => $result['verification_status']
        ]);
    }
    
    /**
     * Get verification status.
     */
    public function getVerificationStatus()
    {
        $user = Auth::guard('factory')->user();
        
        $result = $this->factoryAuthService->getVerificationStatus($user);
        
        return ResponseHelper::success('messages.verification_status', [
            'verification_status' => $result
        ]);
    }
    
    /**
     * Update authenticated user profile.
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = Auth::guard('factory')->user();
        
        // Prepare user data
        $userData = $request->only([
            'first_name',
            'last_name',
            'phone',
            'email',
        ]);
        
        // Prepare factory data if user is admin
        $factoryData = null;
        if ($user->is_admin && $user->factory) {
            $factoryData = $request->only([
                'factory_name',
                'address',
            ]);
        }
        
        $result = $this->factoryAuthService->updateProfile($user, $userData, $factoryData);
        
        return ResponseHelper::success('messages.profile_updated', [
            'user' => new FactoryUserResource($result['user']),
            'factory' => $result['factory'] ? new FactoryUserResource($result['factory']) : null
        ]);
    }
    
    /**
     * Delete authenticated user account.
     */
    public function deleteAccount()
    {
        $user = Auth::guard('factory')->user();
        
        $this->factoryAuthService->deleteAccount($user);
        
        return ResponseHelper::success('messages.account_deleted');
    }

    /**
     * Upload commercial record for verification.
     */
    public function uploadCommercialRecord(Request $request)
    {
        $user = Auth::guard('factory')->user();
        
        // Basic validation only - all business logic moved to service
        $request->validate([
            'commercial_record' => 'required|file',
        ]);
        
        // Call service with all business logic
        $result = $this->factoryAuthService->uploadCommercialRecord(
            $user->id,
            $request->file('commercial_record')
        );
        
        return ResponseHelper::success('messages.commercial_record_uploaded', [
            'file' => new FactoryFileResource($result['file'])
        ]);
    }
    
    /**
     * Add a new address for factory.
     */
    public function addAddress(AddressRequest $request)
    {
        $user = Auth::guard('factory')->user();
        
        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error('messages.no_factory_associated', null, [], 403);
        }
        
        $result = $this->factoryAuthService->addFactoryAddress(
            $user->factory,
            $request->only(['city_id', 'latitude', 'longitude', 'address', 'is_main'])
        );
        
        return ResponseHelper::success('messages.address_added', [
            'address' => new FactoryAddressResource($result['address'])
        ]);
    }
    
    /**
     * Update an existing address.
     */
    public function updateAddress(int $addressId, AddressRequest $request)
    {
        $user = Auth::guard('factory')->user();
        
        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error('messages.no_factory_associated', null, [], 403);
        }
        
        $result = $this->factoryAuthService->updateFactoryAddress(
            $user->factory,
            $addressId,
            $request->only(['city_id', 'latitude', 'longitude', 'address', 'is_main'])
        );
        
        return ResponseHelper::success('messages.address_updated', [
            'address' => new FactoryAddressResource($result['address'])
        ]);
    }
    
    /**
     * Delete an address.
     */
    public function deleteAddress(int $addressId)
    {
        $user = Auth::guard('factory')->user();
        
        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error('messages.no_factory_associated', null, [], 403);
        }
        
        $result = $this->factoryAuthService->deleteFactoryAddress(
            $user->factory,
            $addressId
        );
        
        return ResponseHelper::success('messages.address_deleted', [
            'new_main_address_id' => $result['new_main_address_id']
        ]);
    }
    
    /**
     * Register a new employee.
     */
    public function registerEmployee(EmployeeRequest $request)
    {
        $admin = Auth::guard('factory')->user();
        
        $result = $this->factoryAuthService->registerEmployee($admin, $request);
        
        return ResponseHelper::success('messages.employee_created', [
            'user' => new FactoryUserResource($result['user'])
        ]);
    }
    
    /**
     * Update an employee.
     */
    public function updateEmployee(int $employeeId, EmployeeRequest $request)
    {
        $admin = Auth::guard('factory')->user();
        
        // Check if user is admin
        if (!$admin->is_admin) {
            return ResponseHelper::error('messages.no_permission_update_employee', null, [], 403);
        }
        
        $result = $this->factoryAuthService->updateEmployee(
            $admin,
            $employeeId,
            $request->only([
                'user_name',
                'password',
                'first_name',
                'last_name',
                'phone',
                'email',
            ])
        );
        
        return ResponseHelper::success('messages.employee_updated', [
            'user' => new FactoryUserResource($result['user'])
        ]);
    }
    
    /**
     * Delete an employee account.
     */
    public function deleteEmployee(int $employeeId)
    {
        $admin = Auth::guard('factory')->user();
        
        // Check if user is admin
        if (!$admin->is_admin) {
            return ResponseHelper::error('messages.no_permission_delete_employee', null, [], 403);
        }
        
        $this->factoryAuthService->deleteEmployee($admin, $employeeId);
        
        return ResponseHelper::success('messages.employee_deleted');
    }
    
    /**
     * Get all employees for factory.
     */
    public function getEmployees()
    {
        $admin = Auth::guard('factory')->user();
        
        // Check if user is admin
        if (!$admin->is_admin) {
            return ResponseHelper::error('messages.no_permission_view_employees', null, [], 403);
        }
        
        $result = $this->factoryAuthService->getEmployees($admin);
        
        return ResponseHelper::success('messages.employees_fetched', [
            'employees' => FactoryUserResource::collection($result['employees'])
        ]);
    }
    
    /**
     * Set employee active status.
     */
    public function setEmployeeActiveStatus(int $employeeId, Request $request)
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
        
        return ResponseHelper::success('messages.employee_status_updated', [
            'user' => new FactoryUserResource($result['user'])
        ]);
    }
}