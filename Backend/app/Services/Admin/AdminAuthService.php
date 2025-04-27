<?php

namespace App\Services\Admin;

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
     * @throws LoginFailedException
     */
    public function login(string $email, string $password): array
    {
        try {
            // Find the user by email
            $user = User::where('email', $email)
                ->where('is_super_admin', true)
                ->first();
            
            // Check if user exists and password is correct
            if (!$user || !Hash::check($password, $user->password)) {
                throw new LoginFailedException(__('messages.invalid_credentials'));
            }
            
            // Check if user is active
            if (!$user->is_active) {
                throw new LoginFailedException(__('messages.account_inactive'));
            }
            
            // Revoke previous tokens
            $user->tokens()->delete();
            
            // Create token
            $token = $user->createToken('AdminToken')->accessToken;
            
            // Update last login time
            $user->updateLastLogin();
            
            return [
                'user' => $user,
                'token' => $token,
                'message' => __('messages.login_success')
            ];
        } catch (LoginFailedException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new LoginFailedException(devMessage: $e->getMessage());
        }
    }
    
    /**
     * Logout the current admin.
     *
     * @param User $user
     * @return array
     * @throws LogoutFailedException
     */
    public function logout(User $user): array
    {
        try {
            // Revoke all tokens
            $user->tokens()->delete();
            
            return [
                'message' => __('messages.logout_success')
            ];
        } catch (\Exception $e) {
            throw new LogoutFailedException(devMessage: $e->getMessage());
        }
    }
    
    /**
     * Create a new super admin.
     *
     * @param array $userData
     * @return array
     * @throws AdminCreationFailedException
     */
    public function createSuperAdmin(array $userData): array
    {
        try {
            DB::beginTransaction();
            
            // Check if email already exists
            if (User::where('email', $userData['email'])->exists()) {
                throw new AdminCreationFailedException(__('messages.email_already_used'));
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
                'user' => $user,
                'message' => __('messages.super_admin_created')
            ];
        } catch (AdminCreationFailedException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new AdminCreationFailedException(devMessage: $e->getMessage());
        }
    }
    
    /**
     * Update an admin profile.
     *
     * @param User $user
     * @param array $userData
     * @return array
     * @throws ProfileUpdateFailedException
     */
    public function updateProfile(User $user, array $userData): array
    {
        try {
            DB::beginTransaction();
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $user->email) {
                if (User::where('email', $userData['email'])->exists()) {
                    throw new ProfileUpdateFailedException(__('messages.email_already_used'));
                }
            }
            
            // Update user
            $user->update($userData);
            
            DB::commit();
            
            return [
                'user' => $user->fresh(),
                'message' => __('messages.profile_updated')
            ];
        } catch (ProfileUpdateFailedException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new ProfileUpdateFailedException(devMessage: $e->getMessage());
        }
    }
    
    /**
     * Change admin password.
     *
     * @param User $user
     * @param string $currentPassword
     * @param string $newPassword
     * @return array
     * @throws PasswordChangeFailedException
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): array
    {
        try {
            // Verify current password
            if (!Hash::check($currentPassword, $user->password)) {
                throw new PasswordChangeFailedException(__('messages.current_password_incorrect'));
            }
            
            // Update password
            $user->password = Hash::make($newPassword);
            $user->save();
            
            // Revoke all tokens except the current one
            if (auth()->check()) {
                $currentTokenId = auth()->user()->token()->id;
                $user->tokens()->where('id', '!=', $currentTokenId)->delete();
            }
            
            return [
                'message' => __('messages.password_changed')
            ];
        } catch (PasswordChangeFailedException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new PasswordChangeFailedException(devMessage: $e->getMessage());
        }
    }
    
    /**
     * Request password reset for an admin.
     *
     * @param string $email
     * @return array
     * @throws PasswordResetRequestFailedException
     */
    public function forgotPassword(string $email): array
    {
        try {
            $user = User::where('email', $email)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$user) {
                throw new PasswordResetRequestFailedException(__('messages.user_not_found'));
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
                throw new PasswordResetRequestFailedException(
                    __('messages.password_reset_link_failed'),
                    ['email' => $user->email],
                    $e->getMessage()
                );
            }
        } catch (PasswordResetRequestFailedException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new PasswordResetRequestFailedException(devMessage: $e->getMessage());
        }
    }
    
    /**
     * Reset admin password with token.
     *
     * @param string $email
     * @param string $token
     * @param string $password
     * @return array
     * @throws PasswordResetFailedException
     */
    public function resetPassword(string $email, string $token, string $password): array
    {
        try {
            // التحقق من وجود الرمز
            $tokenRecord = DB::table('password_reset_tokens')
                ->where('email', $email)
                ->first();
                
            if (!$tokenRecord) {
                throw new PasswordResetFailedException(__('messages.token_invalid_or_expired'));
            }
            
            // التحقق من صحة الرمز
            $validToken = Hash::check($token, $tokenRecord->token);
            if (!$validToken) {
                Log::info("Invalid token for admin email: {$email}");
                
                throw new PasswordResetFailedException(__('messages.token_invalid'));
            }
            
            // التحقق من صلاحية الرمز (1 ساعة)
            if (Carbon::parse($tokenRecord->created_at)->addHour()->isPast()) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                
                throw new PasswordResetFailedException(__('messages.token_expired'));
            }
            
            // البحث عن المستخدم
            $user = User::where('email', $email)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$user) {
                throw new PasswordResetFailedException(__('messages.user_not_found'));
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
        } catch (PasswordResetFailedException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new PasswordResetFailedException(devMessage: $e->getMessage());
        }
    }
    
    /**
     * Get all super admins.
     *
     * @return array
     * @throws AdminsFetchFailedException
     */
    public function getAllAdmins(): array
    {
        try {
            $admins = User::where('is_super_admin', true)->get();
            
            return [
                'admins' => $admins,
                'message' => __('messages.admins_fetched')
            ];
        } catch (\Exception $e) {
            throw new AdminsFetchFailedException(devMessage: $e->getMessage());
        }
    }
    
    /**
     * Toggle admin active status.
     *
     * @param int $adminId
     * @param bool $isActive
     * @return array
     * @throws AdminStatusToggleFailedException
     */
    public function toggleAdminStatus(int $adminId, bool $isActive): array
    {
        try {
            // Find the admin
            $admin = User::where('id', $adminId)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$admin) {
                throw new AdminStatusToggleFailedException(__('messages.admin_not_found'));
            }
            
            // Update status
            $admin->is_active = $isActive;
            $admin->save();
            
            // If deactivating, revoke all tokens
            if (!$isActive) {
                $admin->tokens()->delete();
            }
            
            return [
                'admin' => $admin,
                'message' => $isActive ? __('messages.admin_activated') : __('messages.admin_deactivated')
            ];
        } catch (AdminStatusToggleFailedException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new AdminStatusToggleFailedException(devMessage: $e->getMessage());
        }
    }
    
    /**
     * Delete an admin.
     *
     * @param int $adminId
     * @return array
     * @throws AdminDeletionFailedException
     */
    public function deleteAdmin(int $adminId): array
    {
        try {
            // Ensure we're not deleting ourselves
            if (auth()->id() === $adminId) {
                throw new AdminDeletionFailedException(__('messages.cannot_delete_own_account'));
            }
            
            // Find the admin
            $admin = User::where('id', $adminId)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$admin) {
                throw new AdminDeletionFailedException(__('messages.admin_not_found'));
            }
            
            // Delete tokens first
            $admin->tokens()->delete();
            
            // Delete admin
            $admin->delete();
            
            return [
                'message' => __('messages.admin_deleted')
            ];
        } catch (AdminDeletionFailedException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new AdminDeletionFailedException(devMessage: $e->getMessage());
        }
    }
}