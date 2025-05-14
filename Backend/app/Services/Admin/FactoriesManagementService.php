<?php

namespace App\Services\Admin;

use App\Models\Factory;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Models\FactoryAddress;
use App\Services\Factory\FactoryAuthService;
use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Exception;
use App\Enums\AccountStatus;
use App\Enums\FileType;

class FactoriesManagementService
{
    /**
     * Create a new service instance.
     */
    public function __construct(private FactoryAuthService $factoryAuthService)
    {
    }

    /**
     * Verify a factory.
     *
     * @param int $factoryId
     * @param bool $approved
     * @param string|null $notes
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
                return ResponseHelper::error(
                    'messages.factory_not_found',
                    null,
                    ['error_type' => 'factory_not_found']
                );
            }
            
            // Find admin user
            $admin = $factory->user;
            
            if (!$admin) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.factory_admin_not_found',
                    null,
                    ['error_type' => 'factory_admin_not_found']
                );
            }
            
            // Get latest verification request
            $verificationRequest = DB::table('verification_requests')
                ->where('factory_id', $factoryId)
                ->orderBy('created_at', 'desc')
                ->first();
                
            if (!$verificationRequest) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.verification_request_not_found',
                    null,
                    ['error_type' => 'verification_request_not_found']
                );
            }
            
            $isUpdate = $verificationRequest->is_update ?? false;
            
            if ($approved) {
                // Mark account as verified using AccountStatus enum
                $admin->account_status = AccountStatus::VERIFIED->value;
                $admin->save();
                
                // Update all employees of this factory
                FactoryUser::where('factory_id', $factoryId)->update([
                    'account_status' => AccountStatus::VERIFIED->value
                ]);
                
                // Send notification to factory admin
                $this->sendVerificationNotification($admin, $isUpdate);
            } else {
                // Store rejection notes
                $rejectionData = [
                    'factory_id' => $factoryId,
                    'notes' => $notes,
                    'rejected_at' => now(),
                    'is_update' => $isUpdate
                ];
                
                // Store rejection in database
                DB::table('factory_rejections')->insert($rejectionData);
                
                // Send notification to admin with rejection reason
                $this->sendRejectionNotification($admin, $notes, $isUpdate);
                
                // Set account status to ACTIVE (not VERIFIED)
                $admin->account_status = AccountStatus::ACTIVE->value;
                $admin->save();
            }
            
            // Update verification request status
            DB::table('verification_requests')
                ->where('id', $verificationRequest->id)
                ->update([
                    'status' => $approved ? 'approved' : 'rejected',
                    'processed_at' => now(),
                    'admin_notes' => $notes,
                    'updated_at' => now()
                ]);
            
            DB::commit();
            
            return ResponseHelper::success(
                $approved ? 'messages.factory_verified' : 'messages.factory_verification_rejected',
                [
                    'factory' => $factory,
                    'admin' => $admin,
                    'verification_request' => DB::table('verification_requests')
                        ->where('id', $verificationRequest->id)
                        ->first()
                ]
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error verifying factory: " . $e->getMessage(), [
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
     * Block a factory user.
     *
     * @param int $userId
     * @param string|null $reason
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
                return ResponseHelper::error(
                    'messages.user_not_found',
                    null,
                    ['error_type' => 'user_not_found']
                );
            }
            
            // Block user using AccountStatus enum
            $user->account_status = AccountStatus::BLOCKED->value;
            $user->block_reason = $reason;
            $user->save();
            
            // Revoke all tokens
            $user->tokens()->delete();
            
            // Log the action
            Log::info("User ID {$userId} blocked by admin. Reason: " . ($reason ?? 'Not provided'));
            
            DB::commit();
            
            return ResponseHelper::success('messages.user_blocked_success', ['user' => $user]);
        } catch (Exception $e) {
            DB::rollBack();
            return ResponseHelper::error(
                'messages.user_block_failed',
                null,
                ['error_type' => 'user_block_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Unblock a factory user.
     *
     * @param int $userId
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
                return ResponseHelper::error(
                    'messages.user_not_found',
                    null,
                    ['error_type' => 'user_not_found']
                );
            }
            
            // Unblock user - set to ACTIVE status
            $user->account_status = AccountStatus::ACTIVE->value;
            $user->block_reason = null;
            $user->save();
            
            // Log the action
            Log::info("User ID {$userId} unblocked by admin.");
            
            DB::commit();
            
            return ResponseHelper::success('messages.user_unblocked_success', ['user' => $user]);
        } catch (Exception $e) {
            DB::rollBack();
            return ResponseHelper::error(
                'messages.user_unblock_failed',
                null,
                ['error_type' => 'user_unblock_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Get all factories with filtering.
     *
     * @param array $filters Filter parameters
     * @return JsonResponse
     */
    public function getAllFactories(array $filters = []): JsonResponse
    {
        try {
            $query = Factory::with(['user', 'addresses']);
            
            // Apply filters
            if (isset($filters['active_status']) && $filters['active_status'] !== '') {
                $query->where('active_status', $filters['active_status']);
            }
            
            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('factory_name', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%")
                      ->orWhereHas('user', function($uq) use ($search) {
                          $uq->where('first_name', 'LIKE', "%{$search}%")
                            ->orWhere('last_name', 'LIKE', "%{$search}%")
                            ->orWhere('user_name', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%");
                      });
                });
            }
            
            if (!empty($filters['city_id'])) {
                $query->whereHas('addresses', function($q) use ($filters) {
                    $q->where('city_id', $filters['city_id']);
                });
            }
            
            // Handle is_verified filter using account_status
            if (isset($filters['is_verified']) && $filters['is_verified'] !== '') {
                $query->whereHas('user', function($q) use ($filters) {
                    if ($filters['is_verified']) {
                        $q->where('account_status', AccountStatus::VERIFIED->value);
                    } else {
                        $q->where('account_status', '!=', AccountStatus::VERIFIED->value);
                    }
                });
            }
            
            // Sort options
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortDir = $filters['sort_dir'] ?? 'desc';
            $query->orderBy($sortBy, $sortDir);
            
            // Pagination
            $perPage = $filters['per_page'] ?? 10;
            $factories = $query->paginate($perPage);
            
            return ResponseHelper::success('messages.factories_fetched_successfully', ['factories' => $factories]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.factories_fetch_failed',
                null,
                ['error_type' => 'factories_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Get factory details with all related data.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryDetails(int $factoryId): JsonResponse
    {
        try {
            $factory = Factory::with([
                'user', 
                'addresses.city',
                'employees' => function($query) {
                    $query->where('is_admin', false);
                }
            ])->find($factoryId);
            
            if (!$factory) {
                return ResponseHelper::error(
                    'messages.factory_not_found',
                    null,
                    ['error_type' => 'factory_not_found']
                );
            }
            
            // Get commercial records
            $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
                ->where('file_type', 'commercial_record')
                ->get();
            
            // Check verification status using account_status
            $isActivated = $factory->active_status;
            $isVerified = $factory->user->account_status === AccountStatus::VERIFIED->value;
            
            return ResponseHelper::success('messages.factory_details_fetched_successfully', [
                'factory' => $factory,
                'commercial_records' => $commercialRecords,
                'verification_status' => [
                    'is_activated' => $isActivated,
                    'is_verified' => $isVerified,
                    'has_commercial_records' => $commercialRecords->isNotEmpty(),
                ],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.factory_details_fetch_failed',
                null,
                ['error_type' => 'factory_details_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Get factory employees.
     *
     * @param int $factoryId
     * @param array $filters
     * @return JsonResponse
     */
    public function getFactoryEmployees(int $factoryId, array $filters = []): JsonResponse
    {
        try {
            // Find factory
            $factory = Factory::find($factoryId);
            
            if (!$factory) {
                return ResponseHelper::error(
                    'messages.factory_not_found',
                    null,
                    ['error_type' => 'factory_not_found']
                );
            }
            
            // Build query
            $query = FactoryUser::where('factory_id', $factoryId)
                ->where('is_admin', false);
            
            // Apply filters using account_status
            if (isset($filters['is_active']) && $filters['is_active'] !== '') {
                if ($filters['is_active']) {
                    $query->whereIn('account_status', [
                        AccountStatus::ACTIVE->value,
                        AccountStatus::VERIFIED->value
                    ]);
                } else {
                    $query->whereNotIn('account_status', [
                        AccountStatus::ACTIVE->value,
                        AccountStatus::VERIFIED->value
                    ]);
                }
            }
            
            if (isset($filters['is_blocked']) && $filters['is_blocked'] !== '') {
                if ($filters['is_blocked'] === 'true') {
                    $query->where('account_status', AccountStatus::BLOCKED->value);
                } else {
                    $query->where('account_status', '!=', AccountStatus::BLOCKED->value);
                }
            }
            
            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('first_name', 'LIKE', "%{$search}%")
                      ->orWhere('last_name', 'LIKE', "%{$search}%")
                      ->orWhere('user_name', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            }
            
            // Sort options
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortDir = $filters['sort_dir'] ?? 'desc';
            $query->orderBy($sortBy, $sortDir);
            
            // Paginate
            $perPage = $filters['per_page'] ?? 10;
            $employees = $query->paginate($perPage);
            
            return ResponseHelper::success(
                'messages.factory_employees_fetched_successfully',
                [
                    'factory' => $factory,
                    'employees' => $employees,
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.factory_employees_fetch_failed',
                null,
                ['error_type' => 'factory_employees_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Update factory status.
     *
     * @param int $factoryId
     * @param bool $activeStatus
     * @param string|null $notes
     * @return JsonResponse
     */
    public function updateFactoryStatus(int $factoryId, bool $activeStatus, ?string $notes = null): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Find factory
            $factory = Factory::with(['user'])->find($factoryId);
            
            if (!$factory) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.factory_not_found',
                    null,
                    ['error_type' => 'factory_not_found']
                );
            }
            
            // Update status
            $factory->active_status = $activeStatus;
            $factory->save();
            
            // Log status change
            DB::table('factory_status_logs')->insert([
                'factory_id' => $factoryId,
                'status' => $activeStatus ? 'activated' : 'deactivated',
                'notes' => $notes,
                'admin_id' => auth()->id(), 
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // If deactivating, block all factory users using account_status
            if (!$activeStatus) {
                // Block factory admin
                $factory->user->account_status = AccountStatus::BLOCKED->value;
                $factory->user->block_reason = $notes ?? __('messages.factory_deactivated');
                $factory->user->save();
                
                // Revoke tokens
                $factory->user->tokens()->delete();
            } else {
                // Unblock factory admin if factory was previously deactivated
                $factory->user->account_status = AccountStatus::ACTIVE->value;
                $factory->user->block_reason = null;
                $factory->user->save();
            }
            
            // Create notification
            $notificationTitle = $activeStatus ? 
                __('messages.factory_activated_title') : 
                __('messages.factory_deactivated_title');
                
            $notificationBody = $activeStatus ? 
                __('messages.factory_activated_body') : 
                __('messages.factory_deactivated_body', ['reason' => $notes]);
                
            DB::table('notifications')->insert([
                'user_id' => $factory->user->id,
                'title' => $notificationTitle,
                'body' => $notificationBody,
                'type' => $activeStatus ? 'factory_activated' : 'factory_deactivated',
                'read' => false,
                'created_at' => now(),
            ]);
            
            DB::commit();
            
            return ResponseHelper::success(
                $activeStatus ? 
                    'messages.factory_activated_successfully' : 
                    'messages.factory_deactivated_successfully',
                ['factory' => $factory]
            );
        } catch (Exception $e) {
            DB::rollBack();
            return ResponseHelper::error(
                'messages.factory_status_update_failed',
                null,
                ['error_type' => 'factory_status_update_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Export factories data to CSV.
     *
     * @param array $filters
     * @return JsonResponse
     */
    public function exportFactoriesData(array $filters = []): JsonResponse
    {
        try {
            // Build query with filters
            $query = Factory::with(['user', 'addresses.city']);
            
            if (isset($filters['active_status']) && $filters['active_status'] !== '') {
                $query->where('active_status', $filters['active_status']);
            }
            
            // Handle is_verified filter using account_status
            if (isset($filters['is_verified']) && $filters['is_verified'] !== '') {
                $query->whereHas('user', function($q) use ($filters) {
                    if ($filters['is_verified']) {
                        $q->where('account_status', AccountStatus::VERIFIED->value);
                    } else {
                        $q->where('account_status', '!=', AccountStatus::VERIFIED->value);
                    }
                });
            }
            
            // Other filters...
            
            // Get factories
            $factories = $query->get();
            
            // Create CSV file
            $fileName = 'factories_export_' . now()->format('Y-m-d_H-i-s') . '.csv';
            $tempDir = storage_path('app/temp');
            
            // Ensure directory exists
            if (!file_exists($tempDir)) {
                if (!mkdir($tempDir, 0755, true)) {
                    return ResponseHelper::error(
                        'messages.directory_creation_failed',
                        null,
                        ['error_type' => 'directory_creation_failed']
                    );
                }
            }
            
            $filePath = $tempDir . '/' . $fileName;
            $file = fopen($filePath, 'w');
            
            if (!$file) {
                return ResponseHelper::error(
                    'messages.file_creation_failed',
                    null,
                    ['error_type' => 'file_creation_failed']
                );
            }
            
            // CSV Headers
            fputcsv($file, [
                'ID',
                'Factory Name',
                'Owner Name',
                'Username',
                'Email',
                'Phone',
                'Status',
                'Verified',
                'Registration Date',
                'Address',
                'City'
            ]);
            
            // Add data rows
            foreach ($factories as $factory) {
                $mainAddress = $factory->addresses->where('is_main', true)->first();
                $city = $mainAddress && $mainAddress->city ? $mainAddress->city->name_en : '';
                $address = $mainAddress ? $mainAddress->address : '';
                
                $isVerified = $factory->user->account_status === AccountStatus::VERIFIED->value;
                
                fputcsv($file, [
                    $factory->id,
                    $factory->factory_name,
                    $factory->user->first_name . ' ' . $factory->user->last_name,
                    $factory->user->user_name,
                    $factory->user->email,
                    $factory->user->phone,
                    $factory->active_status ? 'Active' : 'Inactive',
                    $isVerified ? 'Yes' : 'No',
                    $factory->registration_date->format('Y-m-d'),
                    $address,
                    $city
                ]);
            }
            
            fclose($file);
            
            return ResponseHelper::success(
                'messages.factories_exported_successfully',
                [
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.factories_export_failed',
                null,
                ['error_type' => 'factories_export_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get factory statistics.
     *
     * @param string $period
     * @return JsonResponse
     */
    public function getFactoryStatistics(string $period = 'month'): JsonResponse
    {
        try {
            $now = Carbon::now();
            
            // Determine start date based on period
            switch ($period) {
                case 'day':
                    $startDate = $now->copy()->startOfDay();
                    $groupFormat = 'H';
                    break;
                case 'week':
                    $startDate = $now->copy()->startOfWeek();
                    $groupFormat = 'Y-m-d';
                    break;
                case 'year':
                    $startDate = $now->copy()->startOfYear();
                    $groupFormat = 'Y-m';
                    break;
                case 'month':
                default:
                    $startDate = $now->copy()->startOfMonth();
                    $groupFormat = 'Y-m-d';
            }
            
            // Registrations over time
            $registrations = DB::table('factories')
                ->select(
                    DB::raw("DATE_FORMAT(registration_date, '%{$groupFormat}') as date"),
                    DB::raw('COUNT(*) as count')
                )
                ->where('registration_date', '>=', $startDate)
                ->groupBy('date')
                ->orderBy('date')
                ->get();
            
            // Verifications over time
            $verifications = DB::table('verification_requests')
                ->select(
                    DB::raw("DATE_FORMAT(processed_at, '%{$groupFormat}') as date"),
                    DB::raw('COUNT(CASE WHEN status = "approved" THEN 1 END) as approved'),
                    DB::raw('COUNT(CASE WHEN status = "rejected" THEN 1 END) as rejected')
                )
                ->where('processed_at', '>=', $startDate)
                ->groupBy('date')
                ->orderBy('date')
                ->get();
            
            // General stats
            $totalFactories = Factory::count();
            $activeFactories = Factory::where('active_status', true)->count();
            
            // Count verified factories using account_status
            $verifiedFactories = Factory::whereHas('user', function($query) {
                $query->where('account_status', AccountStatus::VERIFIED->value);
            })->count();
            
            $pendingVerification = DB::table('verification_requests')
                ->where('status', 'pending')
                ->count();
            
            // City distribution
            $citiesDistribution = DB::table('factory_addresses')
                ->join('cities', 'factory_addresses.city_id', '=', 'cities.id')
                ->select('cities.name_en', 'cities.name_ar', DB::raw('COUNT(*) as count'))
                ->groupBy('cities.id', 'cities.name_en', 'cities.name_ar')
                ->orderByDesc('count')
                ->limit(10)
                ->get();
            
            return ResponseHelper::success(
                'messages.factory_statistics_fetched_successfully',
                [
                    'statistics' => [
                        'registrations' => $registrations,
                        'verifications' => $verifications,
                        'totals' => [
                            'total_factories' => $totalFactories,
                            'active_factories' => $activeFactories,
                            'verified_factories' => $verifiedFactories,
                            'pending_verification' => $pendingVerification,
                        ],
                        'cities_distribution' => $citiesDistribution,
                        'period_info' => [
                            'period' => $period,
                            'start_date' => $startDate->format('Y-m-d'),
                            'end_date' => $now->format('Y-m-d')
                        ]
                    ],
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.factory_statistics_fetch_failed',
                null,
                ['error_type' => 'factory_statistics_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    /**
     * Get factory notifications.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryNotifications(int $factoryId): JsonResponse
    {
        try {
            // Find factory
            $factory = Factory::with(['user'])->find($factoryId);
            
            if (!$factory) {
                return ResponseHelper::error(
                    'messages.factory_not_found',
                    null,
                    ['error_type' => 'factory_not_found']
                );
            }
            
            // Get notifications
            $notifications = DB::table('notifications')
                ->where('user_id', $factory->user->id)
                ->orderBy('created_at', 'desc')
                ->get();
                
            return ResponseHelper::success(
                'messages.notifications_fetched_successfully',
                [
                    'factory' => $factory,
                    'notifications' => $notifications,
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.notifications_fetch_failed',
                null,
                ['error_type' => 'notifications_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Send notification to factory.
     *
     * @param int $factoryId
     * @param string $title
     * @param string $message
     * @param string $type
     * @return JsonResponse
     */
    public function sendFactoryNotification(int $factoryId, string $title, string $message, string $type = 'admin_message'): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Find factory
            $factory = Factory::with(['user'])->find($factoryId);
            
            if (!$factory) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.factory_not_found',
                    null,
                    ['error_type' => 'factory_not_found']
                );
            }
            
            // Create notification
            $notificationId = DB::table('notifications')->insertGetId([
                'user_id' => $factory->user->id,
                'title' => $title,
                'body' => $message,
                'type' => $type,
                'read' => false,
                'created_at' => now(),
            ]);
            
            // Get created notification
            $notification = DB::table('notifications')->find($notificationId);
            
            DB::commit();
            
            return ResponseHelper::success(
                'messages.notification_sent_successfully',
                [
                    'factory' => $factory,
                    'notification' => $notification
                ]
            );
        } catch (Exception $e) {
            DB::rollBack();
            return ResponseHelper::error(
                'messages.notification_send_failed',
                null,
                ['error_type' => 'notification_send_failed', 'error' => $e->getMessage()]
            );
        }
    }
    

    
    /**
     * Send notification to employee.
     *
     * @param int $userId
     * @param string $title
     * @param string $message
     * @param string $type
     * @return JsonResponse
     */
    public function sendEmployeeNotification(int $userId, string $title, string $message, string $type = 'admin_message'): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Find user
            $user = FactoryUser::find($userId);
            
            if (!$user) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.user_not_found',
                    null,
                    ['error_type' => 'user_not_found']
                );
            }
            
            // Create notification
            $notificationId = DB::table('notifications')->insertGetId([
                'user_id' => $user->id,
                'title' => $title,
                'body' => $message,
                'type' => $type,
                'read' => false,
                'created_at' => now(),
            ]);
            
            // Get created notification
            $notification = DB::table('notifications')->find($notificationId);
            
            DB::commit();
            
            return ResponseHelper::success(
                'messages.notification_sent_successfully',
                [
                    'user' => $user,
                    'notification' => $notification
                ]
            );
        } catch (Exception $e) {
            DB::rollBack();
            return ResponseHelper::error(
                'messages.notification_send_failed',
                null,
                ['error_type' => 'notification_send_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get factory addresses.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryAddresses(int $factoryId): JsonResponse
    {
        try {
            // Find factory
            $factory = Factory::find($factoryId);
            
            if (!$factory) {
                return ResponseHelper::error(
                    'messages.factory_not_found',
                    null,
                    ['error_type' => 'factory_not_found']
                );
            }
            
            // Get addresses
            $addresses = FactoryAddress::with(['city'])
                ->where('factory_id', $factoryId)
                ->get();
                
            return ResponseHelper::success(
                'messages.factory_addresses_fetched_successfully',
                [
                    'factory' => $factory,
                    'addresses' => $addresses,
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.factory_addresses_fetch_failed',
                null,
                ['error_type' => 'factory_addresses_fetch_failed', 'error' => $e->getMessage()]
            );
        }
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
        
        // Get pending verification requests - use AccountStatus::PENDING
        $factories = Factory::with(['user'])
            ->whereHas('user', function($query) {
                $query->where('account_status', AccountStatus::PENDING->value);
            })
            ->paginate($perPage);
            
        // Manually load the commercial records for each factory user
        foreach ($factories as $factory) {
            if ($factory->user) {
                $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
                    ->where('file_type', FileType::Commercial_Register->value)
                    ->orderBy('created_at', 'desc')
                    ->get();
                    
                // Manually attach the commercial records to each factory
                $factory->commercial_records = $commercialRecords;
                
                // Get latest verification request
                $factory->verification_request = DB::table('verification_requests')
                    ->where('factory_id', $factory->id)
                    ->orderBy('created_at', 'desc')
                    ->first();
            }
        }
        
        return ResponseHelper::success('messages.pending_verifications_fetched', [
            'factories' => $factories,
            'pagination' => [
                'total' => $factories->total(),
                'per_page' => $factories->perPage(),
                'current_page' => $factories->currentPage(),
                'last_page' => $factories->lastPage()
            ]
        ]);
            
    } catch (Exception $e) {
        // Log the error
        Log::error('Error fetching pending verifications: ' . $e->getMessage());
        
        // Return error response
        return ResponseHelper::error(
            'messages.pending_verifications_fetch_failed', 
            null,
            ['error_type' => 'pending_verifications_fetch_failed', 'error' => $e->getMessage()]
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
        // Find factory
        $factory = Factory::with(['user'])->find($factoryId);
        
        if (!$factory) {
            return ResponseHelper::error(
                'messages.factory_not_found',
                null,
                ['error_type' => 'factory_not_found']
            );
        }
        
        // Get rejection history
        $rejections = DB::table('factory_rejections')
            ->where('factory_id', $factoryId)
            ->orderBy('rejected_at', 'desc')
            ->get();
        
        // Prepare user status information using AccountStatus enum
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
            
        return ResponseHelper::success(
            'messages.rejection_history_fetched_successfully',
            [
                'factory' => $factory,
                'rejections' => $rejections,
                'user_status' => $userStatus
            ]
        );
    } catch (Exception $e) {
        return ResponseHelper::error(
            'messages.rejection_history_fetch_failed',
            null,
            ['error_type' => 'rejection_history_fetch_failed', 'error' => $e->getMessage()]
        );
    }
}

/**
 * Get factory commercial records.
 *
 * @param int $factoryId
 * @return JsonResponse
 */
public function getFactoryCommercialRecords(int $factoryId): JsonResponse
{
    try {
        // Find factory
        $factory = Factory::with(['user'])->find($factoryId);
        
        if (!$factory) {
            return ResponseHelper::error(
                'messages.factory_not_found',
                null,
                ['error_type' => 'factory_not_found']
            );
        }
        
        // Get commercial records
        $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
            ->where('file_type', FileType::Commercial_Register->value)
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Get verification status data
        $verificationStatus = [
            'account_status' => $factory->user->account_status,
            'account_status_label' => AccountStatus::tryFrom($factory->user->account_status)?->label() ?? 'Unknown',
            'is_verified' => $factory->user->account_status === AccountStatus::VERIFIED->value,
            'is_pending' => $factory->user->account_status === AccountStatus::PENDING->value,
            'factory_active' => $factory->active_status,
        ];
            
        return ResponseHelper::success(
            'messages.commercial_records_fetched_successfully',
            [
                'factory' => $factory,
                'commercial_records' => $commercialRecords,
                'verification_status' => $verificationStatus
            ]
        );
    } catch (Exception $e) {
        return ResponseHelper::error(
            'messages.commercial_records_fetch_failed',
            null,
            ['error_type' => 'commercial_records_fetch_failed', 'error' => $e->getMessage()]
        );
    }
}

      /**
     * Get a document for viewing.
     *
     * @param int $fileId
     * @return array
     */
    public function getDocumentForView(int $fileId): array
    {
        try {
            // Find the file
            $file = FactoryFile::findOrFail($fileId);
            
            // Log file details for debugging
            Log::info("Attempting to view document", [
                'file_id' => $fileId,
                'file_path' => $file->file_path,
                'full_storage_path' => storage_path('app/' . $file->file_path)
            ]);
            
            // Try different approaches to locate the file
            $filePath = null;
            $fileExists = false;
            
            // Check if file exists in default storage
            if (Storage::exists($file->file_path)) {
                $filePath = storage_path('app/' . $file->file_path);
                $fileExists = true;
                Log::info("File found in default storage");
            } 
            // Try with public disk
            else if (Storage::disk('public')->exists($file->file_path)) {
                $filePath = storage_path('app/public/' . $file->file_path);
                $fileExists = true;
                Log::info("File found in public disk");
            }
            // Try removing 'public/' prefix if it exists
            else if (str_starts_with($file->file_path, 'public/') && 
                     Storage::exists(substr($file->file_path, 7))) {
                $filePath = storage_path('app/' . substr($file->file_path, 7));
                $fileExists = true;
                Log::info("File found by removing public/ prefix");
            }
            // Try with 'storage/' prefix if not already present
            else if (!str_starts_with($file->file_path, 'storage/') && 
                     Storage::exists('storage/' . $file->file_path)) {
                $filePath = storage_path('app/storage/' . $file->file_path);
                $fileExists = true;
                Log::info("File found with storage/ prefix");
            }
            // Try public path directly if path starts with '/'
            else if (str_starts_with($file->file_path, '/') && 
                     file_exists(public_path(substr($file->file_path, 1)))) {
                $filePath = public_path(substr($file->file_path, 1));
                $fileExists = true;
                Log::info("File found using public_path");
            }
            // Check if file exists directly in public path
            else if (file_exists(public_path($file->file_path))) {
                $filePath = public_path($file->file_path);
                $fileExists = true;
                Log::info("File found directly in public path");
            }
            
            if (!$fileExists) {
                Log::warning("File not found in any location: {$file->file_path}");
                
                return [
                    'success' => false,
                    'message' => 'messages.file_not_found',
                    'error_type' => 'file_not_found',
                    'file_path' => $file->file_path,
                    'file_url' => $file->file_url ?? null
                ];
            }
            
            Log::info("File found at: {$filePath}");
            
            return [
                'success' => true,
                'file_path' => $filePath,
                'content_type' => $this->getContentTypeByExtension(pathinfo($file->file_path, PATHINFO_EXTENSION))
            ];
        } catch (Exception $e) {
            Log::error("Error finding document for view: " . $e->getMessage(), [
                'file_id' => $fileId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.document_view_failed',
                'error_type' => 'document_view_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get a document for download.
     *
     * @param int $fileId
     * @return array
     */
    public function getDocumentForDownload(int $fileId): array
    {
        try {
            // Find the file
            $file = FactoryFile::findOrFail($fileId);
            
            // Log file details for debugging
            Log::info("Attempting to download document", [
                'file_id' => $fileId,
                'file_path' => $file->file_path,
                'full_storage_path' => storage_path('app/' . $file->file_path)
            ]);
            
            // Try different approaches to locate the file
            $filePath = null;
            $fileExists = false;
            
            // Check if file exists in default storage
            if (Storage::exists($file->file_path)) {
                $filePath = storage_path('app/' . $file->file_path);
                $fileExists = true;
                Log::info("File found in default storage");
            } 
            // Try with public disk
            else if (Storage::disk('public')->exists($file->file_path)) {
                $filePath = storage_path('app/public/' . $file->file_path);
                $fileExists = true;
                Log::info("File found in public disk");
            }
            // Try removing 'public/' prefix if it exists
            else if (str_starts_with($file->file_path, 'public/') && 
                     Storage::exists(substr($file->file_path, 7))) {
                $filePath = storage_path('app/' . substr($file->file_path, 7));
                $fileExists = true;
                Log::info("File found by removing public/ prefix");
            }
            // Try with 'storage/' prefix if not already present
            else if (!str_starts_with($file->file_path, 'storage/') && 
                     Storage::exists('storage/' . $file->file_path)) {
                $filePath = storage_path('app/storage/' . $file->file_path);
                $fileExists = true;
                Log::info("File found with storage/ prefix");
            }
            // Try public path directly if path starts with '/'
            else if (str_starts_with($file->file_path, '/') && 
                     file_exists(public_path(substr($file->file_path, 1)))) {
                $filePath = public_path(substr($file->file_path, 1));
                $fileExists = true;
                Log::info("File found using public_path");
            }
            // Check if file exists directly in public path
            else if (file_exists(public_path($file->file_path))) {
                $filePath = public_path($file->file_path);
                $fileExists = true;
                Log::info("File found directly in public path");
            }
            
            if (!$fileExists) {
                Log::warning("File not found in any location: {$file->file_path}");
                
                return [
                    'success' => false,
                    'message' => 'messages.file_not_found',
                    'error_type' => 'file_not_found',
                    'file_path' => $file->file_path,
                    'file_url' => $file->file_url ?? null
                ];
            }
            
            Log::info("File found at: {$filePath}");
            
            // Get original filename or create one based on file type and extension
            $extension = pathinfo($file->file_path, PATHINFO_EXTENSION);
            $fileTypeLabel = $file->file_type_label ?? 'document';
            $filename = str_slug($fileTypeLabel) . '_' . $file->id . '.' . $extension;
            
            return [
                'success' => true,
                'file_path' => $filePath,
                'filename' => $filename,
                'content_type' => $this->getContentTypeByExtension($extension)
            ];
        } catch (Exception $e) {
            Log::error("Error finding document for download: " . $e->getMessage(), [
                'file_id' => $fileId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.document_download_failed',
                'error_type' => 'document_download_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get content type based on file extension.
     *
     * @param string $extension
     * @return string
     */
    private function getContentTypeByExtension(string $extension): string
    {
        $contentTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt' => 'text/plain',
        ];
        
        $extension = strtolower($extension);
        return $contentTypes[$extension] ?? 'application/octet-stream';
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
        $page = $options['page'] ?? 1;
        
        // Get pending verification requests that are updates (is_update = true)
        $verificationRequests = DB::table('verification_requests')
            ->where('status', 'pending')
            ->where('is_update', true)
            ->orderBy('submitted_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
        
        // Get factory IDs from the verification requests
        $factoryIds = $verificationRequests->pluck('factory_id')->toArray();
        
        // Get factories with their admin users and latest commercial records
        $factories = Factory::with(['user'])
            ->whereIn('id', $factoryIds)
            ->get();
        
        // Load commercial records for each factory user
        foreach ($factories as $factory) {
            if ($factory->user) {
                $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
                    ->where('file_type', FileType::Commercial_Register->value)
                    ->orderBy('created_at', 'desc')
                    ->get();
                    
                // Manually attach the commercial records to each factory
                $factory->commercial_records = $commercialRecords;
                
                // Find the corresponding verification request
                $factory->verification_request = $verificationRequests->firstWhere('factory_id', $factory->id);
            }
        }
        
        return ResponseHelper::success('messages.pending_commercial_record_updates_fetched', [
            'factories' => $factories,
            'pagination' => [
                'total' => $verificationRequests->total(),
                'per_page' => $verificationRequests->perPage(),
                'current_page' => $verificationRequests->currentPage(),
                'last_page' => $verificationRequests->lastPage()
            ]
        ]);
            
    } catch (Exception $e) {
        // Log the error
        Log::error('Error fetching pending commercial record updates: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
        
        // Return error response
        return ResponseHelper::error(
            'messages.pending_commercial_record_updates_fetch_failed', 
            null,
            ['error_type' => 'pending_commercial_record_updates_fetch_failed', 'error' => $e->getMessage()]
        );
    }
}

  /**
     * Send verification notification to factory admin
     *
     * @param FactoryUser $admin
     * @param bool $isUpdate
     * @return void
     */
/**
 * Send verification notification to factory admin
 *
 * @param FactoryUser $admin
 * @param bool $isUpdate
 * @return void
 */
private function sendVerificationNotification(FactoryUser $admin, bool $isUpdate = false): void
{
    try {
        // Check if the admin has an email
        if (empty($admin->email)) {
            Log::warning("Cannot send verification notification - admin user ID {$admin->id} has no email");
            return;
        }
        
        // Create notification title and body based on whether it's an update or new verification
        $title = $isUpdate ? 
            __('messages.commercial_record_update_approved_title') : 
            __('messages.factory_verified_title');
            
        $body = $isUpdate ? 
            __('messages.commercial_record_update_approved_body') : 
            __('messages.factory_verified_body');
        
        // Create in-app notification
        DB::table('notifications')->insert([
            'user_id' => $admin->id,
            'type' => $isUpdate ? 'commercial_record_update_approved' : 'factory_verified',
            'title' => $title,
            'body' => $body,
            'data' => json_encode([
                'factory_id' => $admin->factory->id,
                'factory_name' => $admin->factory->factory_name,
                'verified_at' => now()->toDateTimeString(),
                'is_update' => $isUpdate,
                'account_status' => AccountStatus::VERIFIED->value,
                'account_status_label' => AccountStatus::VERIFIED->label()
            ]),
            'read' => false,
            'created_at' => now(),
        ]);
        
        $actionType = $isUpdate ? 'commercial record update' : 'verification';
        Log::info("{$actionType} approval notification sent to factory admin {$admin->id} for factory {$admin->factory->id}");
    } catch (Exception $e) {
        Log::error("Failed to send verification notification to factory admin {$admin->id}: " . $e->getMessage());
    }
}

/**
 * Send rejection notification to factory admin
 *
 * @param FactoryUser $admin
 * @param string|null $notes
 * @param bool $isUpdate
 * @return void
 */
private function sendRejectionNotification(FactoryUser $admin, ?string $notes = null, bool $isUpdate = false): void
{
    try {
        // Check if the admin has an email
        if (empty($admin->email)) {
            Log::warning("Cannot send rejection notification - admin user ID {$admin->id} has no email");
            return;
        }
        
        // Create notification title and body based on whether it's an update or new verification
        $title = $isUpdate ? 
            __('messages.commercial_record_update_rejected_title') : 
            __('messages.factory_rejected_title');
            
        $body = $notes ?? ($isUpdate ? 
            __('messages.commercial_record_update_rejected_body') : 
            __('messages.factory_rejected_body'));
        
        // Create in-app notification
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