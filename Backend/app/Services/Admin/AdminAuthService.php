<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Helpers\LanguageHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Exception;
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
     * @throws ValidationException
     */
    public function login(string $email, string $password): array
    {
        // Find the user by email
        $user = User::where('email', $email)
            ->where('is_super_admin', true)
            ->first();
        
        // Check if user exists and password is correct
        if (!$user || !Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'credentials' => [
                    LanguageHelper::getMessage(
                        'بيانات الاعتماد المقدمة غير صحيحة.',
                        'The provided credentials are incorrect.'
                    )
                ],
            ]);
        }
        
        // Check if user is active
        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'user' => [
                    LanguageHelper::getMessage(
                        'الحساب غير نشط. يرجى التواصل مع الإدارة.',
                        'Account is inactive. Please contact admin.'
                    )
                ],
            ]);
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
            'message' => LanguageHelper::getMessage(
                'تم تسجيل الدخول بنجاح.',
                'Logged in successfully.'
            )
        ];
    }
    
    /**
     * Logout the current admin.
     *
     * @param User $user
     * @return array
     */
    public function logout(User $user): array
    {
        // Revoke all tokens
        $user->tokens()->delete();
        
        return [
            'message' => LanguageHelper::getMessage(
                'تم تسجيل الخروج بنجاح.',
                'Logged out successfully.'
            )
        ];
    }
    
    /**
     * Create a new super admin.
     *
     * @param array $userData
     * @return array
     * @throws Exception
     */
    public function createSuperAdmin(array $userData): array
    {
        try {
            DB::beginTransaction();
            
            // Check if email already exists
            if (User::where('email', $userData['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => [
                        LanguageHelper::getMessage(
                            'البريد الإلكتروني مستخدم بالفعل.',
                            'Email is already in use.'
                        )
                    ],
                ]);
            }
            
            // Hash password
            $userData['password'] = Hash::make($userData['password']);
            
            // Set as super admin
            $userData['is_super_admin'] = true;
            $userData['is_active'] = true;
            
            // Create the user
            $user = User::create($userData);
            
            DB::commit();
            
            return [
                'user' => $user,
                'message' => LanguageHelper::getMessage(
                    'تم إنشاء المشرف بنجاح.',
                    'Super admin created successfully.'
                ),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Update an admin profile.
     *
     * @param User $user
     * @param array $userData
     * @return array
     * @throws Exception
     */
    public function updateProfile(User $user, array $userData): array
    {
        try {
            DB::beginTransaction();
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $user->email) {
                if (User::where('email', $userData['email'])->exists()) {
                    throw ValidationException::withMessages([
                        'email' => [
                            LanguageHelper::getMessage(
                                'البريد الإلكتروني مستخدم بالفعل.',
                                'Email is already in use.'
                            )
                        ],
                    ]);
                }
            }
            
            // Update password if provided
            if (isset($userData['password'])) {
                $userData['password'] = Hash::make($userData['password']);
            }
            
            // Update user
            $user->update($userData);
            
            DB::commit();
            
            return [
                'user' => $user,
                'message' => LanguageHelper::getMessage(
                    'تم تحديث الملف الشخصي بنجاح.',
                    'Profile updated successfully.'
                ),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Change admin password.
     *
     * @param User $user
     * @param string $currentPassword
     * @param string $newPassword
     * @return array
     * @throws ValidationException
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): array
    {
        // Verify current password
        if (!Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [
                    LanguageHelper::getMessage(
                        'كلمة المرور الحالية غير صحيحة.',
                        'Current password is incorrect.'
                    )
                ],
            ]);
        }
        
        // Update password
        $user->password = Hash::make($newPassword);
        $user->save();
        
        // Revoke all tokens except the current one
        $currentTokenId = auth()->user()->token()->id;
        $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        
        return [
            'message' => LanguageHelper::getMessage(
                'تم تغيير كلمة المرور بنجاح.',
                'Password changed successfully.'
            ),
        ];
    }
    
 /**
     * Request password reset for an admin.
     *
     * @param string $email
     * @return array
     * @throws ValidationException
     */
    public function forgotPassword(string $email): array
    {
        try {
            $user = User::where('email', $email)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$user) {
                throw ValidationException::withMessages([
                    'email' => [
                        LanguageHelper::getMessage(
                            'لا يمكننا العثور على مستخدم بهذا البريد الإلكتروني.',
                            'We cannot find a user with that email address.'
                        )
                    ],
                ]);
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
                    'message' => LanguageHelper::getMessage(
                        'تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني.',
                        'Password reset link has been sent to your email.'
                    ),
                    'email' => $user->email
                ];
            } catch (\Exception $e) {
                Log::error("Failed to send admin password reset email: " . $e->getMessage());
                
                return [
                    'success' => false,
                    'message' => LanguageHelper::getMessage(
                        'فشل في إرسال رابط إعادة تعيين كلمة المرور.',
                        'Failed to send password reset link.'
                    ),
                    'email' => $user->email,
                    'error' => $e->getMessage()
                ];
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error("Error in admin forgotPassword: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => LanguageHelper::getMessage(
                    'حدث خطأ أثناء معالجة طلب إعادة تعيين كلمة المرور.',
                    'An error occurred while processing the password reset request.'
                ),
                'error' => $e->getMessage()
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
     * @throws ValidationException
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
                    'message' => LanguageHelper::getMessage(
                        'رمز إعادة التعيين غير صالح أو منتهي الصلاحية.',
                        'This password reset token is invalid or has expired.'
                    )
                ];
            }
            
            // التحقق من صحة الرمز
            $validToken = Hash::check($token, $tokenRecord->token);
            if (!$validToken) {
                Log::info("Invalid token for admin email: {$email}");
                
                return [
                    'success' => false,
                    'message' => LanguageHelper::getMessage(
                        'رمز إعادة التعيين غير صالح.',
                        'This password reset token is invalid.'
                    )
                ];
            }
            
            // التحقق من صلاحية الرمز (1 ساعة)
            if (Carbon::parse($tokenRecord->created_at)->addHour()->isPast()) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                
                return [
                    'success' => false,
                    'message' => LanguageHelper::getMessage(
                        'رمز إعادة التعيين منتهي الصلاحية.',
                        'This password reset token has expired.'
                    )
                ];
            }
            
            // البحث عن المستخدم
            $user = User::where('email', $email)
                ->where('is_super_admin', true)
                ->first();
                
            if (!$user) {
                return [
                    'success' => false,
                    'message' => LanguageHelper::getMessage(
                        'لا يمكننا العثور على مستخدم بهذا البريد الإلكتروني.',
                        'We cannot find a user with that email address.'
                    )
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
                'message' => LanguageHelper::getMessage(
                    'تم إعادة تعيين كلمة المرور بنجاح.',
                    'Password has been reset successfully.'
                )
            ];
        } catch (\Exception $e) {
            Log::error("Error in admin resetPassword: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => LanguageHelper::getMessage(
                    'حدث خطأ أثناء إعادة تعيين كلمة المرور.',
                    'An error occurred while resetting the password.'
                ),
                'error' => $e->getMessage()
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
        $admins = User::where('is_super_admin', true)->get();
        
        return [
            'admins' => $admins,
            'message' => LanguageHelper::getMessage(
                'تم جلب جميع المشرفين بنجاح.',
                'All admins fetched successfully.'
            ),
        ];
    }
    
    /**
     * Toggle admin active status.
     *
     * @param int $adminId
     * @param bool $isActive
     * @return array
     * @throws ValidationException
     */
    public function toggleAdminStatus(int $adminId, bool $isActive): array
    {
        // Find the admin
        $admin = User::where('id', $adminId)
            ->where('is_super_admin', true)
            ->first();
            
        if (!$admin) {
            throw ValidationException::withMessages([
                'admin' => [
                    LanguageHelper::getMessage(
                        'المشرف غير موجود.',
                        'Admin not found.'
                    )
                ],
            ]);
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
            'message' => LanguageHelper::getMessage(
                $isActive ? 'تم تفعيل المشرف بنجاح.' : 'تم تعطيل المشرف بنجاح.',
                $isActive ? 'Admin activated successfully.' : 'Admin deactivated successfully.'
            ),
        ];
    }
    
    /**
     * Delete an admin.
     *
     * @param int $adminId
     * @return array
     * @throws ValidationException
     */
    public function deleteAdmin(int $adminId): array
    {
        // Ensure we're not deleting ourselves
        if (auth()->id() === $adminId) {
            throw ValidationException::withMessages([
                'admin' => [
                    LanguageHelper::getMessage(
                        'لا يمكنك حذف حسابك الخاص.',
                        'You cannot delete your own account.'
                    )
                ],
            ]);
        }
        
        // Find the admin
        $admin = User::where('id', $adminId)
            ->where('is_super_admin', true)
            ->first();
            
        if (!$admin) {
            throw ValidationException::withMessages([
                'admin' => [
                    LanguageHelper::getMessage(
                        'المشرف غير موجود.',
                        'Admin not found.'
                    )
                ],
            ]);
        }
        
        // Delete tokens first
        $admin->tokens()->delete();
        
        // Delete admin
        $admin->delete();
        
        return [
            'message' => LanguageHelper::getMessage(
                'تم حذف المشرف بنجاح.',
                'Admin deleted successfully.'
            ),
        ];
    }
}