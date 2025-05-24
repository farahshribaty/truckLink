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
use App\Models\VerificationRequest;
use App\Http\Requests\Authentication\Factory\EmployeeRequest;
use App\Http\Resources\Admin\FactoryResource;
use App\Http\Resources\Factory\FactoryUserResource;
use App\Http\Resources\Factory\FactoryAddressResource;
use App\Http\Resources\Factory\FactoryFileResource;
use Illuminate\Http\JsonResponse;
use App\Enums\FileType;
use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use Illuminate\Support\Facades\Auth;
use App\Filters\VerificationRequestFilter;
use App\Filters\EmployeeFilter;
use App\Filters\FactoryAddressFilter;
use App\Filters\FactoryFileFilter;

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
            $userData['is_factory'] = true;
            $userData['account_status'] = AccountStatus::PENDING->value;
            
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
                    'accessToken' => $token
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
            
            // Only check if the user is blocked
            if ($user->account_status === AccountStatus::BLOCKED->value) {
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
            
            // Add account status information
            $accountStatusInfo = [
                'status' => $user->account_status,
                'status_label' => AccountStatus::tryFrom($user->account_status)?->label() ?? 'Unknown',
                'is_verified' => $user->account_status === AccountStatus::VERIFIED->value,
                'is_pending' => $user->account_status === AccountStatus::PENDING->value,
                'is_active' => in_array($user->account_status, [
                    AccountStatus::ACTIVE->value,
                    AccountStatus::VERIFIED->value
                ])
            ];
            
            // Log successful login
            Log::info("User logged in successfully", [
                'user_id' => $user->id,
                'username' => $user->user_name,
                'factory_id' => $factory ? $factory->id : null,
                'account_status' => $accountStatusInfo['status_label']
            ]);
            
            return ResponseHelper::success(
                __('messages.login_success'),
                [
                    'user' => new FactoryUserResource($user),
                    'factory' => $factory ? new FactoryResource($factory) : null,
                    'addresses' => $addresses ? FactoryAddressResource::collection($addresses) : null,
                    'accessToken' => $token,
                    'account_status' => $accountStatusInfo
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
    
    public function getVerificationStatus(FactoryUser $user): JsonResponse
    {
        try {
            // Check if user has factory
            if (!$user->factory) {
                return ResponseHelper::error(
                    'messages.no_factory_associated',
                    null,
                    ['error_type' => 'no_factory_associated']
                );
            }
            
            // Get commercial records
            $commercialRecords = FactoryFile::where('factory_user_id', $user->id)
                ->where('file_type', FileType::Commercial_Register->value)
                ->orderBy('created_at', 'desc')
                ->get();
            
            // Get latest verification request
            $latestRequest = VerificationRequest::where('factory_id', $user->factory->id)
                ->orderBy('created_at', 'desc')
                ->first();
                
            // Get pending verification request
            $pendingRequest = VerificationRequest::where('factory_id', $user->factory->id)
                ->where('status', RequestStatus::Pending->value)
                ->first();
            
            // Get account status information
            $accountStatus = AccountStatus::tryFrom($user->account_status);
            $isVerified = $user->account_status === AccountStatus::VERIFIED->value;
            $isPending = $user->account_status === AccountStatus::PENDING->value;
            
            // Determine verification message
            $verificationMessage = '';
            if ($isVerified) {
                $verificationMessage = 'messages.factory_verified';
            } elseif ($isPending && $commercialRecords->isNotEmpty()) {
                $verificationMessage = 'messages.commercial_record_under_review';
            } elseif ($commercialRecords->isEmpty()) {
                $verificationMessage = 'messages.upload_commercial_record_required';
            } else {
                $verificationMessage = 'messages.account_status_' . strtolower($accountStatus ? $accountStatus->name : 'unknown');
            }
            
            // Format latest request data if available
            $latestRequestData = null;
            if ($latestRequest) {
                // Check if status is already an enum instance
                if ($latestRequest->status instanceof RequestStatus) {
                    $requestStatus = $latestRequest->status;
                    $statusValue = $requestStatus->value;
                    $statusLabel = $requestStatus->label();
                } else {
                    $requestStatus = RequestStatus::tryFrom($latestRequest->status);
                    $statusValue = $latestRequest->status;
                    $statusLabel = $requestStatus ? $requestStatus->label() : 'Unknown';
                }
                
                $latestRequestData = [
                    'id' => $latestRequest->id,
                    'status' => $statusValue,
                    'status_label' => $statusLabel,
                    'submitted_at' => $latestRequest->submitted_at,
                    'processed_at' => $latestRequest->processed_at,
                    'admin_notes' => $latestRequest->admin_notes,
                    'is_update' => $latestRequest->is_update,
                ];
            }
            
            return ResponseHelper::success(
                'messages.verification_status_fetched',
                [
                    'account_status' => [
                        'code' => $user->account_status,
                        'label' => $accountStatus ? $accountStatus->label() : 'Unknown'
                    ],
                    'factory_status' => [
                        'is_active' => $user->factory->active_status ?? false
                    ],
                    'has_commercial_records' => $commercialRecords->isNotEmpty(),
                    'commercial_records_count' => $commercialRecords->count(),
                    'latest_commercial_record' => $commercialRecords->first(),
                    'latest_verification_request' => $latestRequestData,
                    'has_pending_request' => $pendingRequest !== null,
                    'verification_message' => $verificationMessage,
                ]
            );
        } catch (Exception $e) {
            Log::error("Error getting verification status: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.verification_status_fetch_failed',
                null,
                ['error_type' => 'verification_status_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Upload commercial record document for verification.
     *
     * @param int $userId
     * @param UploadedFile $file
     * @return JsonResponse
     */
    public function uploadCommercialRecord(int $userId, UploadedFile $file): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Get the document service
            $documentService = app(FactoryDocumentService::class);
            
            // Validate file type
            if (!$documentService->isAllowedFileType($file)) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.document_invalid_type',
                    null,
                    ['error_type' => 'document_invalid_type']
                );
            }
            
            // Find the user
            $user = FactoryUser::find($userId);
            if (!$user) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.user_not_found',
                    null,
                    ['error_type' => 'user_not_found']
                );
            }
            
            // Check if this is a new upload or an update
            $isUpdate = false;
            $oldCommercialRecord = FactoryFile::where('factory_user_id', $userId)
                ->where('file_type', FileType::Commercial_Register->value)
                ->orderBy('created_at', 'desc')
                ->first();
                
            if ($oldCommercialRecord) {
                $isUpdate = true;
            }
            
            // Use proper FileType enum value for Commercial Register
            $uploadResult = $documentService->uploadDocument(
                $userId,
                FileType::Commercial_Register->value,
                $file
            );
            
            // If upload failed, return the error response
            $resultData = json_decode($uploadResult->getContent(), true);
            if (!($resultData['success'] ?? false)) {
                DB::rollBack();
                return $uploadResult;
            }
            
            // Get uploaded file record
            $uploadedDocument = $resultData['data']['document'] ?? null;
            
            // Continue only if the user has a factory
            if ($user && $user->factory) {
                $factory = $user->factory;
                
                // Set account status
                // For new uploads, set to PENDING
                // For updates, if already VERIFIED, don't change status
                if (!$isUpdate) {
                    // First time upload
                    $user->account_status = AccountStatus::PENDING->value;
                    $factory->active_status = true; // Activate factory but pending verification
                } else if ($user->account_status !== AccountStatus::VERIFIED->value) {
                    // For updates when not verified, set to PENDING
                    $user->account_status = AccountStatus::PENDING->value;
                }
                
                $user->save();
                $factory->save();
                
                // Create verification request for admin
                $verificationRequest = $this->createVerificationRequest($factory->id, $isUpdate);
                
                // Log the activity
                $actionType = $isUpdate ? 'updated' : 'uploaded';
                Log::info("Commercial record {$actionType} for factory ID: {$factory->id}. User ID: {$userId}");
            }
            
            DB::commit();
            
            // Return success response with additional information
            return ResponseHelper::success(
                $isUpdate ? 'messages.commercial_record_updated' : 'messages.commercial_record_uploaded',
                [
                    'document' => $uploadedDocument,
                    'account_status' => [
                        'code' => $user->account_status,
                        'label' => AccountStatus::tryFrom($user->account_status)?->label() ?? 'Unknown'
                    ],
                    'factory_status' => [
                        'is_active' => $user && $user->factory ? $user->factory->active_status : null,
                        'next_step' => $user->account_status == AccountStatus::VERIFIED->value ? 
                            'messages.factory_verified' : 
                            'messages.wait_for_verification'
                    ],
                    'verification_request' => $verificationRequest ?? null,
                    'is_update' => $isUpdate
                ]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error uploading commercial record: " . $e->getMessage(), [
                'user_id' => $userId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.commercial_record_upload_failed',
                null,
                ['error_type' => 'system_error', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Create verification request for admin
     *
     * @param int $factoryId Factory ID to be verified
     * @param bool $isUpdate Whether this is an update of an existing record
     * @return VerificationRequest
     */
    private function createVerificationRequest(int $factoryId, bool $isUpdate = false): VerificationRequest
    {
        try {
            // Check for existing pending request
            $existingRequest = VerificationRequest::where('factory_id', $factoryId)
                ->where('status', RequestStatus::Pending->value)
                ->first();
                
            if ($existingRequest) {
                // Update existing request
                $existingRequest->is_update = $isUpdate;
                $existingRequest->submitted_at = now();
                $existingRequest->save();
                
                Log::info("Updated existing verification request: {$existingRequest->id} for factory: {$factoryId}");
                return $existingRequest;
            }
            
            // Create new request
            $verificationRequest = new VerificationRequest();
            $verificationRequest->factory_id = $factoryId;
            $verificationRequest->status = RequestStatus::Pending->value;
            $verificationRequest->submitted_at = now();
            $verificationRequest->is_update = $isUpdate;
            $verificationRequest->save();
            
            Log::info("Created new verification request: {$verificationRequest->id} for factory: {$factoryId}");
            
            // Notify admin about new verification request
            $this->notifyAdminAboutVerificationRequest($factoryId, $isUpdate);
            
            return $verificationRequest;
        } catch (Exception $e) {
            // Log the error but don't throw it to avoid disrupting the main process
            Log::error("Failed to create verification request for factory ID {$factoryId}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Notify admin about new factory verification request
     *
     * @param int $factoryId Factory ID requesting verification
     * @param bool $isUpdate Whether this is an update of an existing record
     * @return void
     */
    private function notifyAdminAboutVerificationRequest(int $factoryId, bool $isUpdate = false): void
    {
        try {
            // Get factory information
            $factory = Factory::with('user')->find($factoryId);
            
            if (!$factory || !$factory->user) {
                Log::warning("Cannot notify admins - factory or factory user not found: {$factoryId}");
                return;
            }
            
            // Get admin users 
            $adminEmails = DB::table('admins')
                ->where('role', 'super-admin')
                ->orWhere('permissions', 'like', '%factory_verification%')
                ->pluck('email')
                ->toArray();
                
            if (empty($adminEmails)) {
                Log::warning("No admin users found to notify about factory verification request");
                return;
            }
            
            // Create notification data
            $notificationType = $isUpdate ? 'factory_commercial_record_update' : 'factory_verification_request';
            $notificationData = [
                'type' => $notificationType,
                'factory_id' => $factory->id,
                'factory_name' => $factory->factory_name,
                'factory_admin' => $factory->user->first_name . ' ' . $factory->user->last_name,
                'factory_contact' => $factory->user->phone,
                'submitted_at' => now()->toDateTimeString(),
                'status' => RequestStatus::Pending->value,
                'status_label' => RequestStatus::Pending->label(),
                'is_update' => $isUpdate,
                'account_status' => $factory->user->account_status,
                'account_status_label' => AccountStatus::tryFrom($factory->user->account_status)?->label() ?? 'Unknown'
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
            
            $actionType = $isUpdate ? 'update' : 'verification request';
            Log::info("Notification sent to admins about commercial record {$actionType} for factory ID {$factory->id}");
        } catch (Exception $e) {
            Log::error("Failed to notify admin about verification request: " . $e->getMessage());
        }
    }
    
    /**
     * Submit a verification request (after rejection).
     *
     * @param FactoryUser $user
     * @return JsonResponse
     */
    public function submitVerificationRequest(FactoryUser $user): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Check if user has factory
            if (!$user->factory) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.no_factory_associated',
                    null,
                    ['error_type' => 'no_factory_associated']
                );
            }
            
            // Check if already verified
            if ($user->account_status === AccountStatus::VERIFIED->value) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.factory_already_verified',
                    null,
                    ['error_type' => 'factory_already_verified']
                );
            }
            
            // Check if there's a pending request
            $pendingRequest = VerificationRequest::where('factory_id', $user->factory->id)
                ->where('status', RequestStatus::Pending->value)
                ->first();
                
            if ($pendingRequest) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.verification_request_already_pending',
                    null,
                    ['error_type' => 'verification_request_already_pending']
                );
            }
            
            // Check if commercial register exists
            $hasCommercialRegister = FactoryFile::where('factory_user_id', $user->id)
                ->where('file_type', FileType::Commercial_Register->value)
                ->exists();
                
            if (!$hasCommercialRegister) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.commercial_register_required',
                    null,
                    ['error_type' => 'commercial_register_required']
                );
            }
            
            // Update user status to PENDING
            $user->account_status = AccountStatus::PENDING->value;
            $user->save();
            
            // Create new verification request
            $verificationRequest = $this->createVerificationRequest($user->factory->id, false);
            
            DB::commit();
            
            return ResponseHelper::success(
                'messages.verification_request_submitted',
                [
                    'verification_request' => $verificationRequest,
                    'account_status' => [
                        'code' => $user->account_status,
                        'label' => AccountStatus::PENDING->label()
                    ]
                ]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error submitting verification request: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.verification_request_submission_failed',
                null,
                ['error_type' => 'verification_request_submission_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get verification history for a factory user.
     *
     * @param FactoryUser $user
     * @param VerificationRequestFilter $filter
     * @return JsonResponse
     */
    public function getVerificationHistory(FactoryUser $user, VerificationRequestFilter $filter): JsonResponse
    {
        try {
            // Check if user has factory
            if (!$user->factory) {
                return ResponseHelper::error(
                    'messages.no_factory_associated',
                    null,
                    ['error_type' => 'no_factory_associated']
                );
            }
            
            // Build query with filters
            $query = VerificationRequest::where('factory_id', $user->factory->id);
            $verificationRequests = $filter->apply($query)->paginate($filter->perPage());
                
            // Format the requests with enum labels
            $formattedRequests = $verificationRequests->getCollection()->map(function ($request) {
                $requestStatus = RequestStatus::tryFrom($request->status);
                $request->status_label = $requestStatus ? $requestStatus->label() : 'Unknown';
                return $request;
            });
            
            $verificationRequests->setCollection($formattedRequests);
            
            return ResponseHelper::success(
                'messages.verification_history_fetched',
                $verificationRequests
            );
        } catch (Exception $e) {
            Log::error("Error fetching verification history: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.verification_history_fetch_failed',
                null,
                ['error_type' => 'verification_history_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Override delete document method to handle verification cancellation.
     *
     * @param int $fileId
     * @return JsonResponse
     */
    public function deleteDocument(int $fileId): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Check authorization
            $file = FactoryFile::findOrFail($fileId);
            
            // Strict authorization for delete - only owner can delete
            $user = Auth::guard('factory')->user();
            if ($file->factory_user_id != $user->id && !$user->is_admin) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.document_delete_denied', 
                    null, 
                    ['error_type' => 'document_delete_denied'], 
                    403
                );
            }
            
            // Check if this is a commercial register document
            $isCommercialRegister = $file->file_type === FileType::Commercial_Register->value;
            
            // For Commercial Register, check if factory activation needs to be reverted
            if ($isCommercialRegister && $user->factory) {
                // Check if this is the only commercial register for this user
                $commercialRegisters = FactoryFile::where('factory_user_id', $user->id)
                    ->where('file_type', FileType::Commercial_Register->value)
                    ->where('id', '!=', $fileId)
                    ->count();
                
                if ($commercialRegisters === 0) {
                    // This is the only commercial register
                    
                    // Cancel any pending verification requests
                    $this->cancelPendingVerificationRequests($user->factory->id);
                    
                    // Update user account status if not verified
                    if ($user->account_status !== AccountStatus::VERIFIED->value) {
                        $user->account_status = AccountStatus::ACTIVE->value;
                        $user->save();
                    }
                    
                    // Deactivate factory
                    $user->factory->active_status = false;
                    $user->factory->save();
                    
                    Log::info("Factory deactivated after deleting last commercial record. Factory ID: {$user->factory->id}");
                }
            }
            
            // Get the document service
            $documentService = app(FactoryDocumentService::class);
            
            // Perform the actual file deletion
            $deleteResult = $documentService->deleteDocument($fileId);
            
            // Check if deletion was successful
            $resultContent = json_decode($deleteResult->getContent(), true);
            if (!($resultContent['success'] ?? false)) {
                DB::rollBack();
                return $deleteResult; // Return original error
            }
            
            DB::commit();
            
            // For commercial register, add additional info to response
            if ($isCommercialRegister) {
                $resultContent['data']['verification_status'] = [
                    'account_status' => $user->account_status,
                    'account_status_label' => AccountStatus::tryFrom($user->account_status)?->label() ?? 'Unknown',
                    'factory_active' => $user->factory ? $user->factory->active_status : false,
                    'remaining_commercial_registers' => $commercialRegisters ?? 0,
                    'pending_requests_cancelled' => $commercialRegisters === 0
                ];
                
                return response()->json($resultContent, 200);
            }
            
            // Return original response for non-commercial register documents
            return $deleteResult;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error deleting document: " . $e->getMessage(), [
                'user_id' => Auth::guard('factory')->id(),
                'file_id' => $fileId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.document_deletion_failed',
                null,
                ['error_type' => 'document_deletion_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Cancel pending verification requests for a factory.
     *
     * @param int $factoryId
     * @return void
     */
    protected function cancelPendingVerificationRequests(int $factoryId): void
    {
        try {
            // Find and cancel all pending verification requests
            $pendingRequests = VerificationRequest::where('factory_id', $factoryId)
                ->where('status', RequestStatus::Pending->value)
                ->get();
                
            foreach ($pendingRequests as $request) {
                $request->status = RequestStatus::Rejected->value;
                $request->processed_at = now();
                $request->admin_notes = 'Commercial register document was deleted.';
                $request->save();
                
                Log::info("Verification request cancelled due to document deletion", [
                    'request_id' => $request->id,
                    'factory_id' => $factoryId
                ]);
            }
        } catch (Exception $e) {
            Log::error("Error cancelling verification requests: " . $e->getMessage(), [
                'factory_id' => $factoryId,
                'trace' => $e->getTraceAsString()
            ]);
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
            
            // Check if this is the first address (should be main by default)
            $existingAddressCount = FactoryAddress::where('factory_id', $factory->id)->count();
            
            // If this is the first address, set it as main automatically
            if ($existingAddressCount === 0) {
                $addressData['is_main'] = true;
            }
            // If user wants to make this address main, switch from the current main
            elseif (isset($addressData['is_main']) && $addressData['is_main']) {
                // Set all existing addresses to non-main
                FactoryAddress::where('factory_id', $factory->id)
                    ->update(['is_main' => false]);
            }
            // For all other cases, default to false
            else {
                $addressData['is_main'] = false;
            }
            
            $address = FactoryAddress::create($addressData);
            
            DB::commit();
            
            return ResponseHelper::success(
                __('messages.address_added'),
                ['address' => new FactoryAddressResource($address->fresh(['city']))]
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
            
            // Handle is_main switching logic:
            if (isset($addressData['is_main'])) {
                // PREVENT changing from true to false
                if ($address->is_main && !$addressData['is_main']) {
                    DB::rollBack();
                    return ResponseHelper::error(
                        __('messages.cannot_remove_main_status'),
                        null,
                        ['error_type' => 'cannot_remove_main_status']
                    );
                }
                
                // ALLOW switching from false to true
                if (!$address->is_main && $addressData['is_main']) {
                    // Set all other addresses to non-main
                    FactoryAddress::where('factory_id', $factory->id)
                        ->where('id', '!=', $addressId)
                        ->update(['is_main' => false]);
                }
            }
            
            $address->update($addressData);
            
            DB::commit();
            
            return ResponseHelper::success(
                __('messages.address_updated'),
                ['address' => new FactoryAddressResource($address->fresh(['city']))]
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
     * Set an address as the main address (switch logic only).
     *
     * @param FactoryUser $user
     * @param int $addressId
     * @return JsonResponse
     */
    public function setAsMainAddress(FactoryUser $user, int $addressId): JsonResponse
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
            
            // Check if this address is already main
            if ($address->is_main) {
                DB::rollBack();
                return ResponseHelper::error(
                    __('messages.address_already_main'),
                    null,
                    ['error_type' => 'address_already_main']
                );
            }
            
            // Switch: Set all other addresses to non-main and this one to main
            FactoryAddress::where('factory_id', $factory->id)
                ->where('id', '!=', $addressId)
                ->update(['is_main' => false]);
                
            $address->is_main = true;
            $address->save();
            
            DB::commit();
            
            return ResponseHelper::success(
                __('messages.address_set_as_main'),
                ['address' => new FactoryAddressResource($address->fresh(['city']))]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error setting address as main: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'factory_id' => $user->factory->id ?? null,
                'address_id' => $addressId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(__('messages.address_set_as_main_failed'));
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
     * @param FactoryAddressFilter $filter
     * @return JsonResponse
     */
    public function getAuthFactoryAddresses(FactoryUser $user, FactoryAddressFilter $filter): JsonResponse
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
            
            // Build query with filters
            $query = FactoryAddress::where('factory_id', $factory->id)->with('city');
            $addresses = $filter->apply($query)->paginate($filter->perPage());
                
            // Find the main address from current page
            $mainAddress = $addresses->getCollection()->where('is_main', true)->first();
            
            return ResponseHelper::success(
                __('messages.factory_addresses_fetched'),
                FactoryAddressResource::collection($addresses)->resource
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
            if ($admin->account_status !== AccountStatus::VERIFIED->value) {
                DB::rollBack();
                return ResponseHelper::error(__('messages.factory_not_verified'));
            }
            
            // Extract validated data from request
            $userData = $request->validated();
            
            // Hash password
            $userData['password'] = Hash::make($userData['password']);
            
            // Set employee role and other flags
            $userData['is_admin'] = false;
            $userData['is_factory'] = true;
            $userData['account_status'] = AccountStatus::VERIFIED->value;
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
     * @param EmployeeFilter $filter
     * @return JsonResponse
     */
    public function getEmployees(FactoryUser $admin, EmployeeFilter $filter): JsonResponse
    {
        try {
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                return ResponseHelper::error(__('messages.no_permission_view_employees'));
            }
            
            // Build query with filters
            $query = FactoryUser::where('factory_id', $admin->factory->id)
                ->where('is_admin', false);
                
            $employees = $filter->apply($query)->paginate($filter->perPage());
                
            return ResponseHelper::success('messages.employees_fetched', FactoryUserResource::collection($employees)->resource);
        } catch (Exception $e) {
            Log::error("Error fetching employees: " . $e->getMessage(), [
                'admin_id' => $admin->id,
                'factory_id' => $admin->factory->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error('messages.employees_fetch_failed', null, ['error_type' => 'employees_fetch_failed', 'error' => $e->getMessage()]);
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
            if ($active) {
                $employee->account_status = AccountStatus::ACTIVE->value;
            } else {
                $employee->account_status = AccountStatus::SUSPENDED->value;
            }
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
                ->where('file_type', FileType::Commercial_Register->value)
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
            ->where('file_type', FileType::Commercial_Register->value)
            ->get();
        
        // Check if factory is activated
        $isActivated = $user->factory->active_status;
        
        // Check if user is verified based on account_status
        $isVerified = $user->account_status === AccountStatus::VERIFIED->value;
        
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
            'account_status' => $user->account_status,
            'account_status_label' => AccountStatus::tryFrom($user->account_status)?->label() ?? 'Unknown',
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
                $admin->account_status = AccountStatus::VERIFIED->value;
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
                
                // Set status to ACTIVE (not VERIFIED)
                $admin->account_status = AccountStatus::ACTIVE->value;
                $admin->save();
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
                    'account_status' => $admin->account_status,
                    'account_status_label' => AccountStatus::tryFrom($admin->account_status)?->label() ?? 'Unknown'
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
                    'account_status' => $admin->account_status,
                    'account_status_label' => AccountStatus::tryFrom($admin->account_status)?->label() ?? 'Unknown'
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
            $user->account_status = AccountStatus::BLOCKED->value;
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
            
            // Unblock user by setting status to ACTIVE
            $user->account_status = AccountStatus::ACTIVE->value;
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

    /**
     * Get factory files with filtering and pagination.
     *
     * @param FactoryUser $user
     * @param FactoryFileFilter $filter
     * @return JsonResponse
     */
    public function getFactoryFiles(FactoryUser $user, FactoryFileFilter $filter): JsonResponse
    {
        try {
            // Build query with filters
            $query = FactoryFile::where('factory_user_id', $user->id);
            $files = $filter->apply($query)->paginate($filter->perPage());
            
            return ResponseHelper::success(
                __('messages.factory_files_fetched'),
                FactoryFileResource::collection($files)->resource
            );
        } catch (Exception $e) {
            Log::error("Error fetching factory files: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.factory_files_fetch_failed'),
                null,
                ['error_type' => 'factory_files_fetch_failed']
            );
        }
    }

    /**
     * Get commercial records with filtering and pagination.
     *
     * @param FactoryUser $user
     * @param FactoryFileFilter $filter
     * @return JsonResponse
     */
    public function getCommercialRecords(FactoryUser $user, FactoryFileFilter $filter): JsonResponse
    {
        try {
            // Build query with filters - only commercial register files
            $query = FactoryFile::where('factory_user_id', $user->id)
                ->where('file_type', FileType::Commercial_Register->value);
            $records = $filter->apply($query)->paginate($filter->perPage());
            
            return ResponseHelper::success(
                __('messages.commercial_records_fetched'),
                FactoryFileResource::collection($records)->resource
            );
        } catch (Exception $e) {
            Log::error("Error fetching commercial records: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.commercial_records_fetch_failed'),
                null,
                ['error_type' => 'commercial_records_fetch_failed']
            );
        }
    }
}