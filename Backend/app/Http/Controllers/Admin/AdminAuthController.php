<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\Admin\AdminCreationFailedException;
use App\Exceptions\Admin\AdminDeletionFailedException;
use App\Exceptions\Admin\AdminsFetchFailedException;
use App\Exceptions\Admin\AdminStatusToggleFailedException;
use App\Exceptions\Admin\LoginFailedException;
use App\Exceptions\Admin\LogoutFailedException;
use App\Exceptions\Admin\PasswordChangeFailedException;
use App\Exceptions\Admin\PasswordResetFailedException;
use App\Exceptions\Admin\PasswordResetRequestFailedException;
use App\Exceptions\Admin\ProfileUpdateFailedException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminResource;
use App\Services\Admin\AdminAuthService;
use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\Admin\LoginRequest;
use App\Http\Requests\Admin\CreateSuperAdminRequest;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Http\Requests\Admin\ChangePasswordRequest;
use App\Http\Requests\Admin\ForgotPasswordRequest;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Http\Requests\Admin\ToggleAdminStatusRequest;

class AdminAuthController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(private AdminAuthService $adminAuthService)
    {
    }
    
    /**
     * Login a super admin.
     */
    public function login(LoginRequest $request)
    {
        $loginData = $this->adminAuthService->login(
            $request->validated('email'),
            $request->validated('password')
        );
        
        return ResponseHelper::success('messages.login_success', [
            'user' => new AdminResource($loginData['user']),
            'token' => $loginData['token']
        ]);
    }
    
    /**
     * Logout the authenticated admin.
     */
    public function logout()
    {
        $user = Auth::guard('api')->user();
        $this->adminAuthService->logout($user);
        
        return ResponseHelper::success('messages.logout_success');
    }
    
    /**
     * Create a new super admin.
     */
    public function createSuperAdmin(CreateSuperAdminRequest $request)
    {
        $adminData = $this->adminAuthService->createSuperAdmin($request->validated());
        
        return ResponseHelper::success('messages.super_admin_created', [
            'user' => new AdminResource($adminData['user'])
        ]);
    }
    
    /**
     * Update the authenticated admin's profile.
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = Auth::guard('api')->user();
        $updatedData = $this->adminAuthService->updateProfile($user, $request->validated());
        
        return ResponseHelper::success('messages.profile_updated', [
            'user' => new AdminResource($updatedData['user'])
        ]);
    }
    
    /**
     * Change the authenticated admin's password.
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        $user = Auth::guard('api')->user();
        $this->adminAuthService->changePassword(
            $user,
            $request->validated('current_password'),
            $request->validated('password')
        );
        
        return ResponseHelper::success('messages.password_changed');
    }
    
    /**
     * Request password reset.
     */
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        $email = $request->validated('email');
        $result = $this->adminAuthService->forgotPassword($email);
        
        return ResponseHelper::success(
            'messages.password_reset_link_sent',
            ['email' => $result['email'] ?? $email]
        );
    }
    
    /**
     * Reset password.
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        $validated = $request->validated();
        $this->adminAuthService->resetPassword(
            $validated['email'],
            $validated['token'],
            $validated['password']
        );
        
        return ResponseHelper::success('messages.password_reset_success');
    }
    
    /**
     * Get all super admins.
     */
    public function getAllAdmins()
    {
        $result = $this->adminAuthService->getAllAdmins();
        
        return ResponseHelper::success('messages.admins_fetched', [
            'admins' => AdminResource::collection($result['admins'])
        ]);
    }
    
    /**
     * Toggle admin active status.
     */
    public function toggleAdminStatus(int $adminId, ToggleAdminStatusRequest $request)
    {
        $result = $this->adminAuthService->toggleAdminStatus(
            $adminId,
            $request->validated('is_active')
        );
        
        return ResponseHelper::success('messages.admin_status_toggled', [
            'admin' => new AdminResource($result['admin'])
        ]);
    }
    
    /**
     * Delete an admin.
     */
    public function deleteAdmin(int $adminId)
    {
        $this->adminAuthService->deleteAdmin($adminId);
        
        return ResponseHelper::success('messages.admin_deleted');
    }
    
    /**
     * Get authenticated admin profile.
     */
    public function getProfile()
    {
        $user = Auth::guard('api')->user();
        
        if (!$user) {
            return ResponseHelper::unauthenticated();
        }
        
        return ResponseHelper::success('messages.profile_fetched', [
            'user' => new AdminResource($user)
        ]);
    }
    
    /**
     * Check if a user is already authenticated.
     */
    public function checkAuth()
    {
        $user = Auth::guard('api')->user();
        
        if (!$user) {
            return ResponseHelper::unauthenticated();
        }
        
        return ResponseHelper::success('messages.user_authenticated', [
            'user' => new AdminResource($user)
        ]);
    }
}