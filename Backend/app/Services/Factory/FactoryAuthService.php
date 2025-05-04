<?php

namespace App\Services\Factory;

use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Exception;
use App\Models\Factory;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Models\FactoryAddress;
use App\Http\Requests\Authentication\Factory\EmployeeRequest;
use App\Http\Resources\Admin\FactoryResource;
use App\Http\Resources\Factory\FactoryUserResource;
use App\Http\Resources\Factory\FactoryAddressResource;
use App\Http\Resources\Factory\FactoryFileResource;
use Illuminate\Http\JsonResponse;


class FactoryAuthService
{
    /**
     * Create a new service instance.
     */
    public function __construct(private PasswordResetService $passwordResetService)
    {
    }

    /**
     * Register a new factory account with its admin user.
     *
     * @param array $userData User data
     * @param array $factoryData Factory data
     * @param UploadedFile|null $commercialRecord Commercial record document
     * @return JsonResponse
     */
    public function register(array $userData, array $factoryData, ?UploadedFile $commercialRecord = null): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Check if username already exists
            if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                throw ValidationException::withMessages([
                    'user_name' => [__('messages.username_taken')]
                ]);
            }
            
            // Check if email already exists
            if (FactoryUser::where('email', $userData['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => [__('messages.email_taken')]
                ]);
            }
            
            // Check if phone already exists
            if (FactoryUser::where('phone', $userData['phone'])->exists()) {
                throw ValidationException::withMessages([
                    'phone' => [__('messages.phone_taken')]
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
            $requiredFields = ['first_name', 'last_name', 'phone', 'user_name', 'email', 'password'];
            foreach ($requiredFields as $field) {
                if (!isset($userData[$field])) {
                    throw ValidationException::withMessages([
                        $field => [__("messages.{$field}_required")]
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
            
            return ResponseHelper::success(
                __('messages.factory_registered_success'),
                [
                    'user' => new FactoryUserResource($user),
                    'factory' => new FactoryResource($factory),
                    'token' => $token
                ]
            );
        } catch (ValidationException $e) {
            DB::rollBack();
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Registration error: " . $e->getMessage(), [
                'user_data' => $userData,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.factory_registration_failed'));
        }
    }
    
    /**
     * Login a factory user.
     *
     * @param string $username Username or email
     * @param string $password Password
     * @return JsonResponse
     */
    public function login(string $username, string $password): JsonResponse
    {
        try {
            // Find the user by username or email
            $user = FactoryUser::where('user_name', $username)
                ->orWhere('email', $username)
                ->first();
            
            // Check if user exists
            if (!$user) {
                return ResponseHelper::error(
                    __('messages.invalid_credentials'),
                    null,
                    ['error_type' => 'user_not_found']
                );
            }
            
            // Check if password is correct
            if (!Hash::check($password, $user->password)) {
                return ResponseHelper::error(
                    __('messages.invalid_credentials'),
                    null,
                    ['error_type' => 'invalid_password']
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
            
            // Check if user is blocked
            if ($user->is_blocked === 'true') {
                $blockReason = $user->block_reason ?? __('messages.account_blocked');
                return ResponseHelper::error(
                    $blockReason . ' ' . __('messages.contact_admin'),
                    null,
                    ['error_type' => 'account_blocked']
                );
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
            
            // تسجيل نجاح تسجيل الدخول
            Log::info("User logged in successfully", [
                'user_id' => $user->id,
                'username' => $user->user_name,
                'factory_id' => $factory ? $factory->id : null
            ]);
            
            return ResponseHelper::success(
                __('messages.login_success'),
                [
                    'user' => new FactoryUserResource($user),
                    'factory' => $factory ? new FactoryResource($factory) : null,
                    'addresses' => $addresses ? FactoryAddressResource::collection($addresses) : null,
                    'token' => $token
                ]
            );
        } catch (Exception $e) {
            Log::error("Login error: " . $e->getMessage(), [
                'username' => $username,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.login_failed')
            );
        }
    }
    
    
    /**
     * Logout the current user.
     *
     * @param FactoryUser $user
     * @return JsonResponse
     */
    public function logout(FactoryUser $user): JsonResponse
    {
        try {
            // Revoke all tokens
            $user->tokens()->delete();
            
            Log::info("User logged out successfully", [
                'user_id' => $user->id,
                'username' => $user->user_name
            ]);
            
            return ResponseHelper::success(__('messages.logout_success'));
        } catch (Exception $e) {
            Log::error("Logout error: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.logout_failed'));
        }
    }
    
    /**
     * Upload commercial record document for verification.
     *
     * @param int $userId
     * @param \Illuminate\Http\UploadedFile $file
     * @return JsonResponse
     */
    public function uploadCommercialRecord(int $userId, UploadedFile $file): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // التحقق من وجود المستخدم
            $user = FactoryUser::find($userId);
            if (!$user) {
                DB::rollBack();
                return ResponseHelper::error(
                    __('messages.user_not_found'),
                    null,
                    ['error_type' => 'user_not_found']
                );
            }
            
            // التحقق من صلاحية الملف
            if (!$file->isValid()) {
                DB::rollBack();
                return ResponseHelper::validationError([
                    'commercial_record' => [__('messages.document_invalid')]
                ]);
            }
            
            // التحقق من امتداد الملف
            $extension = strtolower($file->getClientOriginalExtension());
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
            
            if (!in_array($extension, $allowedExtensions)) {
                DB::rollBack();
                return ResponseHelper::validationError([
                    'commercial_record' => [__('messages.document_invalid_type')]
                ]);
            }
            
            // التحقق من نوع MIME
            $mimeType = $file->getMimeType();
            $validMimeTypes = [
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png' => ['image/png'],
                'pdf' => ['application/pdf']
            ];
            
            if (!isset($validMimeTypes[$extension]) || !in_array($mimeType, $validMimeTypes[$extension])) {
                Log::warning("MIME type mismatch during commercial record upload. Extension: {$extension}, MIME: {$mimeType}");
                DB::rollBack();
                return ResponseHelper::validationError([
                    'commercial_record' => [__('messages.document_invalid_content')]
                ]);
            }
            
            // التحقق من محتوى الملف
            if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                $imageInfo = @getimagesize($file->getRealPath());
                if (!$imageInfo) {
                    Log::warning("Invalid image content detected");
                    DB::rollBack();
                    return ResponseHelper::validationError([
                        'commercial_record' => [__('messages.document_invalid_content')]
                    ]);
                }
            } elseif ($extension === 'pdf') {
                $content = file_get_contents($file->getRealPath());
                if (strpos($content, '%PDF-') !== 0) {
                    Log::warning("Invalid PDF header detected");
                    DB::rollBack();
                    return ResponseHelper::validationError([
                        'commercial_record' => [__('messages.document_invalid_content')]
                    ]);
                }
            }
            
            // التحقق من حجم الملف
            $maxSize = 5 * 1024 * 1024; // 5MB
            if ($file->getSize() > $maxSize) {
                DB::rollBack();
                return ResponseHelper::validationError([
                    'commercial_record' => [__('messages.document_size_exceeded')]
                ]);
            }
            
            // التحقق من حد الملفات المرفوعة لكل مستخدم
            $existingRecords = FactoryFile::where('factory_user_id', $userId)
                ->where('file_type', 'commercial_record')
                ->count();
                
            if ($existingRecords >= 3) { // الحد الأقصى 3 سجلات تجارية
                DB::rollBack();
                return ResponseHelper::validationError([
                    'commercial_record' => [__('messages.too_many_commercial_records')]
                ]);
            }
            
            // إنشاء اسم ملف آمن
            $safeFilename = 'commercial_record_' . time() . '_' . Str::random(10) . '.' . $extension;
            
            // تخزين الملف
            $path = 'factory_files/' . $userId . '/commercial_records';
            $fullPath = $file->storeAs($path, $safeFilename, 'public');
            
            if (!$fullPath) {
                DB::rollBack();
                Log::error("Failed to store file for user ID: {$userId}");
                return ResponseHelper::error(
                    __('messages.document_storage_failed'),
                    null,
                    ['error_type' => 'storage_error']
                );
            }
            
            // إنشاء سجل الملف في قاعدة البيانات
            $fileRecord = FactoryFile::create([
                'factory_user_id' => $userId,
                'file_type' => 'commercial_record',
                'file_path' => $fullPath,
                'uploaded_at' => now(),
            ]);
            
            // الحصول على معلومات المصنع
            $factory = $user->factory;
            
            if ($factory) {
                // تفعيل المصنع (ولكن ما زال غير مصدق عليه)
                $factory->active_status = true;
                $factory->save();
                
                // إنشاء طلب تحقق للإدارة
                $this->createVerificationRequest($factory->id);
                
                // تسجيل تفعيل المصنع
                Log::info("Factory activated after commercial record upload. Factory ID: {$factory->id}");
            } else {
                // هذا مستخدم بدون مصنع مرتبط
                Log::warning("Commercial record uploaded for user without associated factory. User ID: {$userId}");
            }
            
            DB::commit();
            
            // تسجيل نجاح الرفع
            Log::info("Commercial record uploaded successfully. User ID: {$userId}, Factory ID: " . ($factory ? $factory->id : 'N/A'));
            
            // إعداد الرد للمستخدم
            return ResponseHelper::success(
                __('messages.commercial_record_uploaded'),
                [
                    'file' => new FactoryFileResource($fileRecord),
                    'file_path' => Storage::url($fullPath), // URL للوصول للملف
                    'factory_status' => [
                        'is_active' => $factory ? $factory->active_status : null,
                        'is_verified' => $user->is_verified,
                        'next_step' => $user->is_verified ? __('messages.factory_verified') : __('messages.wait_for_verification')
                    ]
                ]
            );
        } catch (ValidationException $e) {
            DB::rollBack();
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error uploading commercial record: " . $e->getMessage(), [
                'user_id' => $userId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.commercial_record_upload_failed'),
                null,
                ['error_type' => 'system_error']
            );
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
            
        } catch (Exception $e) {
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
            
            Log::info("Notification sent to admins about verification request for factory ID {$factory->id}");
        } catch (Exception $e) {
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
     * Request password reset for an admin.
     *
     * @param array $credentials
     * @return JsonResponse
     */
    public function forgotPassword(array $credentials): JsonResponse
    {
        try {
            // Validate email exists
            $user = FactoryUser::where('email', $credentials['email'])->first();
                
            if (!$user) {
                return ResponseHelper::validationError([
                    'email' => [__('messages.user_not_found')]
                ]);
            }
            
            // Send password reset link via email
            try {
                $this->passwordResetService->sendResetLink($credentials['email'], 'factory');
                
                // If we get here, it means no exception was thrown, so the email was sent successfully
                Log::info("Password reset link sent successfully to: {$credentials['email']}");
                
                return ResponseHelper::success(
                    __('messages.password_reset_link_sent'),
                    ['email' => $user->email]
                );
            } catch (Exception $e) {
                Log::error("Failed to send password reset email: " . $e->getMessage());
                
                return ResponseHelper::error(
                    __('messages.password_reset_link_failed'),
                    ['email' => $user->email]
                );
            }
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            Log::error("Error in forgotPassword: " . $e->getMessage());
            
            return ResponseHelper::error(__('messages.password_reset_request_failed'));
        }
    }
    
    /**
     * Reset factory user password.
     *
     * @param array $data
     * @return JsonResponse
     */
    public function resetPassword(array $data): JsonResponse
    {
        try {
            // Reset password using the common service
            $result = $this->passwordResetService->resetPassword($data, 'factory');
            
            // Ensure the success status matches the message
            $isSuccessMessage = str_contains($result['message'] ?? '', 'تم إعادة تعيين') || 
                               str_contains($result['message'] ?? '', 'reset successfully');
            
            if ($isSuccessMessage) {
                return ResponseHelper::success($result['message'] ?? __('messages.password_reset_success'));
            } else {
                return ResponseHelper::error($result['message'] ?? __('messages.password_reset_failed'));
            }
        } catch (Exception $e) {
            Log::error("Error in resetPassword: " . $e->getMessage());
            
            return ResponseHelper::error(__('messages.password_reset_failed'));
        }
    }
    
    /**
     * Change user password.
     *
     * @param FactoryUser $user
     * @param array $data
     * @return JsonResponse
     */
    public function changePassword(FactoryUser $user, array $data): JsonResponse
    {
        try {
            // Verify old password
            if (!Hash::check($data['old_password'], $user->password)) {
                return ResponseHelper::validationError([
                    'old_password' => [__('messages.current_password_incorrect')]
                ]);
            }
            
            // Update password
            $user->password = Hash::make($data['new_password']);
            $user->save();
            
            return ResponseHelper::success(__('messages.password_changed'));
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            Log::error("Error changing password: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.password_change_failed'));
        }
    }
    
    /**
     * Update user profile.
     *
     * @param FactoryUser $user
     * @param array $validatedData
     * @return JsonResponse
     */
    public function updateProfile(FactoryUser $user, array $validatedData): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Extract user data
            $userData = array_intersect_key($validatedData, array_flip([
                'first_name', 'last_name', 'phone', 'email', 'lang'
            ]));
            
            // Extract factory data
            $factoryData = null;
            if ($user->is_admin && $user->factory) {
                $factoryData = array_intersect_key($validatedData, array_flip([
                    'factory_name', 'address'
                ]));
            }
            
            // Check phone uniqueness if changed
            if (isset($userData['phone']) && $userData['phone'] !== $user->phone) {
                $existingUser = FactoryUser::where('phone', $userData['phone'])
                    ->where('id', '!=', $user->id)
                    ->first();
                    
                if ($existingUser) {
                    throw ValidationException::withMessages([
                        'phone' => [__('messages.phone_taken')]
                    ]);
                }
            }
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $user->email) {
                $existingUser = FactoryUser::where('email', $userData['email'])
                    ->where('id', '!=', $user->id)
                    ->first();
                    
                if ($existingUser) {
                    throw ValidationException::withMessages([
                        'email' => [__('messages.email_taken')]
                    ]);
                }
            }
            
            // Update user data
            if (!empty($userData)) {
                $user->update($userData);
            }
            
            // Update factory data if applicable
            if (!empty($factoryData) && $user->is_admin && $user->factory) {
                $user->factory->update($factoryData);
            }
            
            DB::commit();
            
            // Refresh the user with factory
            $user = $user->fresh(['factory']);
            
            return ResponseHelper::success(
                __('messages.profile_updated'),
                [
                    'user' => new FactoryUserResource($user),
                    'factory' => $user->factory ? new FactoryResource($user->factory) : null
                ]
            );
        } catch (ValidationException $e) {
            DB::rollBack();
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error updating profile: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.profile_update_failed'));
        }
    }
    
    /**
     * Delete user account.
     *
     * @param FactoryUser $user
     * @return JsonResponse
     */
    public function deleteAccount(FactoryUser $user): JsonResponse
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
                    DB::rollBack();
                    return ResponseHelper::error(__('messages.cannot_delete_with_active_shipments'));
                }
                
                // Delete factory (cascade delete will handle related records)
                $user->factory->delete();
            } else {
                // Just delete the user
                $user->delete();
            }
            
            DB::commit();
            
            return ResponseHelper::success(__('messages.account_deleted'));
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error deleting account: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.account_deletion_failed'));
        }
    }
    
    /**
     * Add a new address for a factory.
     *
     * @param FactoryUser $user
     * @param array $addressData
     * @return JsonResponse
     */
    public function addFactoryAddress(FactoryUser $user, array $addressData): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Check if user has a factory
            if (!$user->factory) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.no_factory_associated'));
            }
            
            $factory = $user->factory;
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
            
            return ResponseHelper::success(
                __('messages.address_added'),
                ['address' => new FactoryAddressResource($address)]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error adding factory address: " . $e->getMessage(), [
                'user_id' => $user->id,
                'factory_id' => $user->factory->id ?? null,
                'address_data' => $addressData,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.address_add_failed'));
        }
    }
    
   /**
     * Update a factory address.
     *
     * @param FactoryUser $user
     * @param int $addressId
     * @param array $addressData
     * @return JsonResponse
     */
    public function updateFactoryAddress(FactoryUser $user, int $addressId, array $addressData): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Check if user has a factory
            if (!$user->factory) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.no_factory_associated'));
            }
            
            $factory = $user->factory;
            
            $address = FactoryAddress::where('id', $addressId)
                ->where('factory_id', $factory->id)
                ->first();
                
            if (!$address) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.address_not_found'));
            }
            
            // Check if this is being set as main address
            if (isset($addressData['is_main']) && $addressData['is_main'] && !$address->is_main) {
                // Set all other addresses as non-main
                FactoryAddress::where('factory_id', $factory->id)
                    ->where('id', '!=', $addressId)
                    ->update(['is_main' => false]);
            }
            
            $address->update($addressData);
            
            DB::commit();
            
            return ResponseHelper::success(
                __('messages.address_updated'),
                ['address' => new FactoryAddressResource($address)]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error updating factory address: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'factory_id' => $user->factory->id ?? null,
                'address_id' => $addressId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.address_update_failed'));
        }
    }
    
    
    /**
     * Delete a factory address.
     *
     * @param FactoryUser $user
     * @param int $addressId
     * @return JsonResponse
     */
    public function deleteFactoryAddress(FactoryUser $user, int $addressId): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Check if user has a factory
            if (!$user->factory) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.no_factory_associated'));
            }
            
            $factory = $user->factory;
            
            $address = FactoryAddress::where('id', $addressId)
                ->where('factory_id', $factory->id)
                ->first();
                
            if (!$address) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.address_not_found'));
            }
            
            // Check if this is the main address
            $wasMain = $address->is_main;
            
            // Delete the address
            $address->delete();
            
            // If deleted address was main and there are other addresses, make the first one main
            $newMainAddress = null;
            if ($wasMain) {
                $newMainAddress = $factory->addresses()->first();
                if ($newMainAddress) {
                    $newMainAddress->is_main = true;
                    $newMainAddress->save();
                }
            }
            
            DB::commit();
            
            return ResponseHelper::success(
                __('messages.address_deleted'),
                ['new_main_address_id' => $wasMain && isset($newMainAddress) ? $newMainAddress->id : null]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error deleting factory address: " . $e->getMessage(), [
                'user_id' => $user->id,
                'factory_id' => $user->factory->id ?? null,
                'address_id' => $addressId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.address_deletion_failed'));
        }
    }
    
/**
 * Get a specific factory address by ID.
 *
 * @param FactoryUser $user
 * @param int $addressId
 * @return JsonResponse
 */
public function getFactoryAddressById(FactoryUser $user, int $addressId): JsonResponse
{
    try {
        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error(
                __('messages.no_factory_associated'),
                null,
                ['error_type' => 'no_factory_associated']
            );
        }
        
        $factory = $user->factory;
        
        // Find the address
        $address = FactoryAddress::where('id', $addressId)
            ->where('factory_id', $factory->id)
            ->with('city')
            ->first();
            
        if (!$address) {
            return ResponseHelper::error(
                __('messages.address_not_found'),
                null,
                ['error_type' => 'address_not_found']
            );
        }
        
        return ResponseHelper::success(
            __('messages.address_fetched_successfully'),
            ['address' => new FactoryAddressResource($address)]
        );
    } catch (Exception $e) {
        Log::error("Error fetching factory address: " . $e->getMessage(), [
            'user_id' => $user->id,
            'factory_id' => $user->factory->id ?? null,
            'address_id' => $addressId,
            'trace' => $e->getTraceAsString()
        ]);
        
        return ResponseHelper::error(
            __('messages.address_fetch_failed'),
            null,
            ['error_type' => 'address_fetch_failed']
        );
    }
}

/**
 * Get all addresses for the authenticated user's factory.
 *
 * @param FactoryUser $user
 * @return JsonResponse
 */
public function getAuthFactoryAddresses(FactoryUser $user): JsonResponse
{
    try {
        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error(
                __('messages.no_factory_associated'),
                null,
                ['error_type' => 'no_factory_associated']
            );
        }
        
        $factory = $user->factory;
        
        // Get all addresses for the factory with city relationship
        $addresses = FactoryAddress::where('factory_id', $factory->id)
            ->with('city')
            ->get();
            
        // Find the main address
        $mainAddress = $addresses->where('is_main', true)->first();
        
        return ResponseHelper::success(
            __('messages.factory_addresses_fetched'),
            [
                'addresses' => FactoryAddressResource::collection($addresses),
                'main_address' => $mainAddress ? new FactoryAddressResource($mainAddress) : null,
                'count' => $addresses->count()
            ]
        );
    } catch (Exception $e) {
        Log::error("Error fetching factory addresses: " . $e->getMessage(), [
            'user_id' => $user->id,
            'factory_id' => $user->factory->id ?? null,
            'trace' => $e->getTraceAsString()
        ]);
        
        return ResponseHelper::error(
            __('messages.factory_addresses_fetch_failed'),
            null,
            ['error_type' => 'factory_addresses_fetch_failed']
        );
    }
}

    /**
     * Register a new employee for a factory.
     *
     * @param FactoryUser $admin Admin user creating the employee
     * @param EmployeeRequest $request The validated request
     * @return JsonResponse
     */
    public function registerEmployee(FactoryUser $admin, EmployeeRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.no_permission_create_employees'));
            }
            
            // Check if factory is active
            if (!$admin->factory->active_status) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.factory_not_active'));
            }
            
            // Check if factory is verified
            if (!$admin->is_verified) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.factory_not_verified'));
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
            
            return ResponseHelper::success(
                __('messages.employee_created'),
                ['user' => new FactoryUserResource($employee)]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error registering employee: " . $e->getMessage(), [
                'admin_id' => $admin->id,
                'factory_id' => $admin->factory->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.employee_creation_failed'));
        }
    }
    
    /**
     * Delete an employee account.
     *
     * @param FactoryUser $admin Admin user deleting the employee
     * @param int $employeeId Employee ID to delete
     * @return JsonResponse
     */
    public function deleteEmployee(FactoryUser $admin, int $employeeId): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.no_permission_delete_employees'));
            }
            
            // Find employee
            $employee = FactoryUser::where('id', $employeeId)
                ->where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->first();
                
            if (!$employee) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.employee_not_found'));
            }
                
            // Delete employee
            $employee->delete();
            
            DB::commit();
            
            return ResponseHelper::success(__('messages.employee_deleted'));
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error deleting employee: " . $e->getMessage(), [
                'admin_id' => $admin->id,
                'factory_id' => $admin->factory->id ?? null,
                'employee_id' => $employeeId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.employee_deletion_failed'));
        }
    }

    /**
     * Get employee list for a factory.
     *
     * @param FactoryUser $admin Admin user
     * @return JsonResponse
     */
    public function getEmployees(FactoryUser $admin): JsonResponse
    {
        try {
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                return ResponseHelper::error(__('messages.no_permission_view_employees'));
            }
            
            $employees = FactoryUser::where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->get();
                
            return ResponseHelper::success(
                __('messages.employees_fetched'), 
                ['employees' => FactoryUserResource::collection($employees)]
            );
        } catch (Exception $e) {
            Log::error("Error fetching employees: " . $e->getMessage(), [
                'admin_id' => $admin->id,
                'factory_id' => $admin->factory->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.employees_fetch_failed'));
        }
    }

    /**
     * Update employee account (Admin only).
     *
     * @param FactoryUser $admin Admin user updating the employee
     * @param int $employeeId Employee ID to update
     * @param array $userData New user data
     * @return JsonResponse
     */
    public function updateEmployee(FactoryUser $admin, int $employeeId, array $userData): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.no_permission_update_employee'));
            }
            
            // Find employee
            $employee = FactoryUser::where('id', $employeeId)
                ->where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->first();
                
            if (!$employee) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.employee_not_found'));
            }
                
            // Check username uniqueness if changed
            if (isset($userData['user_name']) && $userData['user_name'] !== $employee->user_name) {
                if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                    throw ValidationException::withMessages([
                        'user_name' => [__('messages.username_taken')]
                    ]);
                }
            }
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $employee->email) {
                if (FactoryUser::where('email', $userData['email'])->exists()) {
                    throw ValidationException::withMessages([
                        'email' => [__('messages.email_taken')]
                    ]);
                }
            }
            
            // Check phone uniqueness if changed
            if (isset($userData['phone']) && $userData['phone'] !== $employee->phone) {
                if (FactoryUser::where('phone', $userData['phone'])->exists()) {
                    throw ValidationException::withMessages([
                        'phone' => [__('messages.phone_taken')]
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
            
            return ResponseHelper::success(
                __('messages.employee_updated'),
                ['user' => new FactoryUserResource($employee)]
            );
        } catch (ValidationException $e) {
            DB::rollBack();
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error updating employee: " . $e->getMessage(), [
                'admin_id' => $admin->id,
                'factory_id' => $admin->factory->id ?? null,
                'employee_id' => $employeeId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.employee_update_failed'));
        }
    }

    /**
     * Set employee active status (Admin only).
     *
     * @param FactoryUser $admin Admin user
     * @param int $employeeId Employee ID
     * @param bool $active Active status
     * @return JsonResponse
     */
    public function setEmployeeActiveStatus(FactoryUser $admin, int $employeeId, bool $active): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.no_permission_change_employee_status'));
            }
            
            // Find employee
            $employee = FactoryUser::where('id', $employeeId)
                ->where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->first();
                
            if (!$employee) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.employee_not_found'));
            }
                
            // Update status
            $employee->is_active = $active;
            $employee->save();
            
            // If deactivating, revoke tokens
            if (!$active) {
                $employee->tokens()->delete();
            }
            
            DB::commit();
            
            return ResponseHelper::success(
                $active ? __('messages.employee_activated') : __('messages.employee_deactivated'),
                ['user' => new FactoryUserResource($employee)]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error setting employee active status: " . $e->getMessage(), [
                'admin_id' => $admin->id,
                'factory_id' => $admin->factory->id ?? null,
                'employee_id' => $employeeId,
                'active' => $active,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.employee_status_update_failed'));
        }
    }

    /**
     * Get factory verification status.
     *
     * @param FactoryUser $user Factory user
     * @return JsonResponse
     */
    public function getVerificationStatus(FactoryUser $user): JsonResponse
    {
        try {
            // Check if user has factory
            if (!$user->factory) {
                return ResponseHelper::error(__('messages.no_factory_associated'));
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
                $verificationMessage = __('messages.factory_and_account_verified');
            } elseif ($commercialRecords->isEmpty()) {
                $verificationMessage = __('messages.upload_commercial_record_required');
            } else {
                $verificationMessage = __('messages.commercial_record_under_review');
            }
            
            return ResponseHelper::success(
                __('messages.verification_status'),
                [
                    'is_activated' => $isActivated,
                    'is_verified' => $isVerified,
                    'has_commercial_records' => !$commercialRecords->isEmpty(),
                    'commercial_records' => FactoryFileResource::collection($commercialRecords),
                    'verification_message' => $verificationMessage,
                ]
            );
        } catch (Exception $e) {
            Log::error("Error fetching verification status: " . $e->getMessage(), [
                'user_id' => $user->id,
                'factory_id' => $user->factory->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.verification_status_fetch_failed'));
        }
    }

    /**
     * Get factory profile with all related data.
     *
     * @param FactoryUser $user Factory user
     * @return JsonResponse
     */
    public function getFactoryProfile(FactoryUser $user): JsonResponse
    {
        try {
            // Check if user has factory
            if (!$user->factory) {
                return ResponseHelper::error(__('messages.no_factory_associated'));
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
            $verificationStatus = $this->getVerificationStatusData($user);
            
            return ResponseHelper::success(__('messages.profile_fetched'), [
                'user' => new FactoryUserResource($user),
                'factory' => new FactoryResource($factory),
                'addresses' => FactoryAddressResource::collection($factory->addresses),
                'main_address' => $factory->addresses->where('is_main', true)->first() ? 
                    new FactoryAddressResource($factory->addresses->where('is_main', true)->first()) : 
                    null,
                'commercial_records' => FactoryFileResource::collection($commercialRecords),
                'employees' => !empty($employees) ? 
                    FactoryUserResource::collection($employees) : 
                    null,
                'verification_status' => $verificationStatus
            ]);
        } catch (Exception $e) {
            Log::error("Error fetching factory profile: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.profile_fetch_failed'));
        }
    }
    
    /**
     * Get verification status data without JsonResponse wrapping.
     *
     * @param FactoryUser $user
     * @return array
     */
    private function getVerificationStatusData(FactoryUser $user): array
    {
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
            $verificationMessage = __('messages.factory_and_account_verified');
        } elseif ($commercialRecords->isEmpty()) {
            $verificationMessage = __('messages.upload_commercial_record_required');
        } else {
            $verificationMessage = __('messages.commercial_record_under_review');
        }
        
        return [
            'is_activated' => $isActivated,
            'is_verified' => $isVerified,
            'has_commercial_records' => !$commercialRecords->isEmpty(),
            'verification_message' => $verificationMessage,
        ];
    }

    /**
     * Verify factory with uploaded commercial records.
     * Admin dashboard use only.
     *
     * @param int $factoryId Factory ID to verify
     * @param bool $approved Approval status
     * @param string|null $notes Rejection notes if not approved
     * @return JsonResponse
     */
    public function verifyFactory(int $factoryId, bool $approved, ?string $notes = null): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Find factory
            $factory = Factory::find($factoryId);
            
            if (!$factory) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.factory_not_found'));
            }
            
            // Find admin user
            $admin = $factory->user;
            
            if (!$admin) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.factory_admin_not_found'));
            }
            
            if ($approved) {
                // Mark admin as verified
                $admin->is_verified = true;
                $admin->save();
                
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
            
            return ResponseHelper::success(
                $approved ? __('messages.factory_verified') : __('messages.factory_verification_rejected'),
                [
                    'factory' => new FactoryResource($factory),
                    'admin' => new FactoryUserResource($admin)
                ]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error verifying factory: " . $e->getMessage(), [
                'factory_id' => $factoryId,
                'approved' => $approved,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.verification_process_failed'));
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
            
            // Create in-app notification
            DB::table('notifications')->insert([
                'user_id' => $admin->id,
                'type' => 'factory_verified',
                'title' => __('messages.factory_verified_title'),
                'body' => __('messages.factory_verified_body'),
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
                'title' => __('messages.factory_rejected_title'),
                'body' => $notes ?? __('messages.factory_rejected_body'),
                'data' => json_encode([
                    'factory_id' => $admin->factory->id,
                    'factory_name' => $admin->factory->factory_name,
                    'rejected_at' => now()->toDateTimeString(),
                    'notes' => $notes,
                ]),
                'read' => false,
                'created_at' => now(),
            ]);
            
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
     * @return JsonResponse
     */
    public function blockFactoryUser(int $userId, ?string $reason = null): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Find user
            $user = FactoryUser::find($userId);
            
            if (!$user) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.user_not_found'));
            }
            
            // Block user
            $user->is_blocked = 'true';
            $user->block_reason = $reason;
            $user->save();
            
            // Revoke all tokens
            $user->tokens()->delete();
            
            // Log action
            Log::info("User ID {$userId} blocked by admin. Reason: " . ($reason ?? 'Not provided'));
            
            DB::commit();
            
            return ResponseHelper::success(
                __('messages.user_blocked_success'),
                ['user' => new FactoryUserResource($user)]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error blocking factory user: " . $e->getMessage(), [
                'user_id' => $userId,
                'reason' => $reason,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.user_block_failed'));
        }
    }

    /**
     * Unblock a factory user.
     * Admin dashboard use only.
     *
     * @param int $userId User ID to unblock
     * @return JsonResponse
     */
    public function unblockFactoryUser(int $userId): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Find user
            $user = FactoryUser::find($userId);
            
            if (!$user) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.user_not_found'));
            }
            
            // Unblock user
            $user->is_blocked = null;
            $user->block_reason = null;
            $user->save();
            
            // Log action
            Log::info("User ID {$userId} unblocked by admin");
            
            DB::commit();
            
            return ResponseHelper::success(
                __('messages.user_unblocked_success'),
                ['user' => new FactoryUserResource($user)]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error unblocking factory user: " . $e->getMessage(), [
                'user_id' => $userId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.user_unblock_failed'));
        }
    }

    /**
     * Get factory statistics.
     *
     * @param FactoryUser $user
     * @return JsonResponse
     */
    public function getFactoryStatistics(FactoryUser $user): JsonResponse
    {
        try {
            if (!$user->is_admin || !$user->factory) {
                return ResponseHelper::error(__('messages.no_permission_view_factory_statistics'));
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
            
            return ResponseHelper::success(
                __('messages.factory_statistics_fetched'),
                [
                    'factory' => new FactoryResource($factory),
                    'stats' => [
                        'total_employees' => $totalEmployees,
                        'total_addresses' => $totalAddresses,
                    ],
                    'recent_activities' => $recentActivities,
                ]
            );
        } catch (Exception $e) {
            Log::error("Error fetching factory statistics: " . $e->getMessage(), [
                'user_id' => $user->id,
                'factory_id' => $user->factory->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.factory_statistics_fetch_failed'));
        }
    }
}