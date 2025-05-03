<?php

namespace App\Services\Factory;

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
     * @return array
     */
    public function register(array $userData, array $factoryData, ?UploadedFile $commercialRecord = null): array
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
            
            return [
                'success' => true,
                'user' => $user,
                'factory' => $factory,
                'token' => $token,
            ];
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.factory_registration_failed'),
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Login a factory user.
     *
     * @param string $username Username or email
     * @param string $password Password
     * @return array
     */
    public function login(string $username, string $password): array
    {
        try {
            // Find the user by username or email
            $user = FactoryUser::where('user_name', $username)
                ->orWhere('email', $username)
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
            
            // Check if user is blocked
            if ($user->is_blocked === 'true') {
                $blockReason = $user->block_reason ?? __('messages.account_blocked');
                return [
                    'success' => false,
                    'message' => $blockReason . ' ' . __('messages.contact_admin')
                ];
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
                'success' => true,
                'user' => $user,
                'factory' => $factory,
                'addresses' => $addresses,
                'token' => $token,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('messages.login_failed'),
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Logout the current user.
     *
     * @param FactoryUser $user
     * @return array
     */
    public function logout(FactoryUser $user): array
    {
        try {
            // Revoke all tokens
            $user->tokens()->delete();
            
            return [
                'success' => true,
                'message' => __('messages.logout_success')
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('messages.logout_failed'),
                'error' => $e->getMessage()
            ];
        }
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
                return [
                    'success' => false,
                    'message' => __('messages.document_storage_failed')
                ];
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
            
            return [
                'success' => false,
                'message' => __('messages.commercial_record_upload_failed'),
                'error' => $e->getMessage()
            ];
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
     * @return array
     */
    public function forgotPassword(array $credentials): array
    {
        try {
            // Validate email exists
            $user = FactoryUser::where('email', $credentials['email'])->first();
                
            if (!$user) {
                throw ValidationException::withMessages([
                    'email' => [__('messages.user_not_found')]
                ]);
            }
            
            // Send password reset link via email
            try {
                $this->passwordResetService->sendResetLink($credentials['email'], 'factory');
                
                // If we get here, it means no exception was thrown, so the email was sent successfully
                Log::info("Password reset link sent successfully to: {$credentials['email']}");
                
                return [
                    'success' => true, // Force success to true
                    'message' => __('messages.password_reset_link_sent'),
                    'email' => $user->email
                ];
            } catch (Exception $e) {
                Log::error("Failed to send password reset email: " . $e->getMessage());
                
                return [
                    'success' => false,
                    'message' => __('messages.password_reset_link_failed'),
                    'email' => $user->email,
                    'error' => $e->getMessage()
                ];
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            Log::error("Error in forgotPassword: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.password_reset_request_failed'),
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
                'success' => $isSuccessMessage, 
                'message' => $result['message']
            ];
        } catch (Exception $e) {
            Log::error("Error in resetPassword: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.password_reset_failed'),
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
        try {
            // Verify old password
            if (!Hash::check($data['old_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'old_password' => [__('messages.current_password_incorrect')]
                ]);
            }
            
            // Update password
            $user->password = Hash::make($data['new_password']);
            $user->save();
            
            return [
                'success' => true,
                'message' => __('messages.password_changed'),
            ];
        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('messages.password_change_failed'),
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update user profile.
     *
     * @param FactoryUser $user
     * @param array $userData
     * @param array|null $factoryData
     * @return array
     */
    public function updateProfile(FactoryUser $user, array $validatedData): array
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
            
            return [
                'success' => true,
                'user' => $user,
                'factory' => $user->factory,
                'message' => __('messages.profile_updated'),
            ];
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error updating profile: ' . $e->getMessage(), [
                'user_id' => $user->id
            ]);
            
            return [
                'success' => false,
                'message' => __('messages.profile_update_failed'),
                'error' => $e->getMessage()
            ];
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
                    DB::rollBack();
                    return [
                        'success' => false,
                        'message' => __('messages.cannot_delete_with_active_shipments')
                    ];
                }
                
                // Delete factory (cascade delete will handle related records)
                $user->factory->delete();
            } else {
                // Just delete the user
                $user->delete();
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => __('messages.account_deleted'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.account_deletion_failed'),
                'error' => $e->getMessage()
            ];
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
                'success' => true,
                'address' => $address,
                'message' => __('messages.address_added'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.address_add_failed'),
                'error' => $e->getMessage()
            ];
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
    public function updateFactoryAddress(FactoryUser $user, int $addressId, array $addressData): array
    {
        try {
            DB::beginTransaction();
            
            // Check if user has a factory
            if (!$user->factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.no_factory_associated')
                ];
            }
            
            $factory = $user->factory;
            
            $address = FactoryAddress::where('id', $addressId)
                ->where('factory_id', $factory->id)
                ->first();
                
            if (!$address) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.address_not_found')
                ];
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
            
            return [
                'success' => true,
                'address' => $address,
                'message' => __('messages.address_updated'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error updating factory address: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'factory_id' => $user->factory->id ?? null,
                'address_id' => $addressId
            ]);
            
            return [
                'success' => false,
                'message' => __('messages.address_update_failed'),
                'error' => $e->getMessage()
            ];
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
                ->first();
                
            if (!$address) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.address_not_found')
                ];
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
            
            return [
                'success' => true,
                'message' => __('messages.address_deleted'),
                'new_main_address_id' => $wasMain && isset($newMainAddress) ? $newMainAddress->id : null,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.address_deletion_failed'),
                'error' => $e->getMessage()
            ];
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
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.no_permission_create_employees')
                ];
            }
            
            // Check if factory is active
            if (!$admin->factory->active_status) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.factory_not_active')
                ];
            }
            if (!$admin->is_verified) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.factory_not_verified')
                ];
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
                'success' => true,
                'user' => $employee,
                'message' => __('messages.employee_created'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.employee_creation_failed'),
                'error' => $e->getMessage()
            ];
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
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.no_permission_delete_employees')
                ];
            }
            
            // Find employee
            $employee = FactoryUser::where('id', $employeeId)
                ->where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->first();
                
            if (!$employee) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.employee_not_found')
                ];
            }
                
            // Delete employee
            $employee->delete();
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => __('messages.employee_deleted'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.employee_deletion_failed'),
                'error' => $e->getMessage()
            ];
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
        try {
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                return [
                    'success' => false,
                    'message' => __('messages.no_permission_view_employees')
                ];
            }
            
            $employees = FactoryUser::where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->get();
                
            return [
                'success' => true,
                'employees' => $employees,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('messages.employees_fetch_failed'),
                'error' => $e->getMessage()
            ];
        }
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
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.no_permission_update_employee')
                ];
            }
            
            // Find employee
            $employee = FactoryUser::where('id', $employeeId)
                ->where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->first();
                
            if (!$employee) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.employee_not_found')
                ];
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
            
            return [
                'success' => true,
                'user' => $employee,
                'message' => __('messages.employee_updated'),
            ];
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.employee_update_failed'),
                'error' => $e->getMessage()
            ];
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
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.no_permission_change_employee_status')
                ];
            }
            
            // Find employee
            $employee = FactoryUser::where('id', $employeeId)
                ->where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->first();
                
            if (!$employee) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.employee_not_found')
                ];
            }
                
            // Update status
            $employee->is_active = $active;
            $employee->save();
            
            // If deactivating, revoke tokens
            if (!$active) {
                $employee->tokens()->delete();
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'user' => $employee,
                'message' => $active ? __('messages.employee_activated') : __('messages.employee_deactivated'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.employee_status_update_failed'),
                'error' => $e->getMessage()
            ];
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
        try {
            // Check if user has factory
            if (!$user->factory) {
                return [
                    'success' => false,
                    'message' => __('messages.no_factory_associated')
                ];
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
            
            return [
                'success' => true,
                'is_activated' => $isActivated,
                'is_verified' => $isVerified,
                'has_commercial_records' => !$commercialRecords->isEmpty(),
                'commercial_records' => $commercialRecords,
                'verification_message' => $verificationMessage,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('messages.verification_status_fetch_failed'),
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get factory profile with all related data.
     *
     * @param FactoryUser $user Factory user
     * @return array
     */
    public function getFactoryProfile(FactoryUser $user): array
    {
        try {
            // Check if user has factory
            if (!$user->factory) {
                return [
                    'success' => false,
                    'message' => __('messages.no_factory_associated')
                ];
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
                'success' => true,
                'user' => $user,
                'factory' => $factory,
                'addresses' => $factory->addresses,
                'main_address' => $factory->addresses->where('is_main', true)->first(),
                'commercial_records' => $commercialRecords,
                'employees' => $employees,
                'verification_status' => $verificationStatus,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('messages.profile_fetch_failed'),
                'error' => $e->getMessage()
            ];
        }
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
            $factory = Factory::find($factoryId);
            
            if (!$factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.factory_not_found')
                ];
            }
            
            // Find admin user
            $admin = $factory->user;
            
            if (!$admin) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.factory_admin_not_found')
                ];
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
            
            return [
                'success' => true,
                'factory' => $factory,
                'admin' => $admin,
                'message' => $approved ? __('messages.factory_verified') : __('messages.factory_verification_rejected'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.verification_process_failed'),
                'error' => $e->getMessage()
            ];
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
     * @return array
     */
    public function blockFactoryUser(int $userId, ?string $reason = null): array
    {
        try {
            DB::beginTransaction();
            
            // Find user
            $user = FactoryUser::find($userId);
            
            if (!$user) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.user_not_found')
                ];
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
            
            return [
                'success' => true,
                'user' => $user,
                'message' => __('messages.user_blocked_success'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.user_block_failed'),
                'error' => $e->getMessage()
            ];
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
            $user = FactoryUser::find($userId);
            
            if (!$user) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => __('messages.user_not_found')
                ];
            }
            
            // Unblock user
            $user->is_blocked = null;
            $user->block_reason = null;
            $user->save();
            
            // Log action
            Log::info("User ID {$userId} unblocked by admin");
            
            DB::commit();
            
            return [
                'success' => true,
                'user' => $user,
                'message' => __('messages.user_unblocked_success'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => __('messages.user_unblock_failed'),
                'error' => $e->getMessage()
            ];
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
        try {
            if (!$user->is_admin || !$user->factory) {
                return [
                    'success' => false,
                    'message' => __('messages.no_permission_view_factory_statistics')
                ];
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
                'success' => true,
                'factory' => $factory,
                'stats' => [
                    'total_employees' => $totalEmployees,
                    'total_addresses' => $totalAddresses,
                ],
                'recent_activities' => $recentActivities,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('messages.factory_statistics_fetch_failed'),
                'error' => $e->getMessage()
            ];
        }
    }
}