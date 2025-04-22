<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAuthService;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\Admin\LoginRequest;
use App\Http\Requests\Admin\CreateSuperAdminRequest;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Http\Requests\Admin\ChangePasswordRequest;
use App\Http\Requests\Admin\ForgotPasswordRequest;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Http\Requests\Admin\ToggleAdminStatusRequest;

class AdminAuthController extends Controller
{
    protected $adminAuthService;
    
    /**
     * Create a new controller instance.
     *
     * @param AdminAuthService $adminAuthService
     */
    public function __construct(AdminAuthService $adminAuthService)
    {
        $this->adminAuthService = $adminAuthService;
    }
    
    /**
     * Login a super admin.
     *
     * @param LoginRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(LoginRequest $request)
    {
        try {
            $validated = $request->validated();
            
            $result = $this->adminAuthService->login(
                $validated['email'],
                $validated['password']
            );
            
            return ResponseHelper::success('messages.login_success', [
                'user' => $result['user'],
                'token' => $result['token']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.login_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Logout the authenticated admin.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        try {
            $user = Auth::guard('api')->user();
            
            $result = $this->adminAuthService->logout($user);
            
            return ResponseHelper::success('messages.logout_success');
        } catch (Exception $e) {
            return ResponseHelper::error('messages.logout_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Create a new super admin.
     *
     * @param CreateSuperAdminRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createSuperAdmin(CreateSuperAdminRequest $request)
    {
        try {
            $validated = $request->validated();
            
            $result = $this->adminAuthService->createSuperAdmin($validated);
            
            return ResponseHelper::success('messages.super_admin_created', [
                'user' => $result['user']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.super_admin_creation_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Update the authenticated admin's profile.
     *
     * @param UpdateProfileRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $user = Auth::guard('api')->user();
            $validated = $request->validated();
            
            $result = $this->adminAuthService->updateProfile($user, $validated);
            
            return ResponseHelper::success('messages.profile_updated', [
                'user' => $result['user']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.profile_update_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Change the authenticated admin's password.
     *
     * @param ChangePasswordRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        try {
            $user = Auth::guard('api')->user();
            $validated = $request->validated();
            
            $result = $this->adminAuthService->changePassword(
                $user,
                $validated['current_password'],
                $validated['password']
            );
            
            return ResponseHelper::success('messages.password_changed');
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.password_change_failed', null, ['error' => $e->getMessage()]);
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
            $validated = $request->validated();
            
            $result = $this->adminAuthService->forgotPassword($validated['email']);
            
            // التحقق مما إذا كانت الرسالة تشير إلى نجاح
            $isSuccessMessage = str_contains($result['message'] ?? '', 'تم إرسال رابط') || 
                               str_contains($result['message'] ?? '', 'sent to your email');
            
            // إجبار وضع النجاح على مطابقة محتوى الرسالة
            if (isset($result['success']) && $result['success'] === true || $isSuccessMessage) {
                return ResponseHelper::success(
                    'messages.password_reset_link_sent',
                    ['email' => $result['email'] ?? $validated['email']]
                );
            } else {
                return ResponseHelper::error(
                    'messages.password_reset_link_failed',
                    ['email' => $validated['email']]
                );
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
            $validated = $request->validated();
            
            $result = $this->adminAuthService->resetPassword(
                $validated['email'],
                $validated['token'],
                $validated['password']
            );
            
            // التحقق مما إذا كانت الرسالة تشير إلى نجاح
            $isSuccessMessage = str_contains($result['message'] ?? '', 'تم إعادة تعيين') || 
                               str_contains($result['message'] ?? '', 'reset successfully');
            
            // إجبار وضع النجاح على مطابقة محتوى الرسالة
            if (isset($result['success']) && $result['success'] === true || $isSuccessMessage) {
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
     * Get all super admins.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllAdmins()
    {
        try {
            $result = $this->adminAuthService->getAllAdmins();
            
            return ResponseHelper::success('messages.admins_fetched', [
                'admins' => $result['admins']
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.admins_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Toggle admin active status.
     *
     * @param int $adminId
     * @param ToggleAdminStatusRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleAdminStatus(int $adminId, ToggleAdminStatusRequest $request)
    {
        try {
            $validated = $request->validated();
            
            $result = $this->adminAuthService->toggleAdminStatus(
                $adminId,
                $validated['is_active']
            );
            
            return ResponseHelper::success('messages.admin_status_toggled', [
                'admin' => $result['admin']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.admin_status_toggle_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Delete an admin.
     *
     * @param int $adminId
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteAdmin(int $adminId)
    {
        try {
            $result = $this->adminAuthService->deleteAdmin($adminId);
            
            return ResponseHelper::success('messages.admin_deleted');
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::error('messages.admin_deletion_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get authenticated admin profile.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile()
    {
        try {
            $user = Auth::guard('api')->user();
            
            if (!$user) {
                return ResponseHelper::unauthenticated();
            }
            
            return ResponseHelper::success('messages.profile_fetched', ['user' => $user]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.profile_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Check if a user is already authenticated.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkAuth()
    {
        try {
            $user = Auth::guard('api')->user();
            
            if (!$user) {
                return ResponseHelper::unauthenticated();
            }
            
            return ResponseHelper::success('messages.user_authenticated', ['user' => $user]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.authentication_check_failed', null, ['error' => $e->getMessage()]);
        }
    }
}