<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Exception;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class AdminAuthService
{
    /**
     * Get message based on language.
     *
     * @param string $lang Language code (ar/en)
     * @param string $arMessage Arabic message
     * @param string $enMessage English message
     * @return string
     */
    private function getMessage(string $lang, string $arMessage, string $enMessage): string
    {
        return $lang === 'ar' ? $arMessage : $enMessage;
    }

    /**
     * Login a super admin.
     *
     * @param string $email
     * @param string $password
     * @param string $lang
     * @return array
     * @throws ValidationException
     */
    public function login(string $email, string $password, string $lang = 'en'): array
    {
        // Find the user by email
        $user = User::where('email', $email)
            ->where('is_super_admin', true)
            ->first();
        
        // Check if user exists and password is correct
        if (!$user || !Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'credentials' => [
                    $this->getMessage($lang,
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
                    $this->getMessage($lang,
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
            'message' => $this->getMessage($lang,
                'تم تسجيل الدخول بنجاح.',
                'Logged in successfully.'
            )
        ];
    }
    
    /**
     * Logout the current admin.
     *
     * @param User $user
     * @param string $lang
     * @return array
     */
    public function logout(User $user, string $lang = 'en'): array
    {
        // Revoke all tokens
        $user->tokens()->delete();
        
        return [
            'message' => $this->getMessage($lang,
                'تم تسجيل الخروج بنجاح.',
                'Logged out successfully.'
            )
        ];
    }
    
    /**
     * Create a new super admin.
     *
     * @param array $userData
     * @param string $lang
     * @return array
     * @throws Exception
     */
    public function createSuperAdmin(array $userData, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Check if email already exists
            if (User::where('email', $userData['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => [
                        $this->getMessage($lang, 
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
                'message' => $this->getMessage($lang, 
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
     * @param string $lang
     * @return array
     * @throws Exception
     */
    public function updateProfile(User $user, array $userData, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $user->email) {
                if (User::where('email', $userData['email'])->exists()) {
                    throw ValidationException::withMessages([
                        'email' => [
                            $this->getMessage($lang, 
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
                'message' => $this->getMessage($lang, 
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
     * @param string $lang
     * @return array
     * @throws ValidationException
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword, string $lang = 'en'): array
    {
        // Verify current password
        if (!Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [
                    $this->getMessage($lang, 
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
            'message' => $this->getMessage($lang, 
                'تم تغيير كلمة المرور بنجاح.',
                'Password changed successfully.'
            ),
        ];
    }
    //maybe  delete this
    /**
     * Request password reset for an admin.
     *
     * @param string $email
     * @param string $lang
     * @return array
     * @throws ValidationException
     */
    public function forgotPassword(string $email, string $lang = 'en'): array
    {
        $user = User::where('email', $email)
            ->where('is_super_admin', true)
            ->first();
            
        if (!$user) {
            throw ValidationException::withMessages([
                'email' => [
                    $this->getMessage($lang, 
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
        
       //here but the fucking logic about email but maybe we delete all about forget and reset password
        
        return [
            'message' => $this->getMessage($lang, 
                'تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني.',
                'Password reset link has been sent to your email.'
            ),
            'token' => $token, 
            'email' => $user->email
        ];
    }
    
    /**
     * Reset admin password with token.
     *
     * @param string $email
     * @param string $token
     * @param string $password
     * @param string $lang
     * @return array
     * @throws ValidationException
     */
    public function resetPassword(string $email, string $token, string $password, string $lang = 'en'): array
    {
        // Find token record
        $tokenRecord = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();
            
        if (!$tokenRecord) {
            throw ValidationException::withMessages([
                'token' => [
                    $this->getMessage($lang, 
                        'رمز إعادة التعيين غير صالح أو منتهي الصلاحية.',
                        'This password reset token is invalid or has expired.'
                    )
                ],
            ]);
        }
        
        // Check if token is valid
        if (!Hash::check($token, $tokenRecord->token)) {
            throw ValidationException::withMessages([
                'token' => [
                    $this->getMessage($lang, 
                        'رمز إعادة التعيين غير صالح.',
                        'This password reset token is invalid.'
                    )
                ],
            ]);
        }
        
        // Check if token is expired (1 hour)
        if (Carbon::parse($tokenRecord->created_at)->addHour()->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            
            throw ValidationException::withMessages([
                'token' => [
                    $this->getMessage($lang, 
                        'رمز إعادة التعيين منتهي الصلاحية.',
                        'This password reset token has expired.'
                    )
                ],
            ]);
        }
        
        // Find the user
        $user = User::where('email', $email)
            ->where('is_super_admin', true)
            ->first();
            
        if (!$user) {
            throw ValidationException::withMessages([
                'email' => [
                    $this->getMessage($lang, 
                        'لا يمكننا العثور على مستخدم بهذا البريد الإلكتروني.',
                        'We cannot find a user with that email address.'
                    )
                ],
            ]);
        }
        
        // Update password
        $user->password = Hash::make($password);
        $user->save();
        
        // Delete token
        DB::table('password_reset_tokens')->where('email', $email)->delete();
        
        // Revoke all tokens
        $user->tokens()->delete();
        
        return [
            'message' => $this->getMessage($lang, 
                'تم إعادة تعيين كلمة المرور بنجاح.',
                'Password has been reset successfully.'
            ),
        ];
    }
    
    /**
     * Get all super admins.
     *
     * @param string $lang
     * @return array
     */
    public function getAllAdmins(string $lang = 'en'): array
    {
        $admins = User::where('is_super_admin', true)->get();
        
        return [
            'admins' => $admins,
            'message' => $this->getMessage($lang, 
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
     * @param string $lang
     * @return array
     * @throws ValidationException
     */
    public function toggleAdminStatus(int $adminId, bool $isActive, string $lang = 'en'): array
    {
        // Find the admin
        $admin = User::where('id', $adminId)
            ->where('is_super_admin', true)
            ->first();
            
        if (!$admin) {
            throw ValidationException::withMessages([
                'admin' => [
                    $this->getMessage($lang, 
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
            'message' => $this->getMessage($lang, 
                $isActive ? 'تم تفعيل المشرف بنجاح.' : 'تم تعطيل المشرف بنجاح.',
                $isActive ? 'Admin activated successfully.' : 'Admin deactivated successfully.'
            ),
        ];
    }
    
    /**
     * Delete an admin.
     *
     * @param int $adminId
     * @param string $lang
     * @return array
     * @throws ValidationException
     */
    public function deleteAdmin(int $adminId, string $lang = 'en'): array
    {
        // Ensure we're not deleting ourselves
        if (auth()->id() === $adminId) {
            throw ValidationException::withMessages([
                'admin' => [
                    $this->getMessage($lang, 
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
                    $this->getMessage($lang, 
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
            'message' => $this->getMessage($lang, 
                'تم حذف المشرف بنجاح.',
                'Admin deleted successfully.'
            ),
        ];
    }
}