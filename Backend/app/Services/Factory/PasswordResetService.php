<?php

namespace App\Services\Factory;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Passwords\PasswordBroker;
use App\Helpers\ResponseHelper;
use App\Helpers\LanguageHelper;
use App\Notifications\PasswordResetNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;


    class PasswordResetService
    {
        /**
         * Send a password reset link to the user.
         *
         * @param string $email
         * @param string $model The model type (user, factory, center)
         * @return array
         */
        public function sendResetLink(string $email, string $model = 'user'): array
        {
            try {
                // Determine which model to use
                $modelClass = $this->getModelClass($model);
                $user = $modelClass::where('email', $email)->first();
                
                if (!$user) {
                    return [
                        'success' => false,
                        'message' => LanguageHelper::getMessage(
                            'لا يمكننا العثور على مستخدم بهذا البريد الإلكتروني.',
                            'We cannot find a user with that email address.'
                        )
                    ];
                }
                
                // Create a custom token
                $token = $this->createToken($user);
                
                // Send notification
                $user->notify(new PasswordResetNotification($token, $model));
                
                return [
                    'success' => true,
                    'message' => LanguageHelper::getMessage(
                        'تم إرسال رابط إعادة تعيين كلمة المرور بنجاح.',
                        'Password reset link sent successfully.'
                    )
                ];
            } catch (\Exception $e) {
                Log::error('Error sending password reset link: ' . $e->getMessage());
                return [
                    'success' => false, // Changed to false to match the error message
                    'message' => LanguageHelper::getMessage(
                        'حدث خطأ أثناء إرسال رابط إعادة تعيين كلمة المرور.',
                        'An error occurred while sending the password reset link.'
                    ),
                    'error' => $e->getMessage()
                ];
            }
        }
        
        /**
         * Reset the user's password.
         *
         * @param array $data
         * @param string $model The model type (user, factory, center)
         * @return array
         */
        public function resetPassword(array $data, string $model = 'user'): array
        {
            try {
                // Validate token
                if (!$this->validateToken($data['email'], $data['token'])) {
                    return [
                        'success' => false,
                        'message' => LanguageHelper::getMessage(
                            'رمز إعادة تعيين كلمة المرور غير صالح أو منتهي الصلاحية.',
                            'This password reset token is invalid or has expired.'
                        )
                    ];
                }
                
                // Determine which model to use
                $modelClass = $this->getModelClass($model);
                $user = $modelClass::where('email', $data['email'])->first();
                
                if (!$user) {
                    return [
                        'success' => false,
                        'message' => LanguageHelper::getMessage(
                            'لا يمكننا العثور على مستخدم بهذا البريد الإلكتروني.',
                            'We cannot find a user with that email address.'
                        )
                    ];
                }
                
                // Update the password
                $user->password = Hash::make($data['password']);
                $user->save();
                
                // Delete the token
                $this->deleteToken($data['email']);
                
                // Revoke tokens based on model type
                if (method_exists($user, 'tokens')) {
                    if ($model === 'user') {
                        $user->tokens()->where('name', 'AdminToken')->delete();
                    } elseif ($model === 'factory') {
                        $user->tokens()->where('name', 'FactoryUserToken')->delete();
                    } elseif ($model === 'shipping') {
                        $user->tokens()->where('name', 'shipping')->delete();
                    }
                }
                
                return [
                    'success' => true,
                    'message' => LanguageHelper::getMessage(
                        'تم إعادة تعيين كلمة المرور بنجاح.',
                        'Password has been reset successfully.'
                    )
                ];
            } catch (\Exception $e) {
                Log::error('Error resetting password: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
                return [
                    'success' => false, // Changed to false to match the error message
                    'message' => LanguageHelper::getMessage(
                        'حدث خطأ أثناء إعادة تعيين كلمة المرور.',
                        'An error occurred while resetting the password.'
                    ),
                    'error' => $e->getMessage()
                ];
            }
        }
        
        /**
         * Create a new token for the user.
         *
         * @param object $user
         * @return string
         */
        protected function createToken($user): string
        {
            $token = Str::random(64);
            
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($token),
                    'created_at' => now()
                ]
            );
            
            return $token;
        }
        
        /**
         * Validate a password reset token.
         *
         * @param string $email
         * @param string $token
         * @return bool
         */
        protected function validateToken(string $email, string $token): bool
        {
            $tokenRecord = DB::table('password_reset_tokens')
                ->where('email', $email)
                ->first();
                
            if (!$tokenRecord) {
                Log::info("No token found for email: {$email}");
                return false;
            }
            
            $validToken = Hash::check($token, $tokenRecord->token);
            if (!$validToken) {
                Log::info("Token validation failed for email: {$email}");
            }
            
            // Check if token has expired (default: 60 minutes)
            $expireMinutes = config('auth.passwords.users.expire', 60);
            $createTime = Carbon::parse($tokenRecord->created_at);
            
            if (now()->diffInMinutes($createTime) > $expireMinutes) {
                Log::info("Token expired for email: {$email}. Created at: {$tokenRecord->created_at}");
                $this->deleteToken($email);
                return false;
            }
            
            return $validToken;
        }
        
        /**
         * Delete a password reset token.
         *
         * @param string $email
         * @return void
         */
        protected function deleteToken(string $email): void
        {
            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->delete();
        }
        
        /**
         * Get the appropriate model class based on model type.
         *
         * @param string $model
         * @return string
         * @throws \InvalidArgumentException
         */
        protected function getModelClass(string $model): string
        {
            $modelMap = [
                'user' => 'App\Models\User',
                'factory' => 'App\Models\FactoryUser',
                'center' => 'App\Models\Center',
            ];
            
            if (!isset($modelMap[$model])) {
                throw new \InvalidArgumentException("Unsupported model type: {$model}");
            }
            
            return $modelMap[$model];
        }
    }