<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAuthService;
use App\Http\Requests\Admin\LoginRequest;
use App\Http\Requests\Admin\CreateSuperAdminRequest;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Http\Requests\Admin\ChangePasswordRequest;
use App\Http\Requests\Admin\ForgotPasswordRequest;
use App\Http\Requests\Admin\ResetPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(private AdminAuthService $adminAuthService)
    {
    }
    
    /**
     * Admin login.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        return $this->adminAuthService->login($request->email, $request->password);
    }
    
    /**
     * Admin logout.
     */
    public function logout(): JsonResponse
    {
        $user = Auth::guard('api')->user();
        return $this->adminAuthService->logout($user);
    }
    
    /**
     * Get current admin profile.
     */
    public function getProfile(): JsonResponse
    {
        $user = Auth::guard('api')->user();
        // Assuming the user data is already formatted in UserResource inside the service
        return $this->adminAuthService->getProfile($user);
    }
    
    /**
     * Update admin profile.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = Auth::guard('api')->user();
        return $this->adminAuthService->updateProfile($user, $request->validated());
    }
    
    /**
     * Change admin password.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = Auth::guard('api')->user();
        return $this->adminAuthService->changePassword(
            $user,
            $request->current_password,
            $request->new_password
        );
    }
    
    /**
     * Request password reset.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        return $this->adminAuthService->forgotPassword($request->email);
    }
    
    /**
     * Reset password with token.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        return $this->adminAuthService->resetPassword(
            $request->email,
            $request->token,
            $request->password
        );
    }
    
    /**
     * Create a new super admin.
     */
    public function createAdmin(CreateSuperAdminRequest $request): JsonResponse
    {
        // Verify current user is super admin
        $currentUser = Auth::guard('api')->user();
        if (!$currentUser->is_super_admin) {
            return response()->json([
                'success' => false,
                'message' => __('messages.not_authorized')
            ], 403);
        }
        
        return $this->adminAuthService->createSuperAdmin($request->validated());
    }
    
    /**
     * Get all super admins.
     */
    public function getAllAdmins(): JsonResponse
    {
        return $this->adminAuthService->getAllAdmins();
    }
    
    /**
     * Toggle admin active status.
     */
    public function toggleAdminStatus(int $adminId, Request $request): JsonResponse
    {
        $request->validate([
            'is_active' => 'required|boolean'
        ]);
        
        return $this->adminAuthService->toggleAdminStatus($adminId, $request->is_active);
    }
    
    /**
     * Delete an admin.
     */
    public function deleteAdmin(int $adminId): JsonResponse
    {
        return $this->adminAuthService->deleteAdmin($adminId);
    }
    public function checkAuth(): JsonResponse
{
    $user = Auth::guard('api')->user();
    return $this->adminAuthService->checkAuth($user);
}

/**
 * Check if token is valid (useful for frontend auth validation).
 *
 * @return JsonResponse
 */
public function validateToken(): JsonResponse
{
    // If the user reaches this endpoint, it means their token is valid
    // because the auth middleware has already checked it
    $user = Auth::guard('api')->user();
    return $this->adminAuthService->checkAuth($user);
}
}



