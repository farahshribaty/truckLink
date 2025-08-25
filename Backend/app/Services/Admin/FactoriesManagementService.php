<?php

namespace App\Services\Admin;

use App\Models\Factory;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Models\FactoryAddress;
use App\Services\Factory\FactoryAuthService;
use App\Filters\FactoryFilter;
use App\Filters\EmployeeFilter;
use App\Filters\NotificationFilter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Exception;
use App\Enums\AccountStatus;
use Illuminate\Support\Str;
use App\Enums\FileType;
use App\Filters\FactoryShipmentRequestFilter;
use App\Filters\ShipmentRequestFilter;
use App\Models\Shipment;
use App\Models\ShipmentRequest;
use App\Notifications\Auth\AccountStatusChangedNotification;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class FactoriesManagementService
{
    public function __construct(private FactoryAuthService $factoryAuthService)
    {
    }

    public function blockFactoryUser(int $userId, ?string $reason = null): array
    {
        try {
            DB::beginTransaction();
            
            $user = FactoryUser::find($userId);
            
            if (!$user) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.user_not_found',
                    'error_type' => 'user_not_found'
                ];
            }
            
            $user->account_status = AccountStatus::BLOCKED->value;
            $user->block_reason = $reason;
            $user->save();
            
            $user->tokens()->delete();
            
            Log::info("User ID {$userId} blocked by admin. Reason: " . ($reason ?? 'Not provided'));
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.user_blocked_success',
                'data' => ['user' => $user]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.user_block_failed',
                'error_type' => 'user_block_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    public function unblockFactoryUser(int $userId): array
    {
        try {
            DB::beginTransaction();
            
            $user = FactoryUser::find($userId);
            
            if (!$user) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.user_not_found',
                    'error_type' => 'user_not_found'
                ];
            }
            
            $user->account_status = AccountStatus::ACTIVE->value;
            $user->block_reason = null;
            $user->save();
            
            Log::info("User ID {$userId} unblocked by admin.");
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.user_unblocked_success',
                'data' => ['user' => $user]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.user_unblock_failed',
                'error_type' => 'user_unblock_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    public function getAllFactories(FactoryFilter $filter)
    {
        $factories = Factory::with([
            'user.files',
            'mainAddress.city'
        ])->withCount(['shipments', 'shipmentRequests']);
        return $filter->apply($factories)->paginate($filter->perPage());
    }

    /**
     * Get all factories with all user files (no file type filter), filterable and paginated.
     */
    public function getAllFactoriesNoFileFilter(FactoryFilter $filter)
    {
        $factories = Factory::with([
            'user.files',
            'mainAddress.city'
        ])->withCount(['shipments', 'shipmentRequests']);
        return $filter->apply($factories)->paginate($filter->perPage());
    }

    public function getFactoryDetails(int $factoryId)
    {
        $factory = Factory::with([
            'user' => fn($q) => $q->with([
                'files' => fn($q) => $q->where('file_type', FileType::Commercial_Register->value),
            ]),
            'mainAddress.city',
            'addresses.city',
            'employees' => fn($q) => $q->where('is_admin', false),
        ])
        ->withCount(['shipments as orders_number', 'shipmentRequests as requests_number'])
        ->find($factoryId);
    
        if (!$factory) {
            throw new ModelNotFoundException(__('messages.factory_not_found'));
        }
    
        $user = optional($factory->user);
    
        $user->loadMissing([
            'factory',
            'addresses.city',
            'commercialRecords',
            'employees' => fn($q) => $q->where('is_admin', false),
        ]);
    
        $user->setRelation('mainAddress', $factory->mainAddress);
        $user->factory->setRelation('orders_number', $factory->orders_number);
        $user->factory->setRelation('requests_number', $factory->requests_number);
    
        return $user;
    }

    public function allShipmentRequests(int $factoryId , FactoryShipmentRequestFilter $filter)
    {
        $shipmentRequsts = ShipmentRequest::where('factory_id', $factoryId);
        return $filter->apply($shipmentRequsts)->paginate($filter->perPage());
    }
    
    public function allShipments(int $factoryId)
    {
        return Shipment::whereHas('shipmentRequest', function ($query) use ($factoryId) {
            $query->where('factory_id', $factoryId);
        })->get();
    }
    
    public function getFactoryEmployees(int $factoryId, EmployeeFilter $filter)
    {
        try {
            $factory = Factory::find($factoryId);
            
            if (!$factory) {
                throw new Exception('messages.factory_not_found');
            }
            
            $query = FactoryUser::where('factory_id', $factoryId)
                ->where('is_admin', false);
            
            $employees = $filter->apply($query)->paginate($filter->perPage());
            
            return [
                'factory' => $factory,
                'employees' => $employees,
            ];
        } catch (Exception $e) {
            throw new Exception('messages.factory_employees_fetch_failed: ' . $e->getMessage());
        }
    }

    /**
     * Update factory status (activate/deactivate).
     *
     * @param int $factoryId
     * @param bool $activeStatus
     * @param string|null $notes
     * @return array
     */
    public function updateFactoryStatus(int $factoryId, bool $activeStatus, ?string $notes = null): array
    {
        try {
            DB::beginTransaction();
            
            $factory = Factory::with(['user'])->find($factoryId);
            
            if (!$factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.factory_not_found',
                    'error_type' => 'factory_not_found'
                ];
            }
            
            $factory->active_status = $activeStatus;
            $factory->save();
            
            DB::table('factory_status_logs')->insert([
                'factory_id' => $factoryId,
                'status' => $activeStatus ? 'activated' : 'deactivated',
                'notes' => $notes,
                'admin_id' => auth()->id(), 
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            if (!$activeStatus) {
                $factory->user->account_status = AccountStatus::BLOCKED->value;
                $factory->user->block_reason = $notes ?? __('messages.factory_deactivated');
                $factory->user->save();
                
                $factory->user->tokens()->delete();
            } else {
                $factory->user->account_status = AccountStatus::ACTIVE->value;
                $factory->user->block_reason = null;
                $factory->user->save();
            }
            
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
            
            return [
                'success' => true,
                'message' => $activeStatus ? 
                    'messages.factory_activated_successfully' : 
                    'messages.factory_deactivated_successfully',
                'data' => ['factory' => $factory]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.factory_status_update_failed',
                'error_type' => 'factory_status_update_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Export factories data to CSV.
     *
     * @param FactoryFilter $filter
     * @return array
     */
    public function exportFactoriesData(FactoryFilter $filter): array
    {
        try {
            $query = Factory::with(['user', 'addresses.city']);
            $factories = $filter->apply($query)->get();
            
            $fileName = 'factories_export_' . now()->format('Y-m-d_H-i-s') . '.csv';
            $tempDir = storage_path('app/temp');
            
            if (!file_exists($tempDir)) {
                if (!mkdir($tempDir, 0755, true)) {
                    return [
                        'success' => false,
                        'message' => 'messages.directory_creation_failed',
                        'error_type' => 'directory_creation_failed'
                    ];
                }
            }
            
            $filePath = $tempDir . '/' . $fileName;
            $file = fopen($filePath, 'w');
            
            if (!$file) {
                return [
                    'success' => false,
                    'message' => 'messages.file_creation_failed',
                    'error_type' => 'file_creation_failed'
                ];
            }
            
            fputcsv($file, [
                'ID', 'Factory Name', 'Owner Name', 'Username', 'Email', 'Phone',
                'Status', 'Verified', 'Registration Date', 'Address', 'City'
            ]);
            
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
            
            return [
                'success' => true,
                'message' => 'messages.factories_exported_successfully',
                'data' => [
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'messages.factories_export_failed',
                'error_type' => 'factories_export_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get factory statistics.
     *
     * @param string $period
     * @return array
     */
    public function getFactoryStatistics(string $period = 'month'): array
    {
        try {
            $now = Carbon::now();
            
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
            
            $registrations = DB::table('factories')
                ->select(
                    DB::raw("DATE_FORMAT(registration_date, '%{$groupFormat}') as date"),
                    DB::raw('COUNT(*) as count')
                )
                ->where('registration_date', '>=', $startDate)
                ->groupBy('date')
                ->orderBy('date')
                ->get();
            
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
            
            $totalFactories = Factory::count();
            $activeFactories = Factory::where('active_status', true)->count();
            
            $verifiedFactories = Factory::whereHas('user', function($query) {
                $query->where('account_status', AccountStatus::VERIFIED->value);
            })->count();
            
            $pendingVerification = DB::table('verification_requests')
                ->where('status', 'pending')
                ->count();
            
            $citiesDistribution = DB::table('factory_addresses')
                ->join('cities', 'factory_addresses.city_id', '=', 'cities.id')
                ->select('cities.name_en', 'cities.name_ar', DB::raw('COUNT(*) as count'))
                ->groupBy('cities.id', 'cities.name_en', 'cities.name_ar')
                ->orderByDesc('count')
                ->limit(10)
                ->get();
            
            return [
                'success' => true,
                'message' => 'messages.factory_statistics_fetched_successfully',
                'data' => [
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

    /**
     * Get factory notifications.
     *
     * @param int $factoryId
     * @param NotificationFilter $filter
     * @return array
     * @throws Exception
     */
    public function getFactoryNotifications(int $factoryId, NotificationFilter $filter)
    {
        try {
            $factory = Factory::with(['user'])->find($factoryId);
            
            if (!$factory) {
                throw new Exception('messages.factory_not_found');
            }
            
            $query = DB::table('notifications')
                ->where('user_id', $factory->user->id);
                
            $notifications = $filter->apply($query)->paginate($filter->perPage());
                
            return [
                'factory' => $factory,
                'notifications' => $notifications,
            ];
        } catch (Exception $e) {
            throw new Exception('messages.notifications_fetch_failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Send notification to factory.
     *
     * @param int $factoryId
     * @param string $title
     * @param string $message
     * @param string $type
     * @return array
     */
    public function sendFactoryNotification(int $factoryId, string $title, string $message, string $type = 'admin_message'): array
    {
        try {
            DB::beginTransaction();
            
            $factory = Factory::with(['user'])->find($factoryId);
            
            if (!$factory) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.factory_not_found',
                    'error_type' => 'factory_not_found'
                ];
            }
            
            $notificationId = DB::table('notifications')->insertGetId([
                'user_id' => $factory->user->id,
                'title' => $title,
                'body' => $message,
                'type' => $type,
                'read' => false,
                'created_at' => now(),
            ]);
            
            $notification = DB::table('notifications')->find($notificationId);
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.notification_sent_successfully',
                'data' => [
                    'factory' => $factory,
                    'notification' => $notification
                ]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.notification_send_failed',
                'error_type' => 'notification_send_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send notification to employee.
     *
     * @param int $userId
     * @param string $title
     * @param string $message
     * @param string $type
     * @return array
     */
    public function sendEmployeeNotification(int $userId, string $title, string $message, string $type = 'admin_message'): array
    {
        try {
            DB::beginTransaction();
            
            $user = FactoryUser::find($userId);
            
            if (!$user) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.user_not_found',
                    'error_type' => 'user_not_found'
                ];
            }
            
            $notificationId = DB::table('notifications')->insertGetId([
                'user_id' => $user->id,
                'title' => $title,
                'body' => $message,
                'type' => $type,
                'read' => false,
                'created_at' => now(),
            ]);
            
            $notification = DB::table('notifications')->find($notificationId);
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.notification_sent_successfully',
                'data' => [
                    'user' => $user,
                    'notification' => $notification
                ]
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'messages.notification_send_failed',
                'error_type' => 'notification_send_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get factory addresses.
     *
     * @param int $factoryId
     * @return array
     */
    public function getFactoryAddresses(int $factoryId): array
    {
        try {
            $factory = Factory::find($factoryId);
            
            if (!$factory) {
                return [
                    'success' => false,
                    'message' => 'messages.factory_not_found',
                    'error_type' => 'factory_not_found'
                ];
            }
            
            $addresses = FactoryAddress::with(['city'])
                ->where('factory_id', $factoryId)
                ->get();
                
            return [
                'success' => true,
                'message' => 'messages.factory_addresses_fetched_successfully',
                'data' => [
                    'factory' => $factory,
                    'addresses' => $addresses,
                ]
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

    /**
     * Get document for viewing.
     *
     * @param int $fileId
     * @return array
     */
    public function getDocumentForView(int $fileId): array
    {
        try {
            $file = FactoryFile::findOrFail($fileId);
            
            Log::info("Attempting to view document", [
                'file_id' => $fileId,
                'file_path' => $file->file_path,
                'full_storage_path' => storage_path('app/' . $file->file_path)
            ]);
            
            // Find the correct disk where the file exists
            $disk = $this->findFileInDisks($file);
            
            if (!$disk) {
                Log::warning("File not found in any storage disk: {$file->file_path}");
                
                return [
                    'success' => false,
                    'message' => 'messages.file_not_found',
                    'error_type' => 'file_not_found',
                    'file_path' => $file->file_path,
                    'file_url' => $file->file_url ?? null
                ];
            }
            
            Log::info("File found in disk: {$disk}");
            
            // فك التشفير مثل طريقة المصنع
            $decrypted = \App\Traits\HasFiles::decryptFile($file->file_path, $disk);
            $extension = pathinfo($file->file_path, PATHINFO_EXTENSION);
            $tmpPath = sys_get_temp_dir() . '/admin_factory_file_' . $file->id . '_' . uniqid() . '.' . $extension;
            file_put_contents($tmpPath, $decrypted);
            
            Log::info("File decrypted and saved to temporary path: {$tmpPath}");
            
            return [
                'success' => true,
                'file_path' => $tmpPath,
                'content_type' => $this->getContentTypeByExtension($extension)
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
     * Get document for download.
     *
     * @param int $fileId
     * @return array
     */
    public function getDocumentForDownload(int $fileId): array
    {
        try {
            $file = FactoryFile::findOrFail($fileId);
            
            Log::info("Attempting to download document", [
                'file_id' => $fileId,
                'file_path' => $file->file_path,
                'full_storage_path' => storage_path('app/' . $file->file_path)
            ]);
            
            // Find the correct disk where the file exists
            $disk = $this->findFileInDisks($file);
            
            if (!$disk) {
                Log::warning("File not found in any storage disk: {$file->file_path}");
                
                return [
                    'success' => false,
                    'message' => 'messages.file_not_found',
                    'error_type' => 'file_not_found',
                    'file_path' => $file->file_path,
                    'file_url' => $file->file_url ?? null
                ];
            }
            
            Log::info("File found in disk: {$disk}");
            
            // فك التشفير مثل طريقة المصنع
            $decrypted = \App\Traits\HasFiles::decryptFile($file->file_path, $disk);
            $extension = pathinfo($file->file_path, PATHINFO_EXTENSION);
            $tmpPath = sys_get_temp_dir() . '/admin_factory_file_download_' . $file->id . '_' . uniqid() . '.' . $extension;
            file_put_contents($tmpPath, $decrypted);
            
            Log::info("File decrypted and saved to temporary path: {$tmpPath}");
            
            $fileTypeLabel = $file->file_type_label ?? 'document';
            $filename = Str::slug($fileTypeLabel) . '_' . $file->id . '.' . $extension;
            
            return [
                'success' => true,
                'file_path' => $tmpPath,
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
     * Determine the storage disk for a file.
     *
     * @param FactoryFile $file
     * @return string
     */
    private function determineDiskForFile(FactoryFile $file): string
    {
        // If path starts with 'public/', it's likely stored in the public disk
        if (str_starts_with($file->file_path, 'public/')) {
            return 'public';
        }
        
        // Check if file is a commercial record, which uses the public disk
        if ($file->isCommercialRegister()) {
            return 'public';
        }
        
        // Default to local disk for greater security
        return 'local';
    }

    /**
     * Check if file exists in any available disk and return the correct disk.
     *
     * @param FactoryFile $file
     * @return string|null
     */
    private function findFileInDisks(FactoryFile $file): ?string
    {
        // Try local disk first
        if (Storage::disk('local')->exists($file->file_path)) {
            return 'local';
        }
        
        // Try public disk
        if (Storage::disk('public')->exists($file->file_path)) {
            return 'public';
        }
        
        // Try default storage
        if (Storage::exists($file->file_path)) {
            return 'default';
        }
        
        return null;
    }

    /**
     * Get content type by file extension.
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

    public function changeAccountStatus(array $data)
    {
        $user = FactoryUser::findOrFail($data['user_id']);

        if ($data['type_id'] == 1) {
            $user->update([
                'previous_account_status' => $user->account_status,
                'account_status' => AccountStatus::BLOCKED->value, 
            ]);

        } elseif ($data['type_id'] == 2) {
            $duration = $data['duration'] ?? null;
            if (!$duration) {
                throw new Exception('Duration is required for temporary block.');
            }

            $user->update([
                'previous_account_status' => $user->account_status,
                'account_status' => AccountStatus::SUSPENDED->value,
                'blocked_until' => Carbon::now()->addDays((int)$duration),
            ]);

            $user->notify(new AccountStatusChangedNotification([
                'new_status' => 'Suspended',
                'message' => __('notifications.account_status_suspended', ['duration' => $duration])
            ]));
            
        }elseif ($data['type_id'] == 3) {
            $user->update([
                'previous_account_status' => $user->account_status,
                'account_status' => $user->previous_account_status,
                'blocked_until' => null,
            ]);

            $user->notify(new AccountStatusChangedNotification([
                'new_status' => 'Suspended',
                'message' => __('notifications.account_status_suspended', ['duration' => $duration])
            ]));
        }

        return $user;
    }
}