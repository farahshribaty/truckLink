<?php

namespace App\Services\Admin;

use App\Models\Factory;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Models\VerificationRequest;
use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use App\Enums\FileType;
use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use Exception;
use Carbon\Carbon;

class FactoryVerificationService
{
 /**
 * Process a factory verification request.
 *
 * @param int $factoryId
 * @param bool $approved
 * @param string|null $notes
 * @return JsonResponse
 */
public function processVerification(int $factoryId, bool $approved, ?string $notes = null): JsonResponse
{
    try {
        DB::beginTransaction();
        
        // Find factory with eager loaded relationships
        $factory = Factory::with(['user', 'pendingVerificationRequest'])->findOrFail($factoryId);
        
        // Get the pending verification request
        $verificationRequest = $factory->pendingVerificationRequest;
        
        if (!$verificationRequest) {
            DB::rollBack();
            return ResponseHelper::error(
                'messages.verification_request_not_found',
                null,
                ['error_type' => 'verification_request_not_found']
            );
        }
        
        $isUpdate = $verificationRequest->is_update;
        
        if ($approved) {
            // Process approval - WITHOUT notifications
            $this->approveFactoryWithoutNotifications($factory, $verificationRequest, $isUpdate);
        } else {
            // Process rejection - WITHOUT notifications
            $this->rejectFactoryWithoutNotifications($factory, $verificationRequest, $notes, $isUpdate);
        }
        
        // Update verification request
        $verificationRequest->status = $approved ? RequestStatus::Accepted->value : RequestStatus::Rejected->value;
        $verificationRequest->processed_at = now();
        $verificationRequest->admin_notes = $notes;
        $verificationRequest->save();
        
        DB::commit();
        
        return ResponseHelper::success(
            $approved ? 'messages.factory_verified' : 'messages.factory_verification_rejected',
            [
                'factory' => $factory->refresh()->load(['user']),
                'verification_request' => $verificationRequest
            ]
        );
    } catch (Exception $e) {
        DB::rollBack();
        Log::error("Error processing factory verification: " . $e->getMessage(), [
            'factory_id' => $factoryId,
            'approved' => $approved,
            'trace' => $e->getTraceAsString()
        ]);
        
        return ResponseHelper::error(
            'messages.verification_process_failed',
            null,
            ['error_type' => 'verification_process_failed', 'error' => $e->getMessage()]
        );
    }
}

/**
 * Approve a factory without notifications.
 *
 * @param Factory $factory
 * @param VerificationRequest $verificationRequest
 * @param bool $isUpdate
 * @return void
 */
private function approveFactoryWithoutNotifications(Factory $factory, VerificationRequest $verificationRequest, bool $isUpdate): void
{
    $admin = $factory->user;
    
    // Mark account as verified
    $admin->account_status = AccountStatus::VERIFIED->value;
    $admin->save();
    
    // Update employees' status if this is an initial verification
    if (!$isUpdate) {
        FactoryUser::where('factory_id', $factory->id)
            ->update(['account_status' => AccountStatus::VERIFIED->value]);
    }
    
    // Log the action instead of creating a notification
    Log::info("Factory " . ($isUpdate ? "update " : "") . "verified for factory ID: {$factory->id}, User ID: {$admin->id}");
}

/**
 * Reject a factory verification request without notifications.
 *
 * @param Factory $factory
 * @param VerificationRequest $verificationRequest
 * @param string|null $notes
 * @param bool $isUpdate
 * @return void
 */
private function rejectFactoryWithoutNotifications(Factory $factory, VerificationRequest $verificationRequest, ?string $notes, bool $isUpdate): void
{
    $admin = $factory->user;
    
    // Store rejection record
    DB::table('factory_rejections')->insert([
        'factory_id' => $factory->id,
        'verification_request_id' => $verificationRequest->id,
        'notes' => $notes,
        'rejected_at' => now(),
        'is_update' => $isUpdate
    ]);
    
    // Set account status to active (not verified) if this is an initial verification
    if (!$isUpdate) {
        $admin->account_status = AccountStatus::ACTIVE->value;
        $admin->save();
    }
    
    // Log the action instead of creating a notification
    Log::info("Factory " . ($isUpdate ? "update " : "") . "rejected for factory ID: {$factory->id}, User ID: {$admin->id}, Reason: {$notes}");
}
    
    /**
     * Approve a factory.
     *
     * @param Factory $factory
     * @param VerificationRequest $verificationRequest
     * @param bool $isUpdate
     * @return void
     */
    private function approveFactory(Factory $factory, VerificationRequest $verificationRequest, bool $isUpdate): void
    {
        $admin = $factory->user;
        
        // Mark account as verified
        $admin->account_status = AccountStatus::VERIFIED->value;
        $admin->save();
        
        // Update employees' status if this is an initial verification
        if (!$isUpdate) {
            FactoryUser::where('factory_id', $factory->id)
                ->update(['account_status' => AccountStatus::VERIFIED->value]);
        }
        
        // Send notification
        $notificationType = $isUpdate ? 'commercial_record_update_approved' : 'factory_verified';
        $notificationTitle = $isUpdate ? 
            __('messages.commercial_record_update_approved_title') : 
            __('messages.factory_verified_title');
        $notificationBody = $isUpdate ? 
            __('messages.commercial_record_update_approved_body') : 
            __('messages.factory_verified_body');
            
        $this->createNotification($admin->id, $notificationType, $notificationTitle, $notificationBody, [
            'factory_id' => $factory->id,
            'verification_request_id' => $verificationRequest->id
        ]);
    }
    
    /**
     * Reject a factory verification request.
     *
     * @param Factory $factory
     * @param VerificationRequest $verificationRequest
     * @param string|null $notes
     * @param bool $isUpdate
     * @return void
     */
    private function rejectFactory(Factory $factory, VerificationRequest $verificationRequest, ?string $notes, bool $isUpdate): void
    {
        $admin = $factory->user;
        
        // Store rejection record
        DB::table('factory_rejections')->insert([
            'factory_id' => $factory->id,
            'verification_request_id' => $verificationRequest->id,
            'notes' => $notes,
            'rejected_at' => now(),
            'is_update' => $isUpdate
        ]);
        
        // Set account status to active (not verified) if this is an initial verification
        if (!$isUpdate) {
            $admin->account_status = AccountStatus::ACTIVE->value;
            $admin->save();
        }
        
        // Send rejection notification
        $notificationType = $isUpdate ? 'commercial_record_update_rejected' : 'factory_verification_rejected';
        $notificationTitle = $isUpdate ? 
            __('messages.commercial_record_update_rejected_title') : 
            __('messages.factory_rejected_title');
        $notificationBody = $notes ?? ($isUpdate ? 
            __('messages.commercial_record_update_rejected_body') : 
            __('messages.factory_rejected_body'));
            
        $this->createNotification($admin->id, $notificationType, $notificationTitle, $notificationBody, [
            'factory_id' => $factory->id,
            'verification_request_id' => $verificationRequest->id,
            'notes' => $notes
        ]);
    }
    
    /**
     * Create a new notification.
     *
     * @param int $userId
     * @param string $type
     * @param string $title
     * @param string $body
     * @param array $data
     * @return void
     */
    private function createNotification(int $userId, string $type, string $title, string $body, array $data = []): void
    {
        DB::table('notifications')->insert([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => json_encode($data),
            'read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    
/**
 * Get factories with pending verifications.
 *
 * @param array $options
 * @return JsonResponse
 */
public function getPendingVerifications(array $options = []): JsonResponse
{
    try {
        $perPage = $options['per_page'] ?? 10;
        
        // Get pending verification requests
        $pendingRequests = VerificationRequest::with(['factory', 'factory.user'])
            ->where('status', RequestStatus::Pending->value) // Use the value, not the enum
            ->where('is_update', false)
            ->orderBy('submitted_at', 'desc')
            ->paginate($perPage);
        
        // Format verification requests to avoid recursion and fix the enum issue
        $formattedRequests = $pendingRequests->map(function ($request) {
            // For an already cast enum, don't use tryFrom() again
            $requestStatus = $request->status;
            
            // If status is somehow not an enum (database inconsistency), try to convert it
            if (!($requestStatus instanceof RequestStatus)) {
                $requestStatus = RequestStatus::tryFrom($request->status);
            }
            
            // Get label safely
            $statusLabel = $requestStatus instanceof RequestStatus ? $requestStatus->label() : 'Unknown';
            
            return [
                'id' => $request->id,
                'factory_id' => $request->factory_id,
                'status' => $request->status instanceof RequestStatus ? $request->status->value : $request->status,
                'status_label' => $statusLabel,
                'submitted_at' => $request->submitted_at,
                'is_update' => $request->is_update,
                'factory' => $request->factory ? [
                    'id' => $request->factory->id,
                    'factory_name' => $request->factory->factory_name,
                    'active_status' => $request->factory->active_status,
                    'user' => $request->factory->user ? [
                        'id' => $request->factory->user->id,
                        'name' => $request->factory->user->first_name . ' ' . $request->factory->user->last_name,
                        'email' => $request->factory->user->email,
                        'phone' => $request->factory->user->phone,
                        'account_status' => $request->factory->user->account_status,
                    ] : null,
                ] : null,
            ];
        });
        
        return ResponseHelper::success('messages.pending_verifications_fetched', [
            'factories' => $formattedRequests,
            'pagination' => [
                'total' => $pendingRequests->total(),
                'per_page' => $pendingRequests->perPage(),
                'current_page' => $pendingRequests->currentPage(),
                'last_page' => $pendingRequests->lastPage()
            ]
        ]);
    } catch (Exception $e) {
        Log::error('Error fetching pending verifications: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
        
        return ResponseHelper::error(
            'messages.pending_verifications_fetch_failed', 
            null,
            ['error_type' => 'pending_verifications_fetch_failed', 'error' => $e->getMessage()]
        );
    }
}
    
    /**
     * Get factories with pending commercial record updates.
     *
     * @param array $options
     * @return JsonResponse
     */
    public function getPendingCommercialRecordUpdates(array $options = []): JsonResponse
    {
        try {
            $perPage = $options['per_page'] ?? 10;
            
            // Get pending verification requests that are updates
            $query = VerificationRequest::with(['factory', 'factory.user'])
                ->where('status', RequestStatus::Pending->value)
                ->where('is_update', true)
                ->orderBy('submitted_at', 'desc');
            
            $pendingRequests = $query->paginate($perPage);
            
            // Collection to store processed factory data
            $factories = collect();
            
            foreach ($pendingRequests as $request) {
                if ($request->factory && $request->factory->user) {
                    $factory = $request->factory;
                    
                    // Load commercial records
                    $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
                        ->where('file_type', FileType::Commercial_Register->value)
                        ->orderBy('created_at', 'desc')
                        ->get();
                    
                    // Add data to factory object
                    $factory->commercial_records = $commercialRecords;
                    $factory->verification_request = $request;
                    
                    // Add to collection
                    $factories->push($factory);
                }
            }
            
            return ResponseHelper::success('messages.pending_commercial_record_updates_fetched', [
                'factories' => $factories,
                'pagination' => [
                    'total' => $pendingRequests->total(),
                    'per_page' => $pendingRequests->perPage(),
                    'current_page' => $pendingRequests->currentPage(),
                    'last_page' => $pendingRequests->lastPage()
                ]
            ]);
        } catch (Exception $e) {
            Log::error('Error fetching pending commercial record updates: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.pending_commercial_record_updates_fetch_failed', 
                null,
                ['error_type' => 'pending_commercial_record_updates_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get factory rejection history.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryRejectionHistory(int $factoryId): JsonResponse
    {
        try {
            // Find factory with user
            $factory = Factory::with(['user'])->findOrFail($factoryId);
            
            // Get rejection history from verification requests
            $rejectedRequests = VerificationRequest::where('factory_id', $factoryId)
                ->where('status', RequestStatus::Rejected->value)
                ->orderBy('processed_at', 'desc')
                ->get();
                
            // Get additional rejection data
            $rejectionDetails = DB::table('factory_rejections')
                ->where('factory_id', $factoryId)
                ->orderBy('rejected_at', 'desc')
                ->get();
                
            // Prepare user status
            $accountStatus = AccountStatus::tryFrom($factory->user->account_status);
            $userStatus = [
                'status' => $factory->user->account_status,
                'status_label' => $accountStatus ? $accountStatus->label() : 'Unknown',
                'is_verified' => $factory->user->account_status === AccountStatus::VERIFIED->value,
                'is_blocked' => $factory->user->account_status === AccountStatus::BLOCKED->value,
                'is_active' => in_array($factory->user->account_status, [
                    AccountStatus::ACTIVE->value, 
                    AccountStatus::VERIFIED->value
                ]),
            ];
            
            return ResponseHelper::success('messages.rejection_history_fetched_successfully', [
                'factory' => $factory,
                'rejected_requests' => $rejectedRequests,
                'rejection_details' => $rejectionDetails,
                'user_status' => $userStatus
            ]);
        } catch (Exception $e) {
            Log::error('Error fetching factory rejection history: ' . $e->getMessage(), [
                'factory_id' => $factoryId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.rejection_history_fetch_failed',
                null,
                ['error_type' => 'rejection_history_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
}