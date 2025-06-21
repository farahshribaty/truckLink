<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use App\Notifications\AdminPasswordResetNotification;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\Admin\AdminResource;
use Exception;

class AdminAuthService
{
    /**
     * Login a super admin.
     *
     * @param string $email
     * @param string $password
     * @return JsonResponse
     */
    public function login(string $email, string $password): JsonResponse
    {
        // Find the user by email
        $user = User::where('email', $email)
            ->where('is_super_admin', true)
            ->first();
        
        // Check if user exists and password is correct
        if (!$user || !Hash::check($password, $user->password)) {
            return ResponseHelper::error(
                __('messages.invalid_credentials'),
                null,
                ['error_type' => 'invalid_credentials']
            );
        }
        
        // Check if user is active
        if (!$user->is_active) {
            return ResponseHelper::error(
                __('messages.account_inactive'),
                null,
                ['error_type' => 'account_inactive']
            );
        }
        
        try {
            // Revoke only admin tokens, not all tokens
            $user->tokens()->where('name', 'AdminToken')->delete();
            
            // Create token with correct name
            $tokenResult = $user->createToken('AdminToken');
            $token = $tokenResult->accessToken;
            
            // Update last login time
            $user->updateLastLogin();
            
            return ResponseHelper::success(
                __('messages.login_success'),
                [
                    'user' => new AdminResource($user),
                    'accessToken' => $token
                ]
            );
        } catch (Exception $e) {
            Log::error('Admin login error: ' . $e->getMessage(), [
                'email' => $email,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.login_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    /**
     * Logout the current admin.
     *
     * @param User $user
     * @return JsonResponse
     */
    public function logout(User $user): JsonResponse
    {
        try {
            // Revoke only admin tokens, not all tokens
            $user->tokens()->where('name', 'AdminToken')->delete();
            
            return ResponseHelper::success(__('messages.logout_success'));
        } catch (Exception $e) {
            Log::error('Admin logout error: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.logout_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    /**
     * Create a new super admin.
     *
     * @param array $userData
     * @return JsonResponse
     */
    public function createSuperAdmin(array $userData): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Check if email already exists
            if (User::where('email', $userData['email'])->exists()) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.email_already_used'));
            }
            
            // Hash password
            $userData['password'] = Hash::make($userData['password']);
            
            // Set as super admin
            $userData['is_super_admin'] = true;
            $userData['is_active'] = $userData['is_active'] ?? true;
            
            // Create the user
            $user = User::create($userData);
            
            DB::commit();
            
            return ResponseHelper::success(
                __('messages.super_admin_created'),
                ['user' => new AdminResource($user)]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Admin creation error: ' . $e->getMessage(), [
                'user_data' => $userData,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.admin_creation_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    /**
     * Update an admin profile.
     *
     * @param User $user
     * @param array $userData
     * @return JsonResponse
     */
    public function updateProfile(User $user, array $userData): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $user->email) {
                if (User::where('email', $userData['email'])->exists()) {
                    DB::rollBack();
                    return ResponseHelper::error(__('messages.email_already_used'));
                }
            }
            
            // Update user
            $user->update($userData);
            
            DB::commit();
            
            return ResponseHelper::success(
                __('messages.profile_updated'),
                ['user' => new AdminResource($user->fresh())]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Admin profile update error: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'user_data' => $userData,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.profile_update_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    /**
     * Change admin password.
     *
     * @param User $user
     * @param string $currentPassword
     * @param string $newPassword
     * @return JsonResponse
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): JsonResponse
    {
        // Verify current password
        if (!Hash::check($currentPassword, $user->password)) {
            return ResponseHelper::error(__('messages.current_password_incorrect'));
        }
        
        try {
            // Update password
            $user->password = Hash::make($newPassword);
            $user->save();
            
            // Revoke all tokens except the current one
            if (auth()->check()) {
                $currentTokenId = auth()->user()->token()->id;
                $user->tokens()->where('id', '!=', $currentTokenId)->delete();
            }
            
            return ResponseHelper::success(__('messages.password_changed'));
        } catch (Exception $e) {
            Log::error('Admin password change error: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.password_change_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    /**
     * Request password reset for an admin.
     *
     * @param string $email
     * @return JsonResponse
     */
    public function forgotPassword(string $email): JsonResponse
    {
        try {
            $user = User::where('email', $email)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$user) {
                return ResponseHelper::error(__('messages.user_not_found'));
            }
            
            $token = Str::random(60);
            
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($token),
                    'created_at' => now()
                ]
            );
            
            // إرسال بريد إلكتروني مع رابط إعادة تعيين كلمة المرور
            try {
                $user->notify(new AdminPasswordResetNotification($token));
                
                Log::info("Admin password reset link sent successfully to: {$email}");
                
                return ResponseHelper::success(
                    __('messages.password_reset_link_sent'),
                    ['email' => $user->email]
                );
            } catch (Exception $e) {
                Log::error("Failed to send admin password reset email: " . $e->getMessage(), [
                    'email' => $email,
                    'trace' => $e->getTraceAsString()
                ]);
                
                return ResponseHelper::error(
                    __('messages.password_reset_link_failed'),
                    ['email' => $user->email]
                );
            }
        } catch (Exception $e) {
            Log::error('Admin password reset request error: ' . $e->getMessage(), [
                'email' => $email,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.password_reset_request_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    /**
     * Reset admin password with token.
     *
     * @param string $email
     * @param string $token
     * @param string $password
     * @return JsonResponse
     */
    public function resetPassword(string $email, string $token, string $password): JsonResponse
    {
        try {
            // التحقق من وجود الرمز
            $tokenRecord = DB::table('password_reset_tokens')
                ->where('email', $email)
                ->first();
                
            if (!$tokenRecord) {
                return ResponseHelper::error(__('messages.token_invalid_or_expired'));
            }
            
            // التحقق من صحة الرمز
            $validToken = Hash::check($token, $tokenRecord->token);
            if (!$validToken) {
                Log::info("Invalid token for admin email: {$email}");
                
                return ResponseHelper::error(__('messages.token_invalid'));
            }
            
            // التحقق من صلاحية الرمز (1 ساعة)
            if (Carbon::parse($tokenRecord->created_at)->addHour()->isPast()) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                
                return ResponseHelper::error(__('messages.token_expired'));
            }
            
            // البحث عن المستخدم
            $user = User::where('email', $email)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$user) {
                return ResponseHelper::error(__('messages.user_not_found'));
            }
            
            // تحديث كلمة المرور
            $user->password = Hash::make($password);
            $user->save();
            
            // حذف الرمز
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            
            // إلغاء جميع الرموز المميزة
            $user->tokens()->delete();
            
            return ResponseHelper::success(__('messages.password_reset_success'));
        } catch (Exception $e) {
            Log::error('Admin password reset error: ' . $e->getMessage(), [
                'email' => $email,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.password_reset_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    /**
     * Get all super admins.
     *
     * @return JsonResponse
     */
    public function getAllAdmins(): JsonResponse
    {
        try {
            $admins = User::where('is_super_admin', true)->get();
            
            return ResponseHelper::success(
                __('messages.admins_fetched'),
                ['admins' => AdminResource::collection($admins)]
            );
        } catch (Exception $e) {
            Log::error('Admin fetch error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.admins_fetch_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    /**
     * Toggle admin active status.
     *
     * @param int $adminId
     * @param bool $isActive
     * @return JsonResponse
     */
    public function toggleAdminStatus(int $adminId, bool $isActive): JsonResponse
    {
        try {
            // Find the admin
            $admin = User::where('id', $adminId)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$admin) {
                return ResponseHelper::error(__('messages.admin_not_found'));
            }
            
            // Update status
            $admin->is_active = $isActive;
            $admin->save();
            
            // If deactivating, revoke only admin tokens
            if (!$isActive) {
                $admin->tokens()->where('name', 'AdminToken')->delete();
            }
            
            return ResponseHelper::success(
                $isActive ? __('messages.admin_activated') : __('messages.admin_deactivated'),
                ['admin' => new AdminResource($admin)]
            );
        } catch (Exception $e) {
            Log::error('Admin status toggle error: ' . $e->getMessage(), [
                'admin_id' => $adminId,
                'is_active' => $isActive,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.admin_status_toggle_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    /**
     * Delete an admin.
     *
     * @param int $adminId
     * @return JsonResponse
     */
    public function deleteAdmin(int $adminId): JsonResponse
    {
        try {
            // Ensure we're not deleting ourselves
            if (auth()->id() === $adminId) {
                return ResponseHelper::error(__('messages.cannot_delete_own_account'));
            }
            
            // Find the admin
            $admin = User::where('id', $adminId)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$admin) {
                return ResponseHelper::error(__('messages.admin_not_found'));
            }
            
            // Delete only admin tokens first
            $admin->tokens()->where('name', 'AdminToken')->delete();
            
            // Delete admin
            $admin->delete();
            
            return ResponseHelper::success(__('messages.admin_deleted'));
        } catch (Exception $e) {
            Log::error('Admin deletion error: ' . $e->getMessage(), [
                'admin_id' => $adminId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.admin_deletion_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    /**
 * Get the admin profile details.
 *
 * @param User $user
 * @return JsonResponse
 */
public function getProfile(User $user): JsonResponse
{
    try {
        // Refresh to get the latest data
        $user = $user->fresh();
        
        // Check if user is a super admin
        if (!$user->is_super_admin) {
            return ResponseHelper::error(
                __('messages.not_authorized'),
                null,
                ['error_type' => 'not_admin']
            );
        }
        
        // Optional: Get additional data if needed
        // For example, you might want to include last login timestamp
        // Or the user's permission set
        
        return ResponseHelper::success(
            __('messages.profile_fetched'),
            ['user' => new AdminResource($user)]
        );
    } catch (Exception $e) {
        Log::error('Error fetching admin profile: ' . $e->getMessage(), [
            'user_id' => $user->id,
            'trace' => $e->getTraceAsString()
        ]);
        
        return ResponseHelper::error(
            __('messages.profile_fetch_error'),
            config('app.debug') ? ['debug' => $e->getMessage()] : null
        );
    }
}

/**
 * Check if the user is authenticated and has admin privileges.
 *
 * @param User|null $user
 * @return JsonResponse
 */
public function checkAuth(?User $user = null): JsonResponse
{
    try {
        // Check if user is set or use the authenticated user
        if (!$user) {
            $user = auth()->user();
        }
        
        // Check if a user is authenticated
        if (!$user) {
            return ResponseHelper::error(
                __('messages.not_authenticated'),
                null,
                ['error_type' => 'unauthenticated'],
                401
            );
        }
        
        // Check if user is a super admin
        if (!$user->is_super_admin) {
            return ResponseHelper::error(
                __('messages.not_authorized'),
                null,
                ['error_type' => 'not_admin'],
                403
            );
        }
        
        // Check if user is active
        if (!$user->is_active) {
            return ResponseHelper::error(
                __('messages.account_inactive'),
                null,
                ['error_type' => 'account_inactive'],
                403
            );
        }
        
        // Get last login info and other stats if needed
        $stats = [
            'last_login' => $user->last_login_at ? $user->last_login_at->diffForHumans() : null,
            'login_count' => $user->login_count ?? 0
        ];
        
        return ResponseHelper::success(
            __('messages.authenticated_as_admin'),
            [
                'user' => new AdminResource($user),
                'stats' => $stats
            ]
        );
    } catch (Exception $e) {
        Log::error('Error checking admin authentication: ' . $e->getMessage(), [
            'user_id' => $user->id ?? 'null',
            'trace' => $e->getTraceAsString()
        ]);
        
        return ResponseHelper::error(
            __('messages.auth_check_error'),
            config('app.debug') ? ['debug' => $e->getMessage()] : null
        );
    }
}
}