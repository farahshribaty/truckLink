<?php

namespace App\Services\Factory;

use App\Models\Factory;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Models\FactoryAddress;
use App\Helpers\LanguageHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Exception;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use App\Helpers\ResponseHelper;
use App\Http\Requests\Authentication\Factory\EmployeeRequest;
use App\Services\Factory\PasswordResetService;

class FactoryAuthService
{

    protected $passwordResetService;
    
    /**
     * Create a new service instance.
     *
     * @param PasswordResetService $passwordResetService
     * @return void
     */
    public function __construct(PasswordResetService $passwordResetService)
    {
        $this->passwordResetService = $passwordResetService;
    }
    /**
     * Register a new factory account with its admin user.
     *
     * @param array $userData User data
     * @param array $factoryData Factory data
     * @param UploadedFile|null $commercialRecord Commercial record document
     * @return array
     * @throws \Exception
     */
    public function register(array $userData, array $factoryData, ?UploadedFile $commercialRecord = null): array
    {
        try {
            DB::beginTransaction();
            
            // Check if username already exists
            if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                throw ValidationException::withMessages([
                    'user_name' => [
                        LanguageHelper::getMessage(
                            'اسم المستخدم مستخدم بالفعل.', 
                            'Username is already taken.'
                        )
                    ],
                ]);
            }
            
            // Check if email already exists
            if (FactoryUser::where('email', $userData['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => [
                        LanguageHelper::getMessage(
                            'البريد الإلكتروني مستخدم بالفعل.', 
                            'Email is already in use.'
                        )
                    ],
                ]);
            }
            
            // Check if phone already exists
            if (FactoryUser::where('phone', $userData['phone'])->exists()) {
                throw ValidationException::withMessages([
                    'phone' => [
                        LanguageHelper::getMessage(
                            'رقم الهاتف مستخدم بالفعل.', 
                            'Phone number is already in use.'
                        )
                    ],
                ]);
            }
            
            // Hash password
            $userData['password'] = Hash::make($userData['password']);
            
            // Set required fields
            $userData['is_admin'] = true;
            $userData['is_active'] = true;
            $userData['is_factory'] = true;
            $userData['is_verified'] = false;
            
            // Ensure all required fields are present
            $requiredFields = ['first_name', 'last_name', 'phone',  'user_name', 'email', 'password'];
            foreach ($requiredFields as $field) {
                if (!isset($userData[$field])) {
                    throw ValidationException::withMessages([
                        $field => [
                            LanguageHelper::getMessage(
                                "حقل {$field} مطلوب.", 
                                "The {$field} field is required."
                            )
                        ],
                    ]);
                }
            }
            
            // Create the factory user
            $user = FactoryUser::create($userData);
            
            // Set registration date for factory
            $factoryData['user_id'] = $user->id;
            $factoryData['registration_date'] = now();
            $factoryData['active_status'] = false; // Factory starts as inactive until verified
            
            // Create the associated factory
            $factory = Factory::create($factoryData);
            
            // Upload commercial record document if provided
            if ($commercialRecord) {
                $this->uploadCommercialRecord($user->id, $commercialRecord);
            }
            
            // Generate verification token
            $verificationToken = $this->generateVerificationToken($user);
        
            // Create token
            $token = $user->createToken('FactoryUserToken')->accessToken;
            
            DB::commit();
            
            return [
                'user' => $user,
                'factory' => $factory,
                'token' => $token,
                'message' => LanguageHelper::getMessage(
                    'تم تسجيل المصنع بنجاح. يرجى تفعيل الحساب عن طريق إضافة المستندات المطلوبة.',
                    'Factory registered successfully. Please activate your account by adding the required documents.'
                ),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Login a factory user.
     *
     * @param string $username Username or email
     * @param string $password Password
     * @return array
     * @throws ValidationException
     */
    public function login(string $username, string $password): array
    {
        // Find the user by username or email
        $user = FactoryUser::where('user_name', $username)
            ->orWhere('email', $username)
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
        
        // Check if user is blocked
        if ($user->is_blocked === 'true') {
            $blockReason = $user->block_reason ?? LanguageHelper::getMessage('حسابك محظور.', 'Your account is blocked.');
            throw ValidationException::withMessages([
                'user' => [
                    $blockReason . ' ' . LanguageHelper::getMessage(
                        'يرجى التواصل مع الإدارة.',
                        'Please contact admin.'
                    )
                ],
            ]);
        }
        
        // Revoke previous tokens if using Passport
        $user->tokens()->delete();
        
        // Create token
        $token = $user->createToken('FactoryUserToken')->accessToken;
        
        // Get the factory
        $factory = null;
        $addresses = null;
        
        if ($user->is_admin) {
            $factory = $user->factory;
            if ($factory) {
                $factory->load('addresses');
                $addresses = $factory->addresses;
            }
        } else {
            $factory = $user->employeeOf;
            if ($factory) {
                $factory->load('addresses');
                $addresses = $factory->addresses;
            }
        }
        
        return [
            'user' => $user,
            'factory' => $factory,
            'addresses' => $addresses,
            'token' => $token,
        ];
    }
    
    /**
     * Logout the current user.
     *
     * @param FactoryUser $user
     * @return array
     */
    public function logout(FactoryUser $user): array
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
 * Upload commercial record document for verification.
 *
 * @param int $userId
 * @param \Illuminate\Http\UploadedFile $file
 * @return array
 */
public function uploadCommercialRecord(int $userId, UploadedFile $file): array
{
    try {
        DB::beginTransaction();
        
        // Comprehensive validation - all business logic here
        if (!$file->isValid()) {
            throw ValidationException::withMessages([
                'commercial_record' => [__('messages.document_invalid')]
            ]);
        }
        
        // Validate file extension
        $extension = strtolower($file->getClientOriginalExtension());
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
        
        if (!in_array($extension, $allowedExtensions)) {
            throw ValidationException::withMessages([
                'commercial_record' => [__('messages.document_invalid_type')]
            ]);
        }
        
        // Validate MIME type
        $mimeType = $file->getMimeType();
        $validMimeTypes = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'pdf' => ['application/pdf']
        ];
        
        if (!isset($validMimeTypes[$extension]) || !in_array($mimeType, $validMimeTypes[$extension])) {
            Log::warning("MIME type mismatch during commercial record upload. Extension: {$extension}, MIME: {$mimeType}");
            throw ValidationException::withMessages([
                'commercial_record' => [__('messages.document_invalid_content')]
            ]);
        }
        
        // Validate file content
        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
            $imageInfo = @getimagesize($file->getRealPath());
            if (!$imageInfo) {
                Log::warning("Invalid image content detected");
                throw ValidationException::withMessages([
                    'commercial_record' => [__('messages.document_invalid_content')]
                ]);
            }
        } elseif ($extension === 'pdf') {
            $content = file_get_contents($file->getRealPath());
            if (strpos($content, '%PDF-') !== 0) {
                Log::warning("Invalid PDF header detected");
                throw ValidationException::withMessages([
                    'commercial_record' => [__('messages.document_invalid_content')]
                ]);
            }
        }
        
        // Validate file size
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($file->getSize() > $maxSize) {
            throw ValidationException::withMessages([
                'commercial_record' => [__('messages.document_size_exceeded')]
            ]);
        }
        
        // Check limit of uploads per user
        $existingRecords = FactoryFile::where('factory_user_id', $userId)
            ->where('file_type', 'commercial_record')
            ->count();
            
        if ($existingRecords >= 3) { // Limit to 3 commercial records
            throw ValidationException::withMessages([
                'commercial_record' => [__('messages.too_many_commercial_records')]
            ]);
        }
        
        // Create secure filename
        $safeFilename = 'commercial_record_' . time() . '_' . Str::random(10) . '.' . $extension;
        
        // Store file
        $path = 'factory_files/' . $userId . '/commercial_records';
        $fullPath = $file->storeAs($path, $safeFilename, 'public');
        
        if (!$fullPath) {
            throw new Exception(__('messages.document_storage_failed'));
        }
        
        // Create file record
        $fileRecord = FactoryFile::create([
            'factory_user_id' => $userId,
            'file_type' => 'commercial_record',
            'file_path' => $fullPath,
            'uploaded_at' => now(),
        ]);
        
        // Find the user and factory
        $user = FactoryUser::findOrFail($userId);
        $factory = $user->factory;
        
        if ($factory) {
            // Activate the factory (but still not verified)
            $factory->active_status = true;
            $factory->save();
            
            // Create verification request for admin
            $this->createVerificationRequest($factory->id);
            
            // Log the factory activation
            Log::info("Factory activated after commercial record upload. Factory ID: {$factory->id}");
        }
        
        DB::commit();
        
        return [
            'success' => true,
            'file' => $fileRecord,
            'message' => __('messages.commercial_record_uploaded'),
        ];
    } catch (ValidationException $e) {
        DB::rollBack();
        throw $e;
    } catch (Exception $e) {
        DB::rollBack();
        Log::error("Error uploading commercial record: " . $e->getMessage());
        throw $e;
    }
}
    
    /**
     * Validate commercial record file.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @throws \Illuminate\Validation\ValidationException
     * @return void
     */
    private function validateCommercialRecordFile(UploadedFile $file): void
    {
        // Check if file is valid
        if (!$file->isValid()) {
            throw ValidationException::withMessages([
                'commercial_record' => [__('messages.document_invalid')]
            ]);
        }
        
        // Get extension and check against allowed types
        $extension = strtolower($file->getClientOriginalExtension());
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
        
        if (!in_array($extension, $allowedExtensions)) {
            throw ValidationException::withMessages([
                'commercial_record' => [__('messages.document_invalid_type')]
            ]);
        }
        
        // Check MIME type matches extension
        $mimeType = $file->getMimeType();
        $validMimeTypes = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'pdf' => ['application/pdf']
        ];
        
        if (!in_array($mimeType, $validMimeTypes[$extension])) {
            Log::warning("MIME type mismatch during commercial record upload. Extension: {$extension}, MIME: {$mimeType}");
            throw ValidationException::withMessages([
                'commercial_record' => [__('messages.document_invalid_content')]
            ]);
        }
        
        // Additional validation for file content
        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
            // Verify image is actually valid
            $imageInfo = @getimagesize($file->getRealPath());
            if (!$imageInfo) {
                Log::warning("Invalid image content detected");
                throw ValidationException::withMessages([
                    'commercial_record' => [__('messages.document_invalid_content')]
                ]);
            }
        } elseif ($extension === 'pdf') {
            // Check PDF header
            $content = file_get_contents($file->getRealPath());
            if (strpos($content, '%PDF-') !== 0) {
                Log::warning("Invalid PDF header detected");
                throw ValidationException::withMessages([
                    'commercial_record' => [__('messages.document_invalid_content')]
                ]);
            }
        }
        
        // Check file size
        $maxSize = 5120 * 1024; // 5MB in kilobytes
        if ($file->getSize() > $maxSize) {
            throw ValidationException::withMessages([
                'commercial_record' => [__('messages.document_size_exceeded')]
            ]);
        }
    }
    
    /**
     * Create verification request for admin
     *
     * @param int $factoryId Factory ID to be verified
     * @return void
     */
    private function createVerificationRequest(int $factoryId): void
    {
        try {
            // Get factory information
            $factory = Factory::with('user')->findOrFail($factoryId);
            
            // Create a record in verification_requests table
            $verificationRequest = DB::table('verification_requests')->insertGetId([
                'factory_id' => $factoryId,
                'status' => 'pending',
                'submitted_at' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ]);
            
            // Log the request creation
            Log::info("Verification request created for factory ID {$factoryId}");
            
            // Notify admin about new verification request (if notification system exists)
            $this->notifyAdminAboutVerificationRequest($factory);
            
        } catch (\Exception $e) {
            // Log the error but don't throw it - verification request creation failure
            // shouldn't break the document upload process
            Log::error("Failed to create verification request for factory ID {$factoryId}: " . $e->getMessage());
        }
    }

    /**
     * Notify admin about new factory verification request
     *
     * @param Factory $factory Factory requesting verification
     * @return void
     */
    private function notifyAdminAboutVerificationRequest(Factory $factory): void
    {
        try {
            // Get admin users (you might need to adjust this query based on your system)
            $adminEmails = DB::table('admins')
                ->where('role', 'super-admin')
                ->orWhere('permissions', 'like', '%factory_verification%')
                ->pluck('email')
                ->toArray();
                
            if (empty($adminEmails)) {
                Log::warning("No admin users found to notify about factory verification request");
                return;
            }
            
            // If you have notification system
            if (class_exists('Notification')) {
                // Create notification data
                $notificationData = [
                    'type' => 'factory_verification_request',
                    'factory_id' => $factory->id,
                    'factory_name' => $factory->factory_name,
                    'factory_admin' => $factory->user->full_name,
                    'factory_contact' => $factory->user->phone,
                    'submitted_at' => now()->toDateTimeString(),
                    'status' => 'pending',
                ];
                
                // Store notification for each admin
                foreach ($adminEmails as $email) {
                    DB::table('admin_notifications')->insert([
                        'email' => $email,
                        'data' => json_encode($notificationData),
                        'read' => false,
                        'created_at' => now(),
                    ]);
                }
            }
            
            // If you have an email notification system
            // Mail::to($adminEmails)->send(new FactoryVerificationRequestMail($factory));
            
            Log::info("Notification sent to admins about verification request for factory ID {$factory->id}");
        } catch (\Exception $e) {
            Log::error("Failed to notify admin about verification request: " . $e->getMessage());
        }
    }
    
    /**
     * Generate verification token for user.
     *
     * @param FactoryUser $user
     * @return string
     */
    protected function generateVerificationToken(FactoryUser $user): string
    {
        $token = Str::random(64);
        
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => $token,
                'created_at' => now()
            ]
        );
        
        return $token;
    }
    
    /**
     * Send reset code to user's phone.
     *
     * @param FactoryUser $user
     * @return string Reset code
     */
    protected function sendResetCodeToPhone(FactoryUser $user): string
    {
        // Generate a random 6-digit code
        $code = (string) random_int(100000, 999999);
        
        // Store code in database with expiration
        DB::table('verification_codes')->updateOrInsert(
            ['user_id' => $user->id, 'type' => 'password_reset'],
            [
                'code' => Hash::make($code),
                'expires_at' => now()->addMinutes(15),
                'created_at' => now()
            ]
        );
        
        // Send SMS logic - implement using SMS service
        // SMSService::send($user->phone, "Your verification code is: {$code}");
        
        return $code;
    }
    
    /**
     * Verify reset code.
     *
     * @param FactoryUser $user
     * @param string $code
     * @return bool
     * @throws ValidationException
     */
    protected function verifyResetCode(FactoryUser $user, string $code): bool
    {
        // Get code record
        $codeRecord = DB::table('verification_codes')
            ->where('user_id', $user->id)
            ->where('type', 'password_reset')
            ->first();
        
        // Check if code exists and not expired
        if (!$codeRecord || now()->isAfter(Carbon::parse($codeRecord->expires_at))) {
            throw ValidationException::withMessages([
                'verification_code' => [
                    LanguageHelper::getMessage(
                        'الرمز غير صالح أو منتهي الصلاحية.',
                        'The code is invalid or has expired.'
                    )
                ],
            ]);
        }
        
        // Verify code
        if (!Hash::check($code, $codeRecord->code)) {
            throw ValidationException::withMessages([
                'verification_code' => [
                    LanguageHelper::getMessage(
                        'الرمز غير صحيح.',
                        'The code is incorrect.'
                    )
                ],
            ]);
        }
        
        // Delete used code
        DB::table('verification_codes')
            ->where('user_id', $user->id)
            ->where('type', 'password_reset')
            ->delete();
        
        return true;
    }
    
    public function forgotPassword(array $credentials): array
    {
        try {
            // Validate email exists
            $user = FactoryUser::where('email', $credentials['email'])->first();
                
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
            
            // Send password reset link via email
            try {
                $this->passwordResetService->sendResetLink($credentials['email'], 'factory');
                
                // If we get here, it means no exception was thrown, so the email was sent successfully
                Log::info("Password reset link sent successfully to: {$credentials['email']}");
                
                return [
                    'success' => true, // Force success to true
                    'message' => LanguageHelper::getMessage(
                        'تم إرسال رابط إعادة تعيين كلمة المرور بنجاح.',
                        'Password reset link has been sent to your email.'
                    ),
                    'email' => $user->email
                ];
            } catch (\Exception $e) {
                Log::error("Failed to send password reset email: " . $e->getMessage());
                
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
            Log::error("Error in forgotPassword: " . $e->getMessage());
            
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
     * Reset factory user password.
     *
     * @param array $data
     * @return array
     */
    public function resetPassword(array $data): array
    {
        try {
            // Reset password using the common service
            $result = $this->passwordResetService->resetPassword($data, 'factory');
            
            // Ensure the success status matches the message
            $isSuccessMessage = str_contains($result['message'] ?? '', 'تم إعادة تعيين') || 
                               str_contains($result['message'] ?? '', 'reset successfully');
            
            return [
                'success' => $isSuccessMessage, // Ensure this is correctly set
                'message' => $result['message']
            ];
        } catch (\Exception $e) {
            Log::error("Error in resetPassword: " . $e->getMessage());
            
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
     * Change user password.
     *
     * @param FactoryUser $user
     * @param array $data
     * @return array
     */
    public function changePassword(FactoryUser $user, array $data): array
    {
        // Verify old password
        if (!Hash::check($data['old_password'], $user->password)) {
            throw ValidationException::withMessages([
                'old_password' => [
                    LanguageHelper::getMessage(
                        'كلمة المرور الحالية غير صحيحة.',
                        'Current password is incorrect.'
                    )
                ],
            ]);
        }
        
        // Update password
        $user->password = Hash::make($data['new_password']);
        $user->save();
        
        return [
            'message' => LanguageHelper::getMessage(
                'تم تغيير كلمة المرور بنجاح.',
                'Password changed successfully.'
            ),
        ];
    }
    
    /**
     * Update user profile.
     *
     * @param FactoryUser $user
     * @param array $userData
     * @param array|null $factoryData
     * @return array
     */
    public function updateProfile(FactoryUser $user, array $userData, ?array $factoryData = null): array
    {
        try {
            DB::beginTransaction();
            
            // Check username uniqueness if changed
            if (isset($userData['user_name']) && $userData['user_name'] !== $user->user_name) {
                if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                    throw ValidationException::withMessages([
                        'user_name' => [
                            LanguageHelper::getMessage(
                                'اسم المستخدم مستخدم بالفعل.',
                                'Username is already taken.'
                            )
                        ],
                    ]);
                }
            }
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $user->email) {
                if (FactoryUser::where('email', $userData['email'])->exists()) {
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
            
            // Check phone uniqueness if changed
            if (isset($userData['phone']) && $userData['phone'] !== $user->phone) {
                if (FactoryUser::where('phone', $userData['phone'])->exists()) {
                    throw ValidationException::withMessages([
                        'phone' => [
                            LanguageHelper::getMessage(
                                'رقم الهاتف مستخدم بالفعل.',
                                'Phone number is already in use.'
                            )
                        ],
                    ]);
                }
            }
            
            // Update user
            $user->update($userData);
            
            // Update factory if data provided and user has a factory
            if ($factoryData && $user->is_admin && $user->factory) {
                $user->factory->update($factoryData);
            }
            
            DB::commit();
            
            // Reload user with factory
            $user->load('factory');
            
            return [
                'user' => $user,
                'factory' => $user->factory,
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
     * Delete user account.
     *
     * @param FactoryUser $user
     * @return array
     */
    public function deleteAccount(FactoryUser $user): array
    {
        try {
            DB::beginTransaction();
            
            // Check if user is a factory admin
            if ($user->is_admin && $user->factory) {
                // Get factory ID for reference
                $factoryId = $user->factory->id;
                $factoryName = $user->factory->factory_name;
                
                // Get shipment requests
                $hasActiveShipments = $user->factory->hasActiveShipments();
                
                if ($hasActiveShipments) {
                    $errorMessage = LanguageHelper::getMessage(
                        'لا يمكن حذف الحساب بينما توجد شحنات نشطة.',
                        'Cannot delete account while there are active shipments.'
                    );
                    throw new Exception($errorMessage);
                }
                
                // Save factory data for historical references if needed
                
                // Delete factory (cascade delete will handle related records)
                $user->factory->delete();
            } else {
                // Just delete the user
                $user->delete();
            }
            
            DB::commit();
            
            return [
                'message' => LanguageHelper::getMessage(
                    'تم حذف الحساب بنجاح.',
                    'Account deleted successfully.'
                ),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Add a new address for a factory.
     *
     * @param Factory $factory
     * @param array $addressData
     * @return array
     */
    public function addFactoryAddress(Factory $factory, array $addressData): array
    {
        try {
            DB::beginTransaction();
            
            $addressData['factory_id'] = $factory->id;
            
            // Check if this is marked as main address
            if (isset($addressData['is_main']) && $addressData['is_main']) {
                // Set all other addresses as non-main
                FactoryAddress::where('factory_id', $factory->id)
                    ->update(['is_main' => false]);
            }
            
            // If this is the first address, make it main by default
            if (!$factory->addresses()->exists()) {
                $addressData['is_main'] = true;
            }
            
            $address = FactoryAddress::create($addressData);
            
            DB::commit();
            
            return [
                'address' => $address,
                'message' => LanguageHelper::getMessage(
                    'تم إضافة العنوان بنجاح.',
                    'Address added successfully.'
                ),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Update a factory address.
     *
     * @param Factory $factory
     * @param int $addressId
     * @param array $addressData
     * @return array
     */
    public function updateFactoryAddress(Factory $factory, int $addressId, array $addressData): array
    {
        try {
            DB::beginTransaction();
            
            $address = FactoryAddress::where('id', $addressId)
                ->where('factory_id', $factory->id)
                ->firstOrFail();
            
            // Check if this is being set as main address
            if (isset($addressData['is_main']) && $addressData['is_main'] && !$address->is_main) {
                // Set all other addresses as non-main
                FactoryAddress::where('factory_id', $factory->id)
                    ->where('id', '!=', $addressId)
                    ->update(['is_main' => false]);
            }
            
            $address->update($addressData);
            
            DB::commit();
            
            return [
                'address' => $address,
                'message' => LanguageHelper::getMessage(
                    'تم تحديث العنوان بنجاح.',
                    'Address updated successfully.'
                ),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Delete a factory address.
     *
     * @param Factory $factory
     * @param int $addressId
     * @return array
     */
    public function deleteFactoryAddress(Factory $factory, int $addressId): array
    {
        try {
            DB::beginTransaction();
            
            $address = FactoryAddress::where('id', $addressId)
                ->where('factory_id', $factory->id)
                ->firstOrFail();
            
            // Check if this is the main address
            $wasMain = $address->is_main;
            
            // Delete the address
            $address->delete();
            
            // If deleted address was main and there are other addresses, make the first one main
            if ($wasMain) {
                $newMainAddress = $factory->addresses()->first();
                if ($newMainAddress) {
                    $newMainAddress->is_main = true;
                    $newMainAddress->save();
                }
            }
            
            DB::commit();
            
            return [
                'message' => LanguageHelper::getMessage(
                    'تم حذف العنوان بنجاح.',
                    'Address deleted successfully.'
                ),
                'new_main_address_id' => $wasMain && isset($newMainAddress) ? $newMainAddress->id : null,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Register a new employee for a factory.
     *
     * @param FactoryUser $admin Admin user creating the employee
     * @param EmployeeRequest $request The validated request
     * @return array
     */
    public function registerEmployee(FactoryUser $admin, EmployeeRequest $request): array
    {
        try {
            DB::beginTransaction();
            
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                throw ValidationException::withMessages([
                    'user' => [
                        LanguageHelper::getMessage(
                            'ليس لديك صلاحية لإنشاء موظفين.',
                            'You do not have permission to create employees.'
                        )
                    ],
                ]);
            }
            
            // Check if factory is active
            if (!$admin->factory->active_status) {
                throw ValidationException::withMessages([
                    'factory' => [
                        LanguageHelper::getMessage(
                            'المصنع غير مفعل. يرجى تفعيل المصنع أولاً.',
                            'Factory is not active. Please activate the factory first.'
                        )
                    ],
                ]);
            }
            
            // Extract validated data from request
            $userData = $request->validated();
            
            // Hash password
            $userData['password'] = Hash::make($userData['password']);
            
            // Set employee role and other flags
            $userData['is_admin'] = false;
            $userData['is_active'] = true;
            $userData['is_factory'] = true;
            $userData['is_verified'] = true;
            $userData['factory_id'] = $admin->factory->id;
            
            // Create the employee
            $employee = FactoryUser::create($userData);
            
            DB::commit();
            
            return [
                'user' => $employee,
                'message' => LanguageHelper::getMessage(
                    'تم إنشاء حساب الموظف بنجاح.',
                    'Employee account created successfully.'
                ),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
/**
 * Delete an employee account.
 *
 * @param FactoryUser $admin Admin user deleting the employee
 * @param int $employeeId Employee ID to delete
 * @return array
 */
public function deleteEmployee(FactoryUser $admin, int $employeeId): array
{
    try {
        DB::beginTransaction();
        
        // Verify admin is a factory admin
        if (!$admin->is_admin || !$admin->factory) {
            throw ValidationException::withMessages([
                'user' => [
                    LanguageHelper::getMessage(
                        'ليس لديك صلاحية لحذف موظفين.',
                        'You do not have permission to delete employees.'
                    )
                ],
            ]);
        }
        
        // Find employee
        $employee = FactoryUser::where('id', $employeeId)
            ->where('factory_id', $admin->factory->id)
            ->where('is_admin', false)
            ->firstOrFail();
            
        // Delete employee
        $employee->delete();
        
        DB::commit();
        
        return [
            'message' => LanguageHelper::getMessage(
                'تم حذف حساب الموظف بنجاح.',
                'Employee account deleted successfully.'
            ),
        ];
    } catch (Exception $e) {
        DB::rollBack();
        throw $e;
    }
}

/**
 * Get employee list for a factory.
 *
 * @param FactoryUser $admin Admin user
 * @return array
 */
public function getEmployees(FactoryUser $admin): array
{
    // Verify admin is a factory admin
    if (!$admin->is_admin || !$admin->factory) {
        throw ValidationException::withMessages([
            'user' => [
                LanguageHelper::getMessage(
                    'ليس لديك صلاحية لعرض الموظفين.',
                    'You do not have permission to view employees.'
                )
            ],
        ]);
    }
    
    $employees = FactoryUser::where('factory_id', $admin->factory->id)
        ->where('is_admin', false)
        ->get();
        
    return [
        'employees' => $employees,
    ];
}

/**
 * Update employee account (Admin only).
 *
 * @param FactoryUser $admin Admin user updating the employee
 * @param int $employeeId Employee ID to update
 * @param array $userData New user data
 * @return array
 */
public function updateEmployee(FactoryUser $admin, int $employeeId, array $userData): array
{
    try {
        DB::beginTransaction();
        
        // Verify admin is a factory admin
        if (!$admin->is_admin || !$admin->factory) {
            throw ValidationException::withMessages([
                'user' => [
                    LanguageHelper::getMessage(
                        'ليس لديك صلاحية لتعديل بيانات الموظفين.',
                        'You do not have permission to update employee information.'
                    )
                ],
            ]);
        }
        
        // Find employee
        $employee = FactoryUser::where('id', $employeeId)
            ->where('factory_id', $admin->factory->id)
            ->where('is_admin', false)
            ->firstOrFail();
            
        // Check username uniqueness if changed
        if (isset($userData['user_name']) && $userData['user_name'] !== $employee->user_name) {
            if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                throw ValidationException::withMessages([
                    'user_name' => [
                        LanguageHelper::getMessage(
                            'اسم المستخدم مستخدم بالفعل.',
                            'Username is already taken.'
                        )
                    ],
                ]);
            }
        }
        
        // Check email uniqueness if changed
        if (isset($userData['email']) && $userData['email'] !== $employee->email) {
            if (FactoryUser::where('email', $userData['email'])->exists()) {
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
        
        // Check phone uniqueness if changed
        if (isset($userData['phone']) && $userData['phone'] !== $employee->phone) {
            if (FactoryUser::where('phone', $userData['phone'])->exists()) {
                throw ValidationException::withMessages([
                    'phone' => [
                        LanguageHelper::getMessage(
                            'رقم الهاتف مستخدم بالفعل.',
                            'Phone number is already in use.'
                        )
                    ],
                ]);
            }
        }
        
        // Hash password if provided
        if (isset($userData['password'])) {
            $userData['password'] = Hash::make($userData['password']);
        }
        
        // Update employee
        $employee->update($userData);
        
        DB::commit();
        
        return [
            'user' => $employee,
            'message' => LanguageHelper::getMessage(
                'تم تحديث بيانات الموظف بنجاح.',
                'Employee information updated successfully.'
            ),
        ];
    } catch (Exception $e) {
        DB::rollBack();
        throw $e;
    }
}

/**
 * Set employee active status (Admin only).
 *
 * @param FactoryUser $admin Admin user
 * @param int $employeeId Employee ID
 * @param bool $active Active status
 * @return array
 */
public function setEmployeeActiveStatus(FactoryUser $admin, int $employeeId, bool $active): array
{
    try {
        DB::beginTransaction();
        
        // Verify admin is a factory admin
        if (!$admin->is_admin || !$admin->factory) {
            throw ValidationException::withMessages([
                'user' => [
                    LanguageHelper::getMessage(
                        'ليس لديك صلاحية لتغيير حالة الموظفين.',
                        'You do not have permission to change employee status.'
                    )
                ],
            ]);
        }
        
        // Find employee
        $employee = FactoryUser::where('id', $employeeId)
            ->where('factory_id', $admin->factory->id)
            ->where('is_admin', false)
            ->firstOrFail();
            
        // Update status
        $employee->is_active = $active;
        $employee->save();
        
        // If deactivating, revoke tokens
        if (!$active) {
            $employee->tokens()->delete();
        }
        
        DB::commit();
        
        $statusMessage = $active ? 
            LanguageHelper::getMessage('تفعيل', 'activated') : 
            LanguageHelper::getMessage('تعطيل', 'deactivated');
        
        return [
            'user' => $employee,
            'message' => LanguageHelper::getMessage(
                "تم {$statusMessage} حساب الموظف بنجاح.",
                "Employee account {$statusMessage} successfully."
            ),
        ];
    } catch (Exception $e) {
        DB::rollBack();
        throw $e;
    }
}

/**
 * Get factory verification status.
 *
 * @param FactoryUser $user Factory user
 * @return array
 */
public function getVerificationStatus(FactoryUser $user): array
{
    // Check if user has factory
    if (!$user->factory) {
        throw ValidationException::withMessages([
            'user' => [
                LanguageHelper::getMessage(
                    'ليس لديك مصنع مرتبط بحسابك.',
                    'You do not have a factory associated with your account.'
                )
            ],
        ]);
    }
    
    // Get commercial records
    $commercialRecords = FactoryFile::where('factory_user_id', $user->id)
        ->where('file_type', 'commercial_record')
        ->get();
    
    // Check if factory is activated
    $isActivated = $user->factory->active_status;
    
    // Check if user is verified
    $isVerified = $user->is_verified;
    
    // Get verification message
    $verificationMessage = '';
    if ($isActivated && $isVerified) {
        $verificationMessage = LanguageHelper::getMessage(
            'تم تفعيل المصنع وحسابك بنجاح.',
            'Your factory and account have been successfully verified.'
        );
    } elseif ($commercialRecords->isEmpty()) {
        $verificationMessage = LanguageHelper::getMessage(
            'يرجى رفع السجل التجاري للمصنع لتفعيل حسابك.',
            'Please upload your factory commercial record to verify your account.'
        );
    } else {
        $verificationMessage = LanguageHelper::getMessage(
            'تم رفع السجل التجاري وحسابك قيد المراجعة من قبل الإدارة.',
            'Commercial record has been uploaded and your account is under review by administration.'
        );
    }
    
    return [
        'is_activated' => $isActivated,
        'is_verified' => $isVerified,
        'has_commercial_records' => !$commercialRecords->isEmpty(),
        'commercial_records' => $commercialRecords,
        'verification_message' => $verificationMessage,
    ];
}

/**
 * Get factory profile with all related data.
 *
 * @param FactoryUser $user Factory user
 * @return array
 */
public function getFactoryProfile(FactoryUser $user): array
{
    // Check if user has factory
    if (!$user->factory) {
        throw ValidationException::withMessages([
            'user' => [
                LanguageHelper::getMessage(
                    'ليس لديك مصنع مرتبط بحسابك.',
                    'You do not have a factory associated with your account.'
                )
            ],
        ]);
    }
    
    // Load factory with addresses
    $factory = $user->factory;
    $factory->load('addresses');
    
    // Get commercial records
    $commercialRecords = FactoryFile::where('factory_user_id', $user->id)
        ->where('file_type', 'commercial_record')
        ->get();
    
    // Get employees if user is admin
    $employees = [];
    if ($user->is_admin) {
        $employees = FactoryUser::where('factory_id', $factory->id)
            ->where('is_admin', false)
            ->get();
    }
    
    // Get verification status
    $verificationStatus = $this->getVerificationStatus($user);
    
    return [
        'user' => $user,
        'factory' => $factory,
        'addresses' => $factory->addresses,
        'main_address' => $factory->addresses->where('is_main', true)->first(),
        'commercial_records' => $commercialRecords,
        'employees' => $employees,
        'verification_status' => $verificationStatus,
    ];
}

/**
 * Verify factory with uploaded commercial records.
 * Admin dashboard use only.
 *
 * @param int $factoryId Factory ID to verify
 * @param bool $approved Approval status
 * @param string|null $notes Rejection notes if not approved
 * @return array
 */
public function verifyFactory(int $factoryId, bool $approved, ?string $notes = null): array
{
    try {
        DB::beginTransaction();
        
        // Find factory
        $factory = Factory::findOrFail($factoryId);
        
        // Find admin user
        $admin = $factory->user;
        
        if ($approved) {
            // Mark admin as verified
            $admin->is_verified = true;
            $admin->save();
            
            $message = LanguageHelper::getMessage(
                'تم تأكيد المصنع بنجاح.',
                'Factory verified successfully.'
            );
            
            // Send notification to factory admin
            $this->sendVerificationNotification($admin);
        } else {
            // Store rejection notes
            $rejectionData = [
                'factory_id' => $factoryId,
                'notes' => $notes,
                'rejected_at' => now(),
            ];
            
            // Store rejection in database
            DB::table('factory_rejections')->insert($rejectionData);
            
            $message = LanguageHelper::getMessage(
                'تم رفض تأكيد المصنع.',
                'Factory verification was rejected.'
            );
            
            // Send notification to admin with rejection reason
            $this->sendRejectionNotification($admin, $notes);
        }
        
        // Update verification request status
        DB::table('verification_requests')
            ->where('factory_id', $factoryId)
            ->update([
                'status' => $approved ? 'approved' : 'rejected',
                'processed_at' => now(),
                'admin_notes' => $notes,
                'updated_at' => now()
            ]);
        
        DB::commit();
        
        return [
            'factory' => $factory,
            'admin' => $admin,
            'message' => $message,
        ];
    } catch (Exception $e) {
        DB::rollBack();
        throw $e;
    }
}

/**
 * Send verification notification to factory admin
 *
 * @param FactoryUser $admin
 * @return void
 */
private function sendVerificationNotification(FactoryUser $admin): void
{
    try {
        // Check if the admin has an email
        if (empty($admin->email)) {
            Log::warning("Cannot send verification notification - admin user ID {$admin->id} has no email");
            return;
        }
        
        // If using Laravel's notification system
        if (class_exists('App\Notifications\FactoryVerifiedNotification')) {
            $admin->notify(new \App\Notifications\FactoryVerifiedNotification($admin->factory));
        }
        
        // Create in-app notification
        DB::table('notifications')->insert([
            'user_id' => $admin->id,
            'type' => 'factory_verified',
            'data' => json_encode([
                'factory_id' => $admin->factory->id,
                'factory_name' => $admin->factory->factory_name,
                'verified_at' => now()->toDateTimeString(),
            ]),
            'read' => false,
            'created_at' => now(),
        ]);
        
        Log::info("Verification notification sent to factory admin {$admin->id} for factory {$admin->factory->id}");
    } catch (Exception $e) {
        Log::error("Failed to send verification notification to factory admin {$admin->id}: " . $e->getMessage());
    }
}

/**
 * Send rejection notification to factory admin
 *
 * @param FactoryUser $admin
 * @param string|null $notes
 * @return void
 */
private function sendRejectionNotification(FactoryUser $admin, ?string $notes = null): void
{
    try {
        // Check if the admin has an email
        if (empty($admin->email)) {
            Log::warning("Cannot send rejection notification - admin user ID {$admin->id} has no email");
            return;
        }
        
        // Create in-app notification
        DB::table('notifications')->insert([
            'user_id' => $admin->id,
            'type' => 'factory_verification_rejected',
            'data' => json_encode([
                'factory_id' => $admin->factory->id,
                'factory_name' => $admin->factory->factory_name,
                'rejected_at' => now()->toDateTimeString(),
                'notes' => $notes,
            ]),
            'read' => false,
            'created_at' => now(),
        ]);
        
        // If using email notifications, uncomment this
        // if (class_exists('App\Notifications\FactoryRejectedNotification')) {
        //     $admin->notify(new \App\Notifications\FactoryRejectedNotification($admin->factory, $notes));
        // }
        
        Log::info("Rejection notification sent to factory admin {$admin->id} for factory {$admin->factory->id}");
    } catch (Exception $e) {
        Log::error("Failed to send rejection notification to factory admin {$admin->id}: " . $e->getMessage());
    }
}

/**
 * Block a factory user.
 * Admin dashboard use only.
 *
 * @param int $userId User ID to block
 * @param string|null $reason Block reason
 * @return array
 */
public function blockFactoryUser(int $userId, ?string $reason = null): array
{
    try {
        DB::beginTransaction();
        
        // Find user
        $user = FactoryUser::findOrFail($userId);
        
        // Block user
        $user->is_blocked = 'true';
        $user->block_reason = $reason;
        $user->save();
        
        // Revoke all tokens
        $user->tokens()->delete();
        
        // Log action
        Log::info("User ID {$userId} blocked by admin. Reason: " . ($reason ?? 'Not provided'));
        
        DB::commit();
        
        return [
            'user' => $user,
            'message' => LanguageHelper::getMessage(
                'تم حظر المستخدم بنجاح.',
                'User blocked successfully.'
            ),
        ];
    } catch (Exception $e) {
        DB::rollBack();
        throw $e;
    }
}

/**
 * Unblock a factory user.
 * Admin dashboard use only.
 *
 * @param int $userId User ID to unblock
 * @return array
 */
public function unblockFactoryUser(int $userId): array
{
    try {
        DB::beginTransaction();
        
        // Find user
        $user = FactoryUser::findOrFail($userId);
        
        // Unblock user
        $user->is_blocked = null;
        $user->block_reason = null;
        $user->save();
        
        // Log action
        Log::info("User ID {$userId} unblocked by admin");
        
        DB::commit();
        
        return [
            'user' => $user,
            'message' => LanguageHelper::getMessage(
                'تم إلغاء حظر المستخدم بنجاح.',
                'User unblocked successfully.'
            ),
        ];
    } catch (Exception $e) {
        DB::rollBack();
        throw $e;
    }
}



/**
 * Get factory statistics.
 *
 * @param FactoryUser $user
 * @return array
 */
public function getFactoryStatistics(FactoryUser $user): array
{
    if (!$user->is_admin || !$user->factory) {
        throw ValidationException::withMessages([
            'user' => [
                LanguageHelper::getMessage(
                    'ليس لديك صلاحية لعرض إحصائيات المصنع.',
                    'You do not have permission to view factory statistics.'
                )
            ],
        ]);
    }
    
    $factory = $user->factory;
    $factoryId = $factory->id;
    
    $totalEmployees = FactoryUser::where('factory_id', $factoryId)
        ->where('is_admin', false)
        ->count();
        
    $totalAddresses = FactoryAddress::where('factory_id', $factoryId)->count();
    
    $recentActivities = DB::table('activity_logs')
        ->where('factory_id', $factoryId)
        ->orderBy('created_at', 'desc')
        ->limit(10)
        ->get();
    
    
    return [
        'factory' => $factory,
        'stats' => [
            'total_employees' => $totalEmployees,
            'total_addresses' => $totalAddresses,
        ],
        'recent_activities' => $recentActivities,
        'message' => LanguageHelper::getMessage(
            'تم جلب إحصائيات المصنع بنجاح',
            'Factory statistics fetched successfully'
        ),
    ];
}
}