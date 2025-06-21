<?php

namespace App\Services\Factory;

use App\Enums\AccountStatus;
use App\Enums\FileType;
use App\Enums\RequestStatus;
use App\Filters\EmployeeFilter;
use App\Filters\FactoryAddressFilter;
use App\Filters\FactoryFileFilter;
use App\Filters\VerificationRequestFilter;
use App\Http\Requests\Authentication\Factory\EmployeeRequest;
use App\Http\Resources\Admin\FactoryResource;
use App\Http\Resources\Factory\FactoryAddressResource;
use App\Http\Resources\Factory\FactoryFileResource;
use App\Http\Resources\Factory\FactoryUserResource;
use App\Models\Factory;
use App\Models\FactoryAddress;
use App\Models\FactoryFile;
use App\Models\FactoryUser;
use App\Models\VerificationRequest;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class FactoryAuthService
{
    public function __construct(private PasswordResetService $passwordResetService)
    {
    }

public function register(array $userData, array $factoryData, ?UploadedFile $commercialRecord = null): array
{
    try {
        DB::beginTransaction();
        
        $this->validateUniqueUserData($userData);
        
        $userData = $this->prepareUserDataForRegistration($userData);
        $user = FactoryUser::create($userData);
        
        $factoryData = $this->prepareFactoryData($factoryData, $user->id);
        $factory = Factory::create($factoryData);
        
        if ($commercialRecord) {
            $this->uploadCommercialRecord($user->id, $commercialRecord);
        }
        
        $this->generateVerificationToken($user);
        
        // إنشاء token مع تسمية واضحة
        $tokenResult = $user->createToken('FactoryUserToken');
        $token = $tokenResult->accessToken;
        
        // debugging log
        Log::info('Factory registration token created', [
            'user_id' => $user->id,
            'user_class' => get_class($user),
            'token_name' => 'FactoryUserToken',
            'token_id' => $tokenResult->token->id ?? 'unknown',
            'token_length' => strlen($token),
        ]);
        
        DB::commit();
        
        return [
            'success' => true,
            'message' => 'messages.factory_registered_success',
            'data' => [
                'user' => new FactoryUserResource($user),
                'factory' => new FactoryResource($factory),
                'accessToken' => $token
            ]
        ];
    } catch (ValidationException $e) {
        DB::rollBack();
        return [
            'success' => false,
            'message' => 'messages.validation_failed',
            'error_type' => 'validation_failed',
            'errors' => $e->errors()
        ];
    } catch (Exception $e) {
        DB::rollBack();
        return [
            'success' => false,
            'message' => 'messages.factory_registration_failed',
            'error_type' => 'factory_registration_failed',
            'error' => $e->getMessage()
        ];
    }
}

public function login(string $username, string $password): array
{
    try {
        $user = $this->findUserByCredentials($username);
        
        if (!$user) {
            return [
                'success' => false,
                'message' => 'messages.invalid_credentials',
                'error_type' => 'user_not_found'
            ];
        }
        
        if (!Hash::check($password, $user->password)) {
            return [
                'success' => false,
                'message' => 'messages.invalid_credentials',
                'error_type' => 'invalid_password'
            ];
        }
        
        if ($user->account_status === AccountStatus::BLOCKED->value) {
            $blockReason = $user->block_reason ?? 'messages.account_blocked';
            return [
                'success' => false,
                'message' => $blockReason . ' ' . 'messages.contact_admin',
                'error_type' => 'account_blocked'
            ];
        }
        
        // Revoke only factory tokens, not all tokens
        $user->tokens()->where('name', 'FactoryUserToken')->delete();
        
        // إنشاء token مع تسمية واضحة
        $tokenResult = $user->createToken('FactoryUserToken');
        $token = $tokenResult->accessToken;
        
        // debugging log
        Log::info('Factory login token created', [
            'user_id' => $user->id,
            'user_class' => get_class($user),
            'token_name' => 'FactoryUserToken',
            'token_id' => $tokenResult->token->id ?? 'unknown',
            'token_length' => strlen($token),
        ]);
        
        $loginData = $this->prepareLoginData($user, $token);
        
        return [
            'success' => true,
            'message' => 'messages.login_success',
            'data' => $loginData
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'messages.login_failed',
            'error_type' => 'login_failed',
            'error' => $e->getMessage()
        ];
    }
}
    
    /**
     * Logout the current user.
     */
    public function logout(FactoryUser $user): array
    {
        try {
            // Revoke only factory tokens, not all tokens
            $user->tokens()->where('name', 'FactoryUserToken')->delete();
            
            return [
                'success' => true,
                'message' => 'messages.logout_success'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.logout_failed',
                'error_type' => 'logout_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get verification status for factory user.
     */
    public function getVerificationStatus(FactoryUser $user): array
    {
        try {
            if (!$user->factory) {
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $commercialRecords = $this->getUserCommercialRecords($user->id);
            $latestRequest = $this->getLatestVerificationRequest($user->factory->id);
            $pendingRequest = $this->getPendingVerificationRequest($user->factory->id);
            
            $accountStatus = AccountStatus::tryFrom($user->account_status);
            $verificationData = $this->buildVerificationStatusData(
                $user, 
                $commercialRecords, 
                $latestRequest, 
                $pendingRequest, 
                $accountStatus
            );
            
            return [
                'success' => true,
                'message' => 'messages.verification_status_fetched',
                'data' => $verificationData
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.verification_status_fetch_failed',
                'error_type' => 'verification_status_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Upload commercial record document for verification.
     */
    public function uploadCommercialRecord(int $userId, UploadedFile $file): array
    {
        try {
            DB::beginTransaction();
            
            $documentService = app(FactoryDocumentService::class);
            
            if (!$documentService->isAllowedFileType($file)) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.document_invalid_type',
                    'error_type' => 'document_invalid_type'
                ];
            }
            
            $user = FactoryUser::find($userId);
            if (!$user) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.user_not_found',
                    'error_type' => 'user_not_found'
                ];
            }
            
            $isUpdate = $this->hasExistingCommercialRecord($userId);
            
            $uploadResult = $documentService->uploadDocument(
                $userId,
                FileType::Commercial_Register->value,
                $file
            );
            
            $resultData = json_decode($uploadResult->getContent(), true);
            if (!($resultData['success'] ?? false)) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => $resultData['message'] ?? 'messages.upload_failed',
                    'error_type' => 'upload_failed'
                ];
            }
            
            if ($user->factory) {
                $this->processCommercialRecordUpload($user, $isUpdate);
                $verificationRequest = $this->createVerificationRequest($user->factory->id, $isUpdate);
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => $isUpdate ? 'messages.commercial_record_updated' : 'messages.commercial_record_uploaded',
                'data' => [
                    'document' => $resultData['data']['document'] ?? null,
                    'account_status' => $this->getAccountStatusInfo($user),
                    'factory_status' => $this->getFactoryStatusInfo($user),
                    'verification_request' => $verificationRequest ?? null,
                    'is_update' => $isUpdate
                ]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.commercial_record_upload_failed',
                'error_type' => 'system_error',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Submit a verification request (after rejection).
     */
    public function submitVerificationRequest(FactoryUser $user): array
    {
        try {
            DB::beginTransaction();
            
            if (!$user->factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $validationResult = $this->validateVerificationSubmission($user);
            if (!$validationResult['success']) {
                DB::rollBack();
                return $validationResult;
            }
            
            $user->account_status = AccountStatus::PENDING->value;
            $user->save();
            
            $verificationRequest = $this->createVerificationRequest($user->factory->id, false);
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.verification_request_submitted',
                'data' => [
                    'verification_request' => $verificationRequest,
                    'account_status' => $this->getAccountStatusInfo($user)
                ]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.verification_request_submission_failed',
                'error_type' => 'verification_request_submission_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get verification history for a factory user.
     */
    public function getVerificationHistory(FactoryUser $user, VerificationRequestFilter $filter): array
    {
        try {
            if (!$user->factory) {
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $query = VerificationRequest::where('factory_id', $user->factory->id);
            $verificationRequests = $filter->apply($query)->paginate($filter->perPage());
                
            $formattedRequests = $verificationRequests->getCollection()->map(function ($request) {
                $requestStatus = RequestStatus::tryFrom($request->status);
                $request->status_label = $requestStatus ? $requestStatus->label() : 'Unknown';
                return $request;
            });
            
            $verificationRequests->setCollection($formattedRequests);
            
            return [
                'success' => true,
                'message' => 'messages.verification_history_fetched',
                'data' => $verificationRequests
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.verification_history_fetch_failed',
                'error_type' => 'verification_history_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete document with verification cancellation handling.
     */
    public function deleteDocument(int $fileId): array
    {
        try {
            DB::beginTransaction();
            
            $file = FactoryFile::findOrFail($fileId);
            $user = Auth::guard('factory')->user();
            
            if ($file->factory_user_id != $user->id && !$user->is_admin) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.document_delete_denied',
                    'error_type' => 'document_delete_denied'
                ];
            }
            
            $isCommercialRegister = $file->file_type === FileType::Commercial_Register->value;
            
            if ($isCommercialRegister && $user->factory) {
                $this->handleCommercialRecordDeletion($user, $fileId);
            }
            
            $documentService = app(FactoryDocumentService::class);
            $deleteResult = $documentService->deleteDocument($fileId);
            
            $resultContent = json_decode($deleteResult->getContent(), true);
            if (!($resultContent['success'] ?? false)) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => $resultContent['message'] ?? 'messages.deletion_failed',
                    'error_type' => 'deletion_failed'
                ];
            }
            
            DB::commit();
            
            $responseData = $resultContent;
            if ($isCommercialRegister) {
                $responseData['data']['verification_status'] = $this->getVerificationStatusAfterDeletion($user);
            }
            
            return $responseData;
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.document_deletion_failed',
                'error_type' => 'document_deletion_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Request password reset.
     */
    public function forgotPassword(array $credentials): array
    {
        try {
            $user = FactoryUser::where('email', $credentials['email'])->first();
                
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'messages.user_not_found',
                    'error_type' => 'user_not_found'
                ];
            }
            
            try {
                $this->passwordResetService->sendResetLink($credentials['email'], 'factory');
                
                return [
                    'success' => true,
                    'message' => 'messages.password_reset_link_sent',
                    'data' => ['email' => $user->email]
                ];
            } catch (Exception $e) {
                return [
                    'success' => false,
                    'message' => 'messages.password_reset_link_failed',
                    'error_type' => 'email_send_failed',
                    'data' => ['email' => $user->email]
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.password_reset_request_failed',
                'error_type' => 'password_reset_request_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Reset factory user password.
     */
    public function resetPassword(array $data): array
    {
        try {
            $result = $this->passwordResetService->resetPassword($data, 'factory');
            
            $isSuccessMessage = str_contains($result['message'] ?? '', 'تم إعادة تعيين') || 
                               str_contains($result['message'] ?? '', 'reset successfully');
            
            return [
                'success' => $isSuccessMessage,
                'message' => $result['message'] ?? ($isSuccessMessage ? 'messages.password_reset_success' : 'messages.password_reset_failed'),
                'error_type' => $isSuccessMessage ? null : 'password_reset_failed'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.password_reset_failed',
                'error_type' => 'password_reset_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Change user password.
     */
    public function changePassword(FactoryUser $user, array $data): array
    {
        try {
            if (!Hash::check($data['old_password'], $user->password)) {
                return [
                    'success' => false,
                    'message' => 'messages.current_password_incorrect',
                    'error_type' => 'invalid_old_password'
                ];
            }
            
            $user->password = Hash::make($data['new_password']);
            $user->save();
            
            return [
                'success' => true,
                'message' => 'messages.password_changed'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.password_change_failed',
                'error_type' => 'password_change_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update user profile.
     */
    public function updateProfile(FactoryUser $user, array $validatedData): array
    {
        try {
            DB::beginTransaction();
            
            $userData = array_intersect_key($validatedData, array_flip([
                'first_name', 'last_name', 'phone', 'email', 'lang'
            ]));
            
            $factoryData = null;
            if ($user->is_admin && $user->factory) {
                $factoryData = array_intersect_key($validatedData, array_flip([
                    'factory_name', 'address'
                ]));
            }
            
            $this->validateProfileUpdateData($user, $userData);
            
            if (!empty($userData)) {
                $user->update($userData);
            }
            
            if (!empty($factoryData) && $user->is_admin && $user->factory) {
                $user->factory->update($factoryData);
            }
            
            DB::commit();
            
            $user = $user->fresh(['factory']);
            
            return [
                'success' => true,
                'message' => 'messages.profile_updated',
                'data' => [
                    'user' => new FactoryUserResource($user),
                    'factory' => $user->factory ? new FactoryResource($user->factory) : null
                ]
            ];
        } catch (ValidationException $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.validation_failed',
                'error_type' => 'validation_failed',
                'errors' => $e->errors()
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.profile_update_failed',
                'error_type' => 'profile_update_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete user account.
     */
    public function deleteAccount(FactoryUser $user): array
    {
        try {
            DB::beginTransaction();
            
            if ($user->is_admin && $user->factory) {
                $hasActiveShipments = $user->factory->hasActiveShipments();
                
                if ($hasActiveShipments) {
                    DB::rollBack();
                    return [
                        'success' => false,
                        'message' => 'messages.cannot_delete_with_active_shipments',
                        'error_type' => 'has_active_shipments'
                    ];
                }
                
                $user->factory->delete();
            } else {
                $user->delete();
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.account_deleted'
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.account_deletion_failed',
                'error_type' => 'account_deletion_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    // ==================== Factory Address Methods ====================
    
    public function addFactoryAddress(FactoryUser $user, array $addressData): array
    {
        try {
            DB::beginTransaction();
            
            if (!$user->factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $addressData = $this->prepareAddressData($user->factory, $addressData);
            $address = FactoryAddress::create($addressData);
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.address_added',
                'data' => ['address' => new FactoryAddressResource($address->fresh(['city']))]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.address_add_failed',
                'error_type' => 'address_add_failed',
                'error' => $e->getMessage()
            ];
        }
    }
        
    public function updateFactoryAddress(FactoryUser $user, int $addressId, array $addressData): array
    {
        try {
            DB::beginTransaction();
            
            if (!$user->factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $address = $this->findFactoryAddress($user->factory, $addressId);
            if (!$address) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.address_not_found',
                    'error_type' => 'address_not_found'
                ];
            }
            
            $validationResult = $this->validateAddressUpdate($address, $addressData);
            if (!$validationResult['success']) {
                DB::rollBack();
                return $validationResult;
            }
            
            if (isset($addressData['is_main']) && !$address->is_main && $addressData['is_main']) {
                FactoryAddress::where('factory_id', $user->factory->id)
                    ->where('id', '!=', $addressId)
                    ->update(['is_main' => false]);
            }
            
            $address->update($addressData);
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.address_updated',
                'data' => ['address' => new FactoryAddressResource($address->fresh(['city']))]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.address_update_failed',
                'error_type' => 'address_update_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function setAsMainAddress(FactoryUser $user, int $addressId): array
    {
        try {
            DB::beginTransaction();
            
            if (!$user->factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $address = $this->findFactoryAddress($user->factory, $addressId);
            if (!$address) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.address_not_found',
                    'error_type' => 'address_not_found'
                ];
            }
            
            if ($address->is_main) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.address_already_main',
                    'error_type' => 'address_already_main'
                ];
            }
            
            FactoryAddress::where('factory_id', $user->factory->id)
                ->where('id', '!=', $addressId)
                ->update(['is_main' => false]);
                
            $address->is_main = true;
            $address->save();
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.address_set_as_main',
                'data' => ['address' => new FactoryAddressResource($address->fresh(['city']))]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.address_set_as_main_failed',
                'error_type' => 'address_set_as_main_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function deleteFactoryAddress(FactoryUser $user, int $addressId): array
    {
        try {
            DB::beginTransaction();
            
            if (!$user->factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $address = $this->findFactoryAddress($user->factory, $addressId);
            if (!$address) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.address_not_found',
                    'error_type' => 'address_not_found'
                ];
            }
            
            $wasMain = $address->is_main;
            $address->delete();
            
            $newMainAddressId = null;
            if ($wasMain) {
                $newMainAddress = $user->factory->addresses()->first();
                if ($newMainAddress) {
                    $newMainAddress->is_main = true;
                    $newMainAddress->save();
                    $newMainAddressId = $newMainAddress->id;
                }
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.address_deleted',
                'data' => ['new_main_address_id' => $newMainAddressId]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.address_deletion_failed',
                'error_type' => 'address_deletion_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function getFactoryAddressById(FactoryUser $user, int $addressId): array
    {
        try {
            if (!$user->factory) {
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $address = $this->findFactoryAddress($user->factory, $addressId, ['city']);
            if (!$address) {
                return [
                    'success' => false,
                    'message' => 'messages.address_not_found',
                    'error_type' => 'address_not_found'
                ];
            }
            
            return [
                'success' => true,
                'message' => 'messages.address_fetched_successfully',
                'data' => ['address' => new FactoryAddressResource($address)]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.address_fetch_failed',
                'error_type' => 'address_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    public function getAuthFactoryAddresses(FactoryUser $user, FactoryAddressFilter $filter): array
    {
        try {
            if (!$user->factory) {
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $query = FactoryAddress::where('factory_id', $user->factory->id)->with('city');
            $addresses = $filter->apply($query)->paginate($filter->perPage());
                
            return [
                'success' => true,
                'message' => 'messages.factory_addresses_fetched',
                'data' => FactoryAddressResource::collection($addresses)->resource
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.factory_addresses_fetch_failed',
                'error_type' => 'factory_addresses_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    // ==================== Employee Management Methods ====================

    public function registerEmployee(FactoryUser $admin, EmployeeRequest $request): array
    {
        try {
            DB::beginTransaction();
            
            $validationResult = $this->validateEmployeeRegistration($admin);
            if (!$validationResult['success']) {
                DB::rollBack();
                return $validationResult;
            }
            
            $userData = $this->prepareEmployeeData($request->validated(), $admin->factory->id);
            $employee = FactoryUser::create($userData);
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.employee_created',
                'data' => ['user' => new FactoryUserResource($employee)]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.employee_creation_failed',
                'error_type' => 'employee_creation_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function deleteEmployee(FactoryUser $admin, int $employeeId): array
    {
        try {
            DB::beginTransaction();
            
            if (!$admin->is_admin || !$admin->factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.no_permission_delete_employees',
                    'error_type' => 'no_permission'
                ];
            }
            
            $employee = $this->findEmployee($admin->factory, $employeeId);
            if (!$employee) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.employee_not_found',
                    'error_type' => 'employee_not_found'
                ];
            }
                
            $employee->delete();
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.employee_deleted'
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.employee_deletion_failed',
                'error_type' => 'employee_deletion_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    public function getEmployees(FactoryUser $admin, EmployeeFilter $filter): array
    {
        try {
            if (!$admin->is_admin || !$admin->factory) {
                return [
                    'success' => false,
                    'message' => 'messages.no_permission_view_employees',
                    'error_type' => 'no_permission'
                ];
            }
            
            $query = FactoryUser::where('factory_id', $admin->factory->id)
                ->where('is_admin', false);
                
            $employees = $filter->apply($query)->paginate($filter->perPage());
                
            return [
                'success' => true,
                'message' => 'messages.employees_fetched',
                'data' => FactoryUserResource::collection($employees)->resource
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.employees_fetch_failed',
                'error_type' => 'employees_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    public function updateEmployee(FactoryUser $admin, int $employeeId, array $userData): array
    {
        try {
            DB::beginTransaction();
            
            if (!$admin->is_admin || !$admin->factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.no_permission_update_employee',
                    'error_type' => 'no_permission'
                ];
            }
            
            $employee = $this->findEmployee($admin->factory, $employeeId);
            if (!$employee) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.employee_not_found',
                    'error_type' => 'employee_not_found'
                ];
            }
            
            $this->validateEmployeeUpdateData($employee, $userData);
            
            if (isset($userData['password'])) {
                $userData['password'] = Hash::make($userData['password']);
            }
            
            $employee->update($userData);
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.employee_updated',
                'data' => ['user' => new FactoryUserResource($employee)]
            ];
        } catch (ValidationException $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.validation_failed',
                'error_type' => 'validation_failed',
                'errors' => $e->errors()
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.employee_update_failed',
                'error_type' => 'employee_update_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    public function setEmployeeActiveStatus(FactoryUser $admin, int $employeeId, bool $active): array
    {
        try {
            DB::beginTransaction();
            
            if (!$admin->is_admin || !$admin->factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.no_permission_change_employee_status',
                    'error_type' => 'no_permission'
                ];
            }
            
            $employee = $this->findEmployee($admin->factory, $employeeId);
            if (!$employee) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.employee_not_found',
                    'error_type' => 'employee_not_found'
                ];
            }
                
            $employee->account_status = $active ? AccountStatus::ACTIVE->value : AccountStatus::SUSPENDED->value;
            $employee->save();
            
            if (!$active) {
                $employee->tokens()->delete();
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => $active ? 'messages.employee_activated' : 'messages.employee_deactivated',
                'data' => ['user' => new FactoryUserResource($employee)]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.employee_status_update_failed',
                'error_type' => 'employee_status_update_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    // ==================== Profile and Statistics Methods ====================

    public function getFactoryProfile(FactoryUser $user): array
    {
        try {
            if (!$user->factory) {
                return [
                    'success' => false,
                    'message' => 'messages.no_factory_associated',
                    'error_type' => 'no_factory_associated'
                ];
            }
            
            $factory = $user->factory;
            $factory->load('addresses');
            
            $commercialRecords = $this->getUserCommercialRecords($user->id);
            $employees = $user->is_admin ? $this->getFactoryEmployees($factory->id) : [];
            $verificationStatus = $this->getVerificationStatusData($user);
            
            return [
                'success' => true,
                'message' => 'messages.profile_fetched',
                'data' => [
                    'user' => new FactoryUserResource($user),
                    'factory' => new FactoryResource($factory),
                    'addresses' => FactoryAddressResource::collection($factory->addresses),
                    'main_address' => $this->getMainAddress($factory->addresses),
                    'commercial_records' => FactoryFileResource::collection($commercialRecords),
                    'employees' => !empty($employees) ? FactoryUserResource::collection($employees) : null,
                    'verification_status' => $verificationStatus
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.profile_fetch_failed',
                'error_type' => 'profile_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    public function getFactoryStatistics(FactoryUser $user): array
    {
        try {
            if (!$user->is_admin || !$user->factory) {
                return [
                    'success' => false,
                    'message' => 'messages.no_permission_view_factory_statistics',
                    'error_type' => 'no_permission'
                ];
            }
            
            $factory = $user->factory;
            $stats = $this->calculateFactoryStatistics($factory->id);
            $recentActivities = $this->getRecentActivities($factory->id);
            
            return [
                'success' => true,
                'message' => 'messages.factory_statistics_fetched',
                'data' => [
                    'factory' => new FactoryResource($factory),
                    'stats' => $stats,
                    'recent_activities' => $recentActivities,
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.factory_statistics_fetch_failed',
                'error_type' => 'factory_statistics_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    public function getFactoryFiles(FactoryUser $user, FactoryFileFilter $filter): array
    {
        try {
            $query = FactoryFile::where('factory_user_id', $user->id);
            $files = $filter->apply($query)->paginate($filter->perPage());
            
            return [
                'success' => true,
                'message' => 'messages.factory_files_fetched',
                'data' => FactoryFileResource::collection($files)->resource
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.factory_files_fetch_failed',
                'error_type' => 'factory_files_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    public function getCommercialRecordsWithFilter(FactoryUser $user, FactoryFileFilter $filter): array
    {
        try {
            $query = FactoryFile::where('factory_user_id', $user->id)
                ->where('file_type', FileType::Commercial_Register->value);
            $records = $filter->apply($query)->paginate($filter->perPage());
            
            return [
                'success' => true,
                'message' => 'messages.commercial_records_fetched',
                'data' => FactoryFileResource::collection($records)->resource
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.commercial_records_fetch_failed',
                'error_type' => 'commercial_records_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    // ==================== Private Helper Methods ====================

    private function validateUniqueUserData(array $userData): void
    {
        if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
            throw ValidationException::withMessages([
                'user_name' => ['messages.username_taken']
            ]);
        }
        
        if (FactoryUser::where('email', $userData['email'])->exists()) {
            throw ValidationException::withMessages([
                'email' => ['messages.email_taken']
            ]);
        }
        
        if (FactoryUser::where('phone', $userData['phone'])->exists()) {
            throw ValidationException::withMessages([
                'phone' => ['messages.phone_taken']
            ]);
        }
    }

    private function prepareUserDataForRegistration(array $userData): array
    {
        $userData['password'] = Hash::make($userData['password']);
        $userData['is_admin'] = true;
        $userData['is_factory'] = true;
        $userData['account_status'] = AccountStatus::PENDING->value;
        
        $requiredFields = ['first_name', 'last_name', 'phone', 'user_name', 'email', 'password'];
        foreach ($requiredFields as $field) {
            if (!isset($userData[$field])) {
                throw ValidationException::withMessages([
                    $field => ["messages.{$field}_required"]
                ]);
            }
        }
        
        return $userData;
    }

    private function prepareFactoryData(array $factoryData, int $userId): array
    {
        $factoryData['user_id'] = $userId;
        $factoryData['registration_date'] = now();
        $factoryData['active_status'] = false;
        if (isset($factoryData['factory_image'])) {
            $factoryData['factory_image'] = $factoryData['factory_image']->store('factory_images', 'public');
        }
        
        return $factoryData;
    }

    private function findUserByCredentials(string $username): ?FactoryUser
    {
        return FactoryUser::where('user_name', $username)
            ->orWhere('email', $username)
            ->first();
    }

    private function prepareLoginData(FactoryUser $user, string $token): array
    {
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
        
        return [
            'user' => new FactoryUserResource($user),
            'factory' => $factory ? new FactoryResource($factory) : null,
            'addresses' => $addresses ? FactoryAddressResource::collection($addresses) : null,
            'accessToken' => $token,
            'account_status' => $accountStatusInfo
        ];
    }

    private function getUserCommercialRecords(int $userId)
    {
        return FactoryFile::where('factory_user_id', $userId)
            ->where('file_type', FileType::Commercial_Register->value)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    private function getLatestVerificationRequest(int $factoryId): ?VerificationRequest
    {
        return VerificationRequest::where('factory_id', $factoryId)
            ->orderBy('created_at', 'desc')
            ->first();
    }

    private function getPendingVerificationRequest(int $factoryId): ?VerificationRequest
    {
        return VerificationRequest::where('factory_id', $factoryId)
            ->where('status', RequestStatus::Pending->value)
            ->first();
    }

    private function buildVerificationStatusData(
        FactoryUser $user, 
        $commercialRecords, 
        $latestRequest, 
        $pendingRequest, 
        ?AccountStatus $accountStatus
    ): array {
        $isVerified = $user->account_status === AccountStatus::VERIFIED->value;
        $isPending = $user->account_status === AccountStatus::PENDING->value;
        
        $verificationMessage = $this->getVerificationMessage($isVerified, $isPending, $commercialRecords, $accountStatus);
        
        $latestRequestData = null;
        if ($latestRequest) {
            $latestRequestData = $this->formatVerificationRequest($latestRequest);
        }
        
        return [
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
            'verification_message' => __($verificationMessage),
        ];
    }

    private function getVerificationMessage(bool $isVerified, bool $isPending, $commercialRecords, ?AccountStatus $accountStatus): string
    {
        if ($isVerified) {
            return 'messages.factory_verified';
        } elseif ($isPending && $commercialRecords->isNotEmpty()) {
            return 'messages.commercial_record_under_review';
        } elseif ($commercialRecords->isEmpty()) {
            return 'messages.upload_commercial_record_required';
        } else {
            return 'messages.account_status_' . strtolower($accountStatus ? $accountStatus->name : 'unknown');
        }
    }

    private function formatVerificationRequest($latestRequest): array
    {
        if ($latestRequest->status instanceof RequestStatus) {
            $requestStatus = $latestRequest->status;
            $statusValue = $requestStatus->value;
            $statusLabel = $requestStatus->label();
        } else {
            $requestStatus = RequestStatus::tryFrom($latestRequest->status);
            $statusValue = $latestRequest->status;
            $statusLabel = $requestStatus ? $requestStatus->label() : 'Unknown';
        }
        
        return [
            'id' => $latestRequest->id,
            'status' => $statusValue,
            'status_label' => $statusLabel,
            'submitted_at' => $latestRequest->submitted_at,
            'processed_at' => $latestRequest->processed_at,
            'admin_notes' => $latestRequest->admin_notes,
            'is_update' => $latestRequest->is_update,
        ];
    }

    private function hasExistingCommercialRecord(int $userId): bool
    {
        return FactoryFile::where('factory_user_id', $userId)
            ->where('file_type', FileType::Commercial_Register->value)
            ->exists();
    }

    private function processCommercialRecordUpload(FactoryUser $user, bool $isUpdate): void
    {
        if (!$isUpdate) {
            $user->account_status = AccountStatus::PENDING->value;
            $user->factory->active_status = true;
        } else if ($user->account_status !== AccountStatus::VERIFIED->value) {
            $user->account_status = AccountStatus::PENDING->value;
        }
        
        $user->save();
        $user->factory->save();
    }

    private function createVerificationRequest(int $factoryId, bool $isUpdate = false): VerificationRequest
    {
        $existingRequest = VerificationRequest::where('factory_id', $factoryId)
            ->where('status', RequestStatus::Pending->value)
            ->first();
            
        if ($existingRequest) {
            $existingRequest->is_update = $isUpdate;
            $existingRequest->submitted_at = now();
            $existingRequest->save();
            
            return $existingRequest;
        }
        
        $verificationRequest = new VerificationRequest();
        $verificationRequest->factory_id = $factoryId;
        $verificationRequest->status = RequestStatus::Pending->value;
        $verificationRequest->submitted_at = now();
        $verificationRequest->is_update = $isUpdate;
        $verificationRequest->save();
        
        $this->notifyAdminAboutVerificationRequest($factoryId, $isUpdate);
        
        return $verificationRequest;
    }

    private function notifyAdminAboutVerificationRequest(int $factoryId, bool $isUpdate = false): void
    {
        try {
            $factory = Factory::with('user')->find($factoryId);
            
            if (!$factory || !$factory->user) {
                return;
            }
            
            $adminEmails = DB::table('admins')
                ->where('role', 'super-admin')
                ->orWhere('permissions', 'like', '%factory_verification%')
                ->pluck('email')
                ->toArray();
                
            if (empty($adminEmails)) {
                return;
            }
            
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
            
            foreach ($adminEmails as $email) {
                DB::table('admin_notifications')->insert([
                    'email' => $email,
                    'data' => json_encode($notificationData),
                    'read' => false,
                    'created_at' => now(),
                ]);
            }
        } catch (Exception $e) {
            // Silent fail for notifications
        }
    }

    private function validateVerificationSubmission(FactoryUser $user): array
    {
        if ($user->account_status === AccountStatus::VERIFIED->value) {
            return [
                'success' => false,
                'message' => 'messages.factory_already_verified',
                'error_type' => 'factory_already_verified'
            ];
        }
        
        $pendingRequest = VerificationRequest::where('factory_id', $user->factory->id)
            ->where('status', RequestStatus::Pending->value)
            ->first();
            
        if ($pendingRequest) {
            return [
                'success' => false,
                'message' => 'messages.verification_request_already_pending',
                'error_type' => 'verification_request_already_pending'
            ];
        }
        
        $hasCommercialRegister = FactoryFile::where('factory_user_id', $user->id)
            ->where('file_type', FileType::Commercial_Register->value)
            ->exists();
            
        if (!$hasCommercialRegister) {
            return [
                'success' => false,
                'message' => 'messages.commercial_register_required',
                'error_type' => 'commercial_register_required'
            ];
        }
        
        return ['success' => true];
    }

    private function handleCommercialRecordDeletion(FactoryUser $user, int $fileId): void
    {
        $commercialRegisters = FactoryFile::where('factory_user_id', $user->id)
            ->where('file_type', FileType::Commercial_Register->value)
            ->where('id', '!=', $fileId)
            ->count();
        
        if ($commercialRegisters === 0) {
            $this->cancelPendingVerificationRequests($user->factory->id);
            
            if ($user->account_status !== AccountStatus::VERIFIED->value) {
                $user->account_status = AccountStatus::ACTIVE->value;
                $user->save();
            }
            
            $user->factory->active_status = false;
            $user->factory->save();
        }
    }

    private function cancelPendingVerificationRequests(int $factoryId): void
    {
        try {
            $pendingRequests = VerificationRequest::where('factory_id', $factoryId)
                ->where('status', RequestStatus::Pending->value)
                ->get();
                
            foreach ($pendingRequests as $request) {
                $request->status = RequestStatus::Rejected->value;
                $request->processed_at = now();
                $request->admin_notes = 'Commercial register document was deleted.';
                $request->save();
            }
        } catch (Exception $e) {
            // Silent fail
        }
    }

    private function getVerificationStatusAfterDeletion(FactoryUser $user): array
    {
        $commercialRegisters = FactoryFile::where('factory_user_id', $user->id)
            ->where('file_type', FileType::Commercial_Register->value)
            ->count();
            
        return [
            'account_status' => $user->account_status,
            'account_status_label' => AccountStatus::tryFrom($user->account_status)?->label() ?? 'Unknown',
            'factory_active' => $user->factory ? $user->factory->active_status : false,
            'remaining_commercial_registers' => $commercialRegisters,
            'pending_requests_cancelled' => $commercialRegisters === 0
        ];
    }

    private function validateProfileUpdateData(FactoryUser $user, array $userData): void
    {
        if (isset($userData['phone']) && $userData['phone'] !== $user->phone) {
            $existingUser = FactoryUser::where('phone', $userData['phone'])
                ->where('id', '!=', $user->id)
                ->first();
                
            if ($existingUser) {
                throw ValidationException::withMessages([
                    'phone' => ['messages.phone_taken']
                ]);
            }
        }
        
        if (isset($userData['email']) && $userData['email'] !== $user->email) {
            $existingUser = FactoryUser::where('email', $userData['email'])
                ->where('id', '!=', $user->id)
                ->first();
                
            if ($existingUser) {
                throw ValidationException::withMessages([
                    'email' => ['messages.email_taken']
                ]);
            }
        }
    }

    private function prepareAddressData(Factory $factory, array $addressData): array
    {
        $addressData['factory_id'] = $factory->id;
        
        $existingAddressCount = FactoryAddress::where('factory_id', $factory->id)->count();
        
        if ($existingAddressCount === 0) {
            $addressData['is_main'] = true;
        } elseif (isset($addressData['is_main']) && $addressData['is_main']) {
            FactoryAddress::where('factory_id', $factory->id)
                ->update(['is_main' => false]);
        } else {
            $addressData['is_main'] = false;
        }
        
        return $addressData;
    }

    private function findFactoryAddress(Factory $factory, int $addressId, array $with = []): ?FactoryAddress
    {
        $query = FactoryAddress::where('id', $addressId)
            ->where('factory_id', $factory->id);
            
        if (!empty($with)) {
            $query->with($with);
        }
        
        return $query->first();
    }

    private function validateAddressUpdate(FactoryAddress $address, array $addressData): array
    {
        if (isset($addressData['is_main'])) {
            if ($address->is_main && !$addressData['is_main']) {
                return [
                    'success' => false,
                    'message' => 'messages.cannot_remove_main_status',
                    'error_type' => 'cannot_remove_main_status'
                ];
            }
        }
        
        return ['success' => true];
    }

    private function validateEmployeeRegistration(FactoryUser $admin): array
    {
        if (!$admin->is_admin || !$admin->factory) {
            return [
                'success' => false,
                'message' => 'messages.no_permission_create_employees',
                'error_type' => 'no_permission'
            ];
        }
        
        if (!$admin->factory->active_status) {
            return [
                'success' => false,
                'message' => 'messages.factory_not_active',
                'error_type' => 'factory_not_active'
            ];
        }
        
        if ($admin->account_status !== AccountStatus::VERIFIED->value) {
            return [
                'success' => false,
                'message' => 'messages.factory_not_verified',
                'error_type' => 'factory_not_verified'
            ];
        }
        
        return ['success' => true];
    }

    private function prepareEmployeeData(array $userData, int $factoryId): array
    {
        $userData['password'] = Hash::make($userData['password']);
        $userData['is_admin'] = false;
        $userData['is_factory'] = true;
        $userData['account_status'] = AccountStatus::VERIFIED->value;
        $userData['factory_id'] = $factoryId;
        
        return $userData;
    }

    private function findEmployee(Factory $factory, int $employeeId): ?FactoryUser
    {
        return FactoryUser::where('id', $employeeId)
            ->where('factory_id', $factory->id)
            ->where('is_admin', false)
            ->first();
    }

    private function validateEmployeeUpdateData(FactoryUser $employee, array $userData): void
    {
        if (isset($userData['user_name']) && $userData['user_name'] !== $employee->user_name) {
            if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                throw ValidationException::withMessages([
                    'user_name' => ['messages.username_taken']
                ]);
            }
        }
        
        if (isset($userData['email']) && $userData['email'] !== $employee->email) {
            if (FactoryUser::where('email', $userData['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => ['messages.email_taken']
                ]);
            }
        }
        
        if (isset($userData['phone']) && $userData['phone'] !== $employee->phone) {
            if (FactoryUser::where('phone', $userData['phone'])->exists()) {
                throw ValidationException::withMessages([
                    'phone' => ['messages.phone_taken']
                ]);
            }
        }
    }

    private function getFactoryEmployees(int $factoryId)
    {
        return FactoryUser::where('factory_id', $factoryId)
            ->where('is_admin', false)
            ->get();
    }

    private function getVerificationStatusData(FactoryUser $user): array
    {
        $commercialRecords = $this->getUserCommercialRecords($user->id);
        $isActivated = $user->factory->active_status;
        $isVerified = $user->account_status === AccountStatus::VERIFIED->value;
        
        $verificationMessage = '';
        if ($isActivated && $isVerified) {
            $verificationMessage = 'messages.factory_and_account_verified';
        } elseif ($commercialRecords->isEmpty()) {
            $verificationMessage = 'messages.upload_commercial_record_required';
        } else {
            $verificationMessage = 'messages.commercial_record_under_review';
        }
        
        return [
            'is_activated' => $isActivated,
            'is_verified' => $isVerified,
            'account_status' => $user->account_status,
            'account_status_label' => AccountStatus::tryFrom($user->account_status)?->label() ?? 'Unknown',
            'has_commercial_records' => !$commercialRecords->isEmpty(),
            'verification_message' => __($verificationMessage),
        ];
    }

    private function getMainAddress($addresses): ?FactoryAddressResource
    {
        $mainAddress = $addresses->where('is_main', true)->first();
        return $mainAddress ? new FactoryAddressResource($mainAddress) : null;
    }

    private function calculateFactoryStatistics(int $factoryId): array
    {
        $totalEmployees = FactoryUser::where('factory_id', $factoryId)
            ->where('is_admin', false)
            ->count();
            
        $totalAddresses = FactoryAddress::where('factory_id', $factoryId)->count();
        
        return [
            'total_employees' => $totalEmployees,
            'total_addresses' => $totalAddresses,
        ];
    }

    private function getRecentActivities(int $factoryId)
    {
        return DB::table('activity_logs')
            ->where('factory_id', $factoryId)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
    }

    private function generateVerificationToken(FactoryUser $user): string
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

    private function getAccountStatusInfo(FactoryUser $user): array
    {
        return [
            'code' => $user->account_status,
            'label' => AccountStatus::tryFrom($user->account_status)?->label() ?? 'Unknown'
        ];
    }

    private function getFactoryStatusInfo(FactoryUser $user): array
    {
        return [
            'is_active' => $user && $user->factory ? $user->factory->active_status : null,
            'next_step' => $user->account_status == AccountStatus::VERIFIED->value ? 
                'messages.factory_verified' : 
                'messages.wait_for_verification'
        ];
    }
}