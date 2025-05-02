<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use App\Notifications\AdminPasswordResetNotification;

class AdminAuthService
{
    /**
     * Login a super admin.
     *
     * @param string $email
     * @param string $password
     * @return array
     */
    public function login(string $email, string $password): array
    {
        // Find the user by email
        $user = User::where('email', $email)
            ->where('is_super_admin', true)
            ->first();
        
        // Check if user exists and password is correct
        if (!$user || !Hash::check($password, $user->password)) {
            return [
                'success' => false,
                'message' => __('messages.invalid_credentials')
            ];
        }
        
        // Check if user is active
        if (!$user->is_active) {
            return [
                'success' => false,
                'message' => __('messages.account_inactive')
            ];
        }
        
        try {
            // Revoke previous tokens
            $user->tokens()->delete();
            
            // Create token
            $token = $user->createToken('AdminToken')->accessToken;
            
            // Update last login time
            $user->updateLastLogin();
            
            return [
                'success' => true,
                'user' => $user,
                'token' => $token,
                'message' => __('messages.login_success')
            ];
        } catch (\Exception $e) {
            Log::error('Admin login error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.login_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
    
    /**
     * Logout the current admin.
     *
     * @param User $user
     * @return array
     */
    public function logout(User $user): array
    {
        try {
            // Revoke all tokens
            $user->tokens()->delete();
            
            return [
                'success' => true,
                'message' => __('messages.logout_success')
            ];
        } catch (\Exception $e) {
            Log::error('Admin logout error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.logout_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
    
    /**
     * Create a new super admin.
     *
     * @param array $userData
     * @return array
     */
    public function createSuperAdmin(array $userData): array
    {
        try {
            DB::beginTransaction();
            
            // Check if email already exists
            if (User::where('email', $userData['email'])->exists()) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.email_already_used')
                ];
            }
            
            // Hash password
            $userData['password'] = Hash::make($userData['password']);
            
            // Set as super admin
            $userData['is_super_admin'] = true;
            $userData['is_active'] = $userData['is_active'] ?? true;
            
            // Create the user
            $user = User::create($userData);
            
            DB::commit();
            
            return [
                'success' => true,
                'user' => $user,
                'message' => __('messages.super_admin_created')
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Admin creation error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.admin_creation_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
    
    /**
     * Update an admin profile.
     *
     * @param User $user
     * @param array $userData
     * @return array
     */
    public function updateProfile(User $user, array $userData): array
    {
        try {
            DB::beginTransaction();
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $user->email) {
                if (User::where('email', $userData['email'])->exists()) {
                    DB::rollBack();
                    return [
                        'success' => false,
                        'message' => __('messages.email_already_used')
                    ];
                }
            }
            
            // Update user
            $user->update($userData);
            
            DB::commit();
            
            return [
                'success' => true,
                'user' => $user->fresh(),
                'message' => __('messages.profile_updated')
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Admin profile update error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.profile_update_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
    
    /**
     * Change admin password.
     *
     * @param User $user
     * @param string $currentPassword
     * @param string $newPassword
     * @return array
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): array
    {
        // Verify current password
        if (!Hash::check($currentPassword, $user->password)) {
            return [
                'success' => false,
                'message' => __('messages.current_password_incorrect')
            ];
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
            
            return [
                'success' => true,
                'message' => __('messages.password_changed')
            ];
        } catch (\Exception $e) {
            Log::error('Admin password change error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.password_change_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
    
    /**
     * Request password reset for an admin.
     *
     * @param string $email
     * @return array
     */
    public function forgotPassword(string $email): array
    {
        try {
            $user = User::where('email', $email)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$user) {
                return [
                    'success' => false,
                    'message' => __('messages.user_not_found')
                ];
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
                
                return [
                    'success' => true,
                    'message' => __('messages.password_reset_link_sent'),
                    'email' => $user->email
                ];
            } catch (\Exception $e) {
                Log::error("Failed to send admin password reset email: " . $e->getMessage());
                
                return [
                    'success' => false,
                    'message' => __('messages.password_reset_link_failed'),
                    'email' => $user->email,
                    'debug' => config('app.debug') ? $e->getMessage() : null
                ];
            }
        } catch (\Exception $e) {
            Log::error('Admin password reset request error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.password_reset_request_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
    
    /**
     * Reset admin password with token.
     *
     * @param string $email
     * @param string $token
     * @param string $password
     * @return array
     */
    public function resetPassword(string $email, string $token, string $password): array
    {
        try {
            // التحقق من وجود الرمز
            $tokenRecord = DB::table('password_reset_tokens')
                ->where('email', $email)
                ->first();
                
            if (!$tokenRecord) {
                return [
                    'success' => false,
                    'message' => __('messages.token_invalid_or_expired')
                ];
            }
            
            // التحقق من صحة الرمز
            $validToken = Hash::check($token, $tokenRecord->token);
            if (!$validToken) {
                Log::info("Invalid token for admin email: {$email}");
                
                return [
                    'success' => false,
                    'message' => __('messages.token_invalid')
                ];
            }
            
            // التحقق من صلاحية الرمز (1 ساعة)
            if (Carbon::parse($tokenRecord->created_at)->addHour()->isPast()) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                
                return [
                    'success' => false,
                    'message' => __('messages.token_expired')
                ];
            }
            
            // البحث عن المستخدم
            $user = User::where('email', $email)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$user) {
                return [
                    'success' => false,
                    'message' => __('messages.user_not_found')
                ];
            }
            
            // تحديث كلمة المرور
            $user->password = Hash::make($password);
            $user->save();
            
            // حذف الرمز
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            
            // إلغاء جميع الرموز المميزة
            $user->tokens()->delete();
            
            return [
                'success' => true,
                'message' => __('messages.password_reset_success')
            ];
        } catch (\Exception $e) {
            Log::error('Admin password reset error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.password_reset_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
    
    /**
     * Get all super admins.
     *
     * @return array
     */
    public function getAllAdmins(): array
    {
        try {
            $admins = User::where('is_super_admin', true)->get();
            
            return [
                'success' => true,
                'admins' => $admins,
                'message' => __('messages.admins_fetched')
            ];
        } catch (\Exception $e) {
            Log::error('Admin fetch error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.admins_fetch_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
    
    /**
     * Toggle admin active status.
     *
     * @param int $adminId
     * @param bool $isActive
     * @return array
     */
    public function toggleAdminStatus(int $adminId, bool $isActive): array
    {
        try {
            // Find the admin
            $admin = User::where('id', $adminId)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$admin) {
                return [
                    'success' => false,
                    'message' => __('messages.admin_not_found')
                ];
            }
            
            // Update status
            $admin->is_active = $isActive;
            $admin->save();
            
            // If deactivating, revoke all tokens
            if (!$isActive) {
                $admin->tokens()->delete();
            }
            
            return [
                'success' => true,
                'admin' => $admin,
                'message' => $isActive ? __('messages.admin_activated') : __('messages.admin_deactivated')
            ];
        } catch (\Exception $e) {
            Log::error('Admin status toggle error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.admin_status_toggle_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
    
    /**
     * Delete an admin.
     *
     * @param int $adminId
     * @return array
     */
    public function deleteAdmin(int $adminId): array
    {
        try {
            // Ensure we're not deleting ourselves
            if (auth()->id() === $adminId) {
                return [
                    'success' => false,
                    'message' => __('messages.cannot_delete_own_account')
                ];
            }
            
            // Find the admin
            $admin = User::where('id', $adminId)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$admin) {
                return [
                    'success' => false,
                    'message' => __('messages.admin_not_found')
                ];
            }
            
            // Delete tokens first
            $admin->tokens()->delete();
            
            // Delete admin
            $admin->delete();
            
            return [
                'success' => true,
                'message' => __('messages.admin_deleted')
            ];
        } catch (\Exception $e) {
            Log::error('Admin deletion error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.admin_deletion_error'),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }
}