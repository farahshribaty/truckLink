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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Validation\ValidationException;

class FactoryAuthController extends Controller
{
    protected $factoryAuthService;
    
    /**
     * Create a new controller instance.
     *
     * @param FactoryAuthService $factoryAuthService
     */
    public function __construct(FactoryAuthService $factoryAuthService)
    {
        $this->factoryAuthService = $factoryAuthService;
    }
    
    /**
     * Register a new factory account.
     *
     * @param RegisterRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(RegisterRequest $request)
    {
        try {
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
                // 'contact_person' => $request->contact_person,
            ];
            
            // Register the factory
            $result = $this->factoryAuthService->register(
                $userData,
                $factoryData,
                $request->hasFile('commercial_record') ? $request->file('commercial_record') : null
            );
            
            return ResponseHelper::success('messages.factory_registered_success', [
                'user' => $result['user'],
                'factory' => $result['factory'],
                'token' => $result['token']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factory_registration_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Login a factory user.
     *
     * @param LoginRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(LoginRequest $request)
    {
        try {
            $result = $this->factoryAuthService->login(
                $request->username,
                $request->password
            );
            
            return ResponseHelper::success('messages.login_success', $result);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.login_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Logout the authenticated user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        try {
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->logout($user);
            
            return ResponseHelper::success('messages.logout_success');
        } catch (Exception $e) {
            return ResponseHelper::error('messages.logout_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Request password reset.
     *
     * @param ForgotPasswordRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        try {
            $result = $this->factoryAuthService->forgotPassword([
                'email' => $request->email
            ]);
            
            // Check if the message indicates success (contains specific success text)
            $isSuccessMessage = str_contains($result['message'] ?? '', 'تم إرسال رابط') || 
                               str_contains($result['message'] ?? '', 'sent successfully');
            
            // Force success status to match the message content
            if ($isSuccessMessage) {
                return ResponseHelper::success('messages.password_reset_link_sent', ['email' => $result['email'] ?? $request->email]);
            } else {
                return ResponseHelper::error('messages.password_reset_link_failed', ['email' => $request->email]);
            }
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.password_reset_request_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Reset password.
     *
     * @param ResetPasswordRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        try {
            $result = $this->factoryAuthService->resetPassword([
                'token' => $request->token,
                'email' => $request->email,
                'password' => $request->password,
            ]);
            
            // Check if the message indicates success (contains specific success text)
            $isSuccessMessage = str_contains($result['message'] ?? '', 'تم إعادة تعيين') || 
                               str_contains($result['message'] ?? '', 'reset successfully');
            
            // Force success status to match the message content
            if ($isSuccessMessage) {
                return ResponseHelper::success('messages.password_reset_success');
            } else {
                return ResponseHelper::error('messages.password_reset_failed');
            }
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.password_reset_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Change password of authenticated user.
     *
     * @param ChangePasswordRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        try {
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->changePassword($user, [
                'old_password' => $request->old_password,
                'new_password' => $request->new_password,
            ]);
            
            return ResponseHelper::success('messages.password_changed');
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.password_change_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get authenticated user profile.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile()
    {
        try {
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->getFactoryProfile($user);
            
            return ResponseHelper::success('messages.profile_fetched', $result);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.profile_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get verification status.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getVerificationStatus()
    {
        try {
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->getVerificationStatus($user);
            
            return ResponseHelper::success('messages.verification_status', $result);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.verification_status_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Update authenticated user profile.
     *
     * @param UpdateProfileRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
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
                    // 'contact_person',
                    'address',
                ]);
            }
            
            $result = $this->factoryAuthService->updateProfile($user, $userData, $factoryData);
            
            return ResponseHelper::success('messages.profile_updated', [
                'user' => $result['user'],
                'factory' => $result['factory']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.profile_update_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Delete authenticated user account.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteAccount()
    {
        try {
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->deleteAccount($user);
            
            return ResponseHelper::success('messages.account_deleted');
        } catch (Exception $e) {
            return ResponseHelper::error('messages.account_deletion_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Upload commercial record for verification.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadCommercialRecord(Request $request)
    {
        try {
            $user = Auth::guard('factory')->user();
            
            // Validate request
            $request->validate([
                'commercial_record' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            ]);
            
            $file = $this->factoryAuthService->uploadCommercialRecord(
                $user->id,
                $request->file('commercial_record')
            );
            
            return ResponseHelper::success('messages.commercial_record_uploaded', ['file' => $file]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.commercial_record_upload_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Add a new address for factory.
     *
     * @param AddressRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function addAddress(AddressRequest $request)
    {
        try {
            $user = Auth::guard('factory')->user();
            
            // Check if user has a factory
            if (!$user->factory) {
                return ResponseHelper::error('messages.no_factory_associated', null, [], 403);
            }
            
            $result = $this->factoryAuthService->addFactoryAddress(
                $user->factory,
                $request->only(['city_id', 'latitude', 'longitude', 'address', 'is_main'])
            );
            
            return ResponseHelper::success('messages.address_added', ['address' => $result['address']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.address_add_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Update an existing address.
     *
     * @param int $addressId
     * @param AddressRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateAddress(int $addressId, AddressRequest $request)
    {
        try {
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
            
            return ResponseHelper::success('messages.address_updated', ['address' => $result['address']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.address_update_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Delete an address.
     *
     * @param int $addressId
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteAddress(int $addressId)
    {
        try {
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
        } catch (Exception $e) {
            return ResponseHelper::error('messages.address_deletion_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Register a new employee.
     *
     * @param EmployeeRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function registerEmployee(EmployeeRequest $request)
    {
        try {
            $admin = Auth::guard('factory')->user();
            $result = $this->factoryAuthService->registerEmployee($admin, $request);
            
            return ResponseHelper::success('messages.employee_created', ['user' => $result['user']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.employee_creation_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Update an employee.
     *
     * @param int $employeeId
     * @param EmployeeRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateEmployee(int $employeeId, EmployeeRequest $request)
    {
        try {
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
            
            return ResponseHelper::success('messages.employee_updated', ['user' => $result['user']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.employee_update_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Delete an employee account.
     *
     * @param int $employeeId
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteEmployee(int $employeeId)
    {
        try {
            $admin = Auth::guard('factory')->user();
            
            // Check if user is admin
            if (!$admin->is_admin) {
                return ResponseHelper::error('messages.no_permission_delete_employee', null, [], 403);
            }
            
            $result = $this->factoryAuthService->deleteEmployee(
                $admin,
                $employeeId
            );
            
            return ResponseHelper::success('messages.employee_deleted');
        } catch (Exception $e) {
            return ResponseHelper::error('messages.employee_deletion_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get all employees for factory.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getEmployees()
    {
        try {
            $admin = Auth::guard('factory')->user();
            
            // Check if user is admin
            if (!$admin->is_admin) {
                return ResponseHelper::error('messages.no_permission_view_employees', null, [], 403);
            }
            
            $result = $this->factoryAuthService->getEmployees($admin);
            
            return ResponseHelper::success('messages.employees_fetched', $result);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.employees_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Set employee active status.
     *
     * @param int $employeeId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function setEmployeeActiveStatus(int $employeeId, Request $request)
    {
        try {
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
            
            return ResponseHelper::success('messages.employee_status_updated', ['user' => $result['user']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.employee_status_update_failed', null, ['error' => $e->getMessage()]);
        }
    }
}