<?php

namespace App\Services\Admin;

use App\Models\Factory;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Services\Factory\FactoryAuthService;
use App\Filters\PendingVerificationFilter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;
use App\Enums\AccountStatus;
use App\Enums\FileType;
use App\Enums\RequestStatus;
use App\Notifications\Auth\VerificationRequestStatusNotification;

class FactoryVerificationService
{
    public function __construct(private FactoryAuthService $factoryAuthService)
    {
    }

    /**
     * Verify or reject a factory.
     *
     * @param int $factoryId
     * @param bool $approved
     * @param string|null $notes
     * @return array
     */
    public function verifyFactory(int $factoryId, bool $approved, ?string $notes = null): array
    {
        try {
            DB::beginTransaction();
            
            $factory = Factory::find($factoryId);
            
            if (!$factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.factory_not_found',
                    'error_type' => 'factory_not_found'
                ];
            }
            
            $admin = $factory->user;
            
            if (!$admin) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.factory_admin_not_found',
                    'error_type' => 'factory_admin_not_found'
                ];
            }
            // تحقق أن حالة الحساب ACTIVE فقط
            if ($admin->account_status !== AccountStatus::ACTIVE->value) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.cannot_verify_non_active_factory',
                    'error_type' => 'cannot_verify_non_active_factory'
                ];
            }
            
            $verificationRequest = DB::table('verification_requests')
                ->where('factory_id', $factoryId)
                ->orderBy('created_at', 'desc')
                ->first();
                
            if (!$verificationRequest) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.verification_request_not_found',
                    'error_type' => 'verification_request_not_found'
                ];
            }
            
            $isUpdate = $verificationRequest->is_update ?? false;
            
            if ($approved) {
                $admin->account_status = AccountStatus::VERIFIED->value;
                $admin->save();
                
                FactoryUser::where('factory_id', $factoryId)->update([
                    'account_status' => AccountStatus::VERIFIED->value
                ]);

                $factory->user->notify(new VerificationRequestStatusNotification($factory, 'factory', RequestStatus::Accepted));
                // Delete all rejection records for this factory
                DB::table('factory_rejections')->where('factory_id', $factoryId)->delete();
                
                $this->sendVerificationNotification($admin, $isUpdate);
            } else {
                $rejectionData = [
                    'factory_id' => $factoryId,
                    'notes' => $notes,
                    'rejected_at' => now(),
                    'is_update' => $isUpdate
                ];
                
                DB::table('factory_rejections')->insert($rejectionData);
                $factory->user->notify(new VerificationRequestStatusNotification($factory, 'factory', RequestStatus::Rejected));
                $this->sendRejectionNotification($admin, $notes, $isUpdate);
                
                // Set account status to pending
                $admin->account_status = AccountStatus::PENDING->value;
                $admin->save();
                // Delete all commercial register files for this user
                // FactoryFile::where('factory_user_id', $admin->id)
                //     ->where('file_type', FileType::Commercial_Register->value)
                //     ->delete();
            }
            
            DB::table('verification_requests')
                ->where('id', $verificationRequest->id)
                ->update([
                    'status' => $approved ? 1 : 2,
                    'processed_at' => now(),
                    'admin_notes' => $notes,
                    'updated_at' => now()
                ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => $approved ? 'messages.factory_verified' : 'messages.factory_verification_rejected',
                'data' => [
                    'factory' => $factory,
                    'admin' => $admin,
                    'verification_request' => DB::table('verification_requests')
                        ->where('id', $verificationRequest->id)
                        ->first()
                ]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error verifying factory: " . $e->getMessage(), [
                'factory_id' => $factoryId,
                'approved' => $approved,
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.verification_process_failed',
                'error_type' => 'verification_process_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get all factories pending verification.
     *
     * @param PendingVerificationFilter $filter
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     * @throws Exception
     */
    public function getPendingVerifications(PendingVerificationFilter $filter)
    {
        try {
            $query = Factory::with(['user'])
                ->whereHas('user', function($query) {
                    $query->where('account_status', AccountStatus::PENDING->value);
                });
                
            $factories = $filter->apply($query)->paginate($filter->perPage());
            
            foreach ($factories as $factory) {
                if ($factory->user) {
                    $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
                        ->where('file_type', FileType::Commercial_Register->value)
                        ->orderBy('created_at', 'desc')
                        ->get();
                        
                    $factory->commercial_records = $commercialRecords;
                    
                    $factory->verification_request = DB::table('verification_requests')
                        ->where('factory_id', $factory->id)
                        ->orderBy('created_at', 'desc')
                        ->first();
                }
            }
            
            return $factories;
                
        } catch (Exception $e) {
            Log::error('Error fetching pending verifications: ' . $e->getMessage());
            throw new Exception('messages.pending_verifications_fetch_failed: ' . $e->getMessage());
        }
    }

    /**
     * Get pending commercial record updates.
     *
     * @param PendingVerificationFilter $filter
     * @return array
     * @throws Exception
     */
    public function getPendingCommercialRecordUpdates(PendingVerificationFilter $filter)
    {
        try {
            $verificationRequests = DB::table('verification_requests')
                ->where('status', 'pending')
                ->where('is_update', true)
                ->orderBy('submitted_at', 'desc')
                ->paginate($filter->perPage());
            
            $factoryIds = $verificationRequests->pluck('factory_id')->toArray();
            
            $factories = Factory::with(['user'])
                ->whereIn('id', $factoryIds)
                ->get();
            
            foreach ($factories as $factory) {
                if ($factory->user) {
                    $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
                        ->where('file_type', FileType::Commercial_Register->value)
                        ->orderBy('created_at', 'desc')
                        ->get();
                        
                    $factory->commercial_records = $commercialRecords;
                    $factory->verification_request = $verificationRequests->firstWhere('factory_id', $factory->id);
                }
            }
            
            return [
                'factories' => $factories,
                'pagination' => [
                    'total' => $verificationRequests->total(),
                    'per_page' => $verificationRequests->perPage(),
                    'current_page' => $verificationRequests->currentPage(),
                    'last_page' => $verificationRequests->lastPage()
                ]
            ];
                
        } catch (Exception $e) {
            Log::error('Error fetching pending commercial record updates: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            throw new Exception('messages.pending_commercial_record_updates_fetch_failed: ' . $e->getMessage());
        }
    }

    /**
     * Get factory rejection history.
     *
     * @param int $factoryId
     * @return array
     */
    public function getFactoryRejectionHistory(int $factoryId): array
    {
        try {
            $factory = Factory::with(['user'])->find($factoryId);
            
            if (!$factory) {
                return [
                    'success' => false,
                    'message' => 'messages.factory_not_found',
                    'error_type' => 'factory_not_found'
                ];
            }
            
            $rejections = DB::table('factory_rejections')
                ->where('factory_id', $factoryId)
                ->orderBy('rejected_at', 'desc')
                ->get();
            
            $userStatus = [
                'status' => $factory->user->account_status,
                'status_label' => AccountStatus::tryFrom($factory->user->account_status)?->label() ?? 'Unknown',
                'is_verified' => $factory->user->account_status === AccountStatus::VERIFIED->value,
                'is_blocked' => $factory->user->account_status === AccountStatus::BLOCKED->value,
                'is_active' => in_array($factory->user->account_status, [
                    AccountStatus::ACTIVE->value, 
                    AccountStatus::VERIFIED->value
                ]),
            ];
                
            return [
                'success' => true,
                'message' => 'messages.rejection_history_fetched_successfully',
                'data' => [
                    'factory' => $factory,
                    'rejections' => $rejections,
                    'user_status' => $userStatus
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.rejection_history_fetch_failed',
                'error_type' => 'rejection_history_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get factory commercial records.
     *
     * @param int $factoryId
     * @return array
     */
    public function getFactoryCommercialRecords(int $factoryId): array
    {
        try {
            $factory = Factory::with(['user'])->find($factoryId);
            
            if (!$factory) {
                return [
                    'success' => false,
                    'message' => 'messages.factory_not_found',
                    'error_type' => 'factory_not_found'
                ];
            }
            
            $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
                ->where('file_type', FileType::Commercial_Register->value)
                ->orderBy('created_at', 'desc')
                ->get();
            
            $verificationStatus = [
                'account_status' => $factory->user->account_status,
                'account_status_label' => AccountStatus::tryFrom($factory->user->account_status)?->label() ?? 'Unknown',
                'is_verified' => $factory->user->account_status === AccountStatus::VERIFIED->value,
                'is_pending' => $factory->user->account_status === AccountStatus::PENDING->value,
                'factory_active' => $factory->active_status,
            ];
                
            return [
                'success' => true,
                'message' => 'messages.commercial_records_fetched_successfully',
                'data' => [
                    'factory' => $factory,
                    'commercial_records' => $commercialRecords,
                    'verification_status' => $verificationStatus
                ]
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

    /**
     * Send verification approved notification.
     *
     * @param FactoryUser $admin
     * @param bool $isUpdate
     * @return void
     */
    private function sendVerificationNotification(FactoryUser $admin, bool $isUpdate = false): void
    {
        try {
            $notification = [
                'user_id' => $admin->id,
                'title' => $isUpdate ? 
                    __('messages.commercial_record_update_approved_title') : 
                    __('messages.factory_verified_title'),
                'body' => $isUpdate ? 
                    __('messages.commercial_record_update_approved_body') : 
                    __('messages.factory_verified_body'),
                'type' => $isUpdate ? 'commercial_record_update_approved' : 'factory_verified',
                'read' => false,
                'created_at' => now(),
            ];
            
            DB::table('notifications')->insert($notification);
            
            Log::info("Verification notification sent to user {$admin->id}");
        } catch (Exception $e) {
            Log::error("Failed to send verification notification: " . $e->getMessage());
        }
    }

    /**
     * Send verification rejected notification.
     *
     * @param FactoryUser $admin
     * @param string|null $notes
     * @param bool $isUpdate
     * @return void
     */
    private function sendRejectionNotification(FactoryUser $admin, ?string $notes = null, bool $isUpdate = false): void
    {
        try {
            if (empty($admin->email)) {
                Log::warning("Cannot send rejection notification - admin user ID {$admin->id} has no email");
                return;
            }
            
            $title = $isUpdate ? 
                __('messages.commercial_record_update_rejected_title') : 
                __('messages.factory_rejected_title');
                
            $body = $notes ?? ($isUpdate ? 
                __('messages.commercial_record_update_rejected_body') : 
                __('messages.factory_rejected_body'));
            
            DB::table('notifications')->insert([
                'user_id' => $admin->id,
                'type' => $isUpdate ? 'commercial_record_update_rejected' : 'factory_verification_rejected',
                'title' => $title,
                'body' => $body,
                'data' => json_encode([
                    'factory_id' => $admin->factory->id,
                    'factory_name' => $admin->factory->factory_name,
                    'rejected_at' => now()->toDateTimeString(),
                    'notes' => $notes,
                    'is_update' => $isUpdate,
                    'account_status' => AccountStatus::ACTIVE->value,
                    'account_status_label' => AccountStatus::ACTIVE->label()
                ]),
                'read' => false,
                'created_at' => now(),
            ]);
            
            $actionType = $isUpdate ? 'commercial record update' : 'verification';
            Log::info("{$actionType} rejection notification sent to factory admin {$admin->id} for factory {$admin->factory->id}");
        } catch (Exception $e) {
            Log::error("Failed to send rejection notification to factory admin {$admin->id}: " . $e->getMessage());
        }
    }
}