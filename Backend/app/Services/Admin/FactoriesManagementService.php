<?php
namespace App\Services\Admin;

use App\Models\Factory;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Models\FactoryAddress;
use App\Services\Factory\FactoryAuthService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Notifications\FactoryVerifiedNotification;
use Carbon\Carbon;

class FactoriesManagementService
{
    protected $factoryAuthService;

    /**
     * Create a new service instance.
     *
     * @param FactoryAuthService $factoryAuthService
     */
    public function __construct(FactoryAuthService $factoryAuthService)
    {
        $this->factoryAuthService = $factoryAuthService;
    }

    /**
     * Get message based on language.
     *
     * @param string $lang Language code (ar/en)
     * @param string $arMessage Arabic message
     * @param string $enMessage English message
     * @return string
     */
    private function getMessage(string $lang, string $arMessage, string $enMessage): string
    {
        return $lang === 'ar' ? $arMessage : $enMessage;
    }

    /**
     * Get all factories pending verification.
     *
     * @param array $options Pagination and filtering options
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function getPendingVerifications(array $options = [], string $lang = 'en'): array
    {
        $perPage = $options['per_page'] ?? 10;
        $page = $options['page'] ?? 1;
        
        // Get pending verification requests
        $factories = Factory::with(['user', 'addresses'])
            ->where('active_status', true)
            ->whereHas('user', function($query) {
                $query->where('is_verified', false);
            })
            ->paginate($perPage, ['*'], 'page', $page);
            
        return [
            'factories' => $factories,
            'total' => $factories->total(),
            'per_page' => $factories->perPage(),
            'current_page' => $factories->currentPage(),
            'last_page' => $factories->lastPage(),
            'message' => $this->getMessage($lang,
                'تم جلب طلبات التحقق بنجاح',
                'Verification requests fetched successfully'
            )
        ];
    }

    /**
     * Get all factories with filtering.
     *
     * @param array $filters Filter parameters
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function getAllFactories(array $filters = [], string $lang = 'en'): array
    {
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
        
        if (!empty($filters['is_verified'])) {
            $query->whereHas('user', function($q) use ($filters) {
                $q->where('is_verified', $filters['is_verified']);
            });
        }
        
        // Sort options
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = $filters['sort_dir'] ?? 'desc';
        $query->orderBy($sortBy, $sortDir);
        
        // Pagination
        $perPage = $filters['per_page'] ?? 10;
        $factories = $query->paginate($perPage);
        
        return [
            'factories' => $factories,
            'total' => $factories->total(),
            'per_page' => $factories->perPage(),
            'current_page' => $factories->currentPage(),
            'last_page' => $factories->lastPage(),
            'message' => $this->getMessage($lang,
                'تم جلب المصانع بنجاح',
                'Factories fetched successfully'
            )
        ];
    }

    /**
     * Get factory details with all related data.
     *
     * @param int $factoryId
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function getFactoryDetails(int $factoryId, string $lang = 'en'): array
    {
        $factory = Factory::with([
            'user', 
            'addresses.city',
            'employees' => function($query) {
                $query->where('is_admin', false);
            }
        ])->findOrFail($factoryId);
        
        // Get commercial records
        $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
            ->where('file_type', 'commercial_record')
            ->get();
        
        // Check verification status
        $isActivated = $factory->active_status;
        $isVerified = $factory->user->is_verified;
        
        return [
            'factory' => $factory,
            'commercial_records' => $commercialRecords,
            'verification_status' => [
                'is_activated' => $isActivated,
                'is_verified' => $isVerified,
                'has_commercial_records' => $commercialRecords->isNotEmpty(),
            ],
            'message' => $this->getMessage($lang,
                'تم جلب تفاصيل المصنع بنجاح',
                'Factory details fetched successfully'
            )
        ];
    }

    /**
     * Verify a factory.
     *
     * @param int $factoryId
     * @param bool $approved
     * @param string|null $notes
     * @param string $lang
     * @return array
     */
    public function verifyFactory(int $factoryId, bool $approved, ?string $notes = null, string $lang = 'en'): array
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
                
                $message = $this->getMessage($lang,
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
                
                $message = $this->getMessage($lang,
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
     * Block a factory user.
     *
     * @param int $userId
     * @param string|null $reason
     * @param string $lang
     * @return array
     */
    public function blockFactoryUser(int $userId, ?string $reason = null, string $lang = 'en'): array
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
            
            // Log the action
            Log::info("User ID {$userId} blocked by admin. Reason: " . ($reason ?? 'Not provided'));
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم حظر المستخدم بنجاح.',
                'User blocked successfully.'
            );
            
            return [
                'user' => $user,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Unblock a factory user.
     *
     * @param int $userId
     * @param string $lang
     * @return array
     */
    public function unblockFactoryUser(int $userId, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Find user
            $user = FactoryUser::findOrFail($userId);
            
            // Unblock user
            $user->is_blocked = null;
            $user->block_reason = null;
            $user->save();
            
            // Log the action
            Log::info("User ID {$userId} unblocked by admin.");
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم إلغاء حظر المستخدم بنجاح.',
                'User unblocked successfully.'
            );
            
            return [
                'user' => $user,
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
            $admin->notify(new FactoryVerifiedNotification($admin->factory));
            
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
            // $admin->notify(new FactoryRejectedNotification($admin->factory, $notes));
            
            Log::info("Rejection notification sent to factory admin {$admin->id} for factory {$admin->factory->id}");
        } catch (Exception $e) {
            Log::error("Failed to send rejection notification to factory admin {$admin->id}: " . $e->getMessage());
        }
    }
/**
     * Get factory rejection history.
     *
     * @param int $factoryId
     * @param string $lang
     * @return array
     */
    public function getFactoryRejectionHistory(int $factoryId, string $lang = 'en'): array
    {
        // Find factory
        $factory = Factory::with(['user'])->findOrFail($factoryId);
        
        // Get rejection history
        $rejections = DB::table('factory_rejections')
            ->where('factory_id', $factoryId)
            ->orderBy('rejected_at', 'desc')
            ->get();
            
        return [
            'factory' => $factory,
            'rejections' => $rejections,
            'message' => $this->getMessage($lang,
                'تم جلب سجل الرفض بنجاح',
                'Rejection history fetched successfully'
            )
        ];
    }
    
    /**
     * Export factories data to CSV.
     *
     * @param array $filters
     * @param string $lang
     * @return array
     */
    public function exportFactoriesData(array $filters = [], string $lang = 'en'): array
    {
        // Build query with filters
        $query = Factory::with(['user', 'addresses.city']);
        
        if (isset($filters['active_status']) && $filters['active_status'] !== '') {
            $query->where('active_status', $filters['active_status']);
        }
        
        if (isset($filters['is_verified']) && $filters['is_verified'] !== '') {
            $query->whereHas('user', function($q) use ($filters) {
                $q->where('is_verified', $filters['is_verified']);
            });
        }
        
        if (!empty($filters['city_id'])) {
            $query->whereHas('addresses', function($q) use ($filters) {
                $q->where('city_id', $filters['city_id']);
            });
        }
        
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('factory_name', 'LIKE', "%{$search}%")
                  ->orWhere('contact_person', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('first_name', 'LIKE', "%{$search}%")
                        ->orWhere('last_name', 'LIKE', "%{$search}%")
                        ->orWhere('user_name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
            });
        }
        
        // Get factories
        $factories = $query->get();
        
        // Create CSV file
        $fileName = 'factories_export_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $tempDir = storage_path('app/temp');
        
        // Ensure directory exists
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        $filePath = $tempDir . '/' . $fileName;
        $file = fopen($filePath, 'w');
        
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
            
            fputcsv($file, [
                $factory->id,
                $factory->factory_name,
                $factory->user->first_name . ' ' . $factory->user->last_name,
                $factory->user->user_name,
                $factory->user->email,
                $factory->user->phone,
                $factory->active_status ? 'Active' : 'Inactive',
                $factory->user->is_verified ? 'Yes' : 'No',
                $factory->registration_date->format('Y-m-d'),
                $address,
                $city
            ]);
        }
        
        fclose($file);
        
        return [
            'file_path' => $filePath,
            'file_name' => $fileName,
            'message' => $this->getMessage($lang,
                'تم تصدير بيانات المصانع بنجاح',
                'Factories data exported successfully'
            )
        ];
    }
    
    /**
     * Get factory statistics.
     *
     * @param string $period
     * @param string $lang
     * @return array
     */
    public function getFactoryStatistics(string $period = 'month', string $lang = 'en'): array
    {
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
        $verifiedFactories = Factory::whereHas('user', function($query) {
            $query->where('is_verified', true);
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
        
        return [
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
            'message' => $this->getMessage($lang,
                'تم جلب إحصائيات المصانع بنجاح',
                'Factory statistics fetched successfully'
            )
        ];
    }
    
    /**
     * Get factory commercial records.
     *
     * @param int $factoryId
     * @param string $lang
     * @return array
     */
    public function getFactoryCommercialRecords(int $factoryId, string $lang = 'en'): array
    {
        // Find factory
        $factory = Factory::with(['user'])->findOrFail($factoryId);
        
        // Get commercial records
        $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
            ->where('file_type', 'commercial_record')
            ->orderBy('uploaded_at', 'desc')
            ->get();
            
        return [
            'factory' => $factory,
            'commercial_records' => $commercialRecords,
            'message' => $this->getMessage($lang,
                'تم جلب السجلات التجارية بنجاح',
                'Commercial records fetched successfully'
            )
        ];
    }
    
    /**
     * Get factory notifications.
     *
     * @param int $factoryId
     * @param string $lang
     * @return array
     */
    public function getFactoryNotifications(int $factoryId, string $lang = 'en'): array
    {
        // Find factory
        $factory = Factory::with(['user'])->findOrFail($factoryId);
        
        // Get notifications
        $notifications = DB::table('notifications')
            ->where('user_id', $factory->user->id)
            ->orderBy('created_at', 'desc')
            ->get();
            
        return [
            'factory' => $factory,
            'notifications' => $notifications,
            'message' => $this->getMessage($lang,
                'تم جلب الإشعارات بنجاح',
                'Notifications fetched successfully'
            )
        ];
    }
    
    /**
     * Send notification to factory.
     *
     * @param int $factoryId
     * @param string $title
     * @param string $message
     * @param string $type
     * @param string $lang
     * @return array
     */
    public function sendFactoryNotification(int $factoryId, string $title, string $message, string $type = 'admin_message', string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Find factory
            $factory = Factory::with(['user'])->findOrFail($factoryId);
            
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
            
            return [
                'factory' => $factory,
                'notification' => $notification,
                'message' => $this->getMessage($lang,
                    'تم إرسال الإشعار بنجاح',
                    'Notification sent successfully'
                )
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Get factory employees.
     *
     * @param int $factoryId
     * @param array $filters
     * @param string $lang
     * @return array
     */
    public function getFactoryEmployees(int $factoryId, array $filters = [], string $lang = 'en'): array
    {
        // Find factory
        $factory = Factory::findOrFail($factoryId);
        
        // Build query
        $query = FactoryUser::where('factory_id', $factoryId)
            ->where('is_admin', false);
        
        // Apply filters
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', $filters['is_active']);
        }
        
        if (isset($filters['is_blocked']) && $filters['is_blocked'] !== '') {
            if ($filters['is_blocked'] === 'true') {
                $query->where('is_blocked', 'true');
            } else {
                $query->where(function($q) {
                    $q->whereNull('is_blocked')
                      ->orWhere('is_blocked', '!=', 'true');
                });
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
        
        return [
            'factory' => $factory,
            'employees' => $employees,
            'total' => $employees->total(),
            'per_page' => $employees->perPage(),
            'current_page' => $employees->currentPage(),
            'last_page' => $employees->lastPage(),
            'message' => $this->getMessage($lang,
                'تم جلب موظفي المصنع بنجاح',
                'Factory employees fetched successfully'
            )
        ];
    }
    
    /**
     * Send notification to employee.
     *
     * @param int $userId
     * @param string $title
     * @param string $message
     * @param string $type
     * @param string $lang
     * @return array
     */
    public function sendEmployeeNotification(int $userId, string $title, string $message, string $type = 'admin_message', string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Find user
            $user = FactoryUser::findOrFail($userId);
            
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
            
            return [
                'user' => $user,
                'notification' => $notification,
                'message' => $this->getMessage($lang,
                    'تم إرسال الإشعار بنجاح',
                    'Notification sent successfully'
                )
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Get factory addresses.
     *
     * @param int $factoryId
     * @param string $lang
     * @return array
     */
    public function getFactoryAddresses(int $factoryId, string $lang = 'en'): array
    {
        // Find factory
        $factory = Factory::findOrFail($factoryId);
        
        // Get addresses
        $addresses = FactoryAddress::with(['city'])
            ->where('factory_id', $factoryId)
            ->get();
            
        return [
            'factory' => $factory,
            'addresses' => $addresses,
            'message' => $this->getMessage($lang,
                'تم جلب عناوين المصنع بنجاح',
                'Factory addresses fetched successfully'
            )
        ];
    }
    
    /**
     * Get all factory users.
     *
     * @param array $filters
     * @param string $lang
     * @return array
     */
    public function getAllFactoryUsers(array $filters = [], string $lang = 'en'): array
    {
        // Build query
        $query = FactoryUser::with(['factory']);
        
        // Apply filters
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', $filters['is_active']);
        }
        
        if (isset($filters['is_verified']) && $filters['is_verified'] !== '') {
            $query->where('is_verified', $filters['is_verified']);
        }
        
        if (isset($filters['is_blocked']) && $filters['is_blocked'] !== '') {
            if ($filters['is_blocked'] === 'true') {
                $query->where('is_blocked', 'true');
            } else {
                $query->where(function($q) {
                    $q->whereNull('is_blocked')
                      ->orWhere('is_blocked', '!=', 'true');
                });
            }
        }
        
        if (isset($filters['is_admin']) && $filters['is_admin'] !== '') {
            $query->where('is_admin', $filters['is_admin']);
        }
        
        if (!empty($filters['factory_id'])) {
            $query->where('factory_id', $filters['factory_id']);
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
        $users = $query->paginate($perPage);
        
        return [
            'users' => $users,
            'total' => $users->total(),
            'per_page' => $users->perPage(),
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
            'message' => $this->getMessage($lang,
                'تم جلب مستخدمي المصانع بنجاح',
                'Factory users fetched successfully'
            )
        ];
    }
    
    /**
     * Get factory user details.
     *
     * @param int $userId
     * @param string $lang
     * @return array
     */
    public function getFactoryUserDetails(int $userId, string $lang = 'en'): array
    {
        // Find user
        $user = FactoryUser::with(['factory'])->findOrFail($userId);
        
        // Get user files
        $files = FactoryFile::where('factory_user_id', $userId)->get();
        
        // Get activity logs if available
        $activityLogs = DB::table('activity_logs')
            ->where('user_id', $userId)
            ->where('user_type', 'factory')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
            
        return [
            'user' => $user,
            'files' => $files,
            'activity_logs' => $activityLogs,
            'message' => $this->getMessage($lang,
                'تم جلب تفاصيل المستخدم بنجاح',
                'User details fetched successfully'
            )
        ];
    }
    
    /**
     * Update factory status.
     *
     * @param int $factoryId
     * @param bool $activeStatus
     * @param string|null $notes
     * @param string $lang
     * @return array
     */
    public function updateFactoryStatus(int $factoryId, bool $activeStatus, ?string $notes = null, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Find factory
            $factory = Factory::with(['user'])->findOrFail($factoryId);
            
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
            
            // If deactivating, block all factory users
            if (!$activeStatus) {
                // Block factory admin
                $factory->user->is_blocked = 'true';
                $factory->user->block_reason = $notes ?? ($lang === 'ar' ? 'تم تعطيل المصنع' : 'Factory has been deactivated');
                $factory->user->save();
                
                // Revoke tokens
                $factory->user->tokens()->delete();
            } else {
                // Unblock factory admin if factory was previously deactivated
                $factory->user->is_blocked = null;
                $factory->user->block_reason = null;
                $factory->user->save();
            }
            
            // Create notification
            $notificationTitle = $activeStatus ? 
                ($lang === 'ar' ? 'تم تفعيل المصنع' : 'Factory Activated') : 
                ($lang === 'ar' ? 'تم تعطيل المصنع' : 'Factory Deactivated');
                
            $notificationBody = $activeStatus ? 
                ($lang === 'ar' ? 'تم تفعيل مصنعك بنجاح.' : 'Your factory has been activated successfully.') : 
                ($lang === 'ar' ? 'تم تعطيل مصنعك.' . ($notes ? " السبب: {$notes}" : '') : 'Your factory has been deactivated.' . ($notes ? " Reason: {$notes}" : ''));
                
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
                'factory' => $factory,
                'message' => $this->getMessage($lang,
                    $activeStatus ? 'تم تفعيل المصنع بنجاح' : 'تم تعطيل المصنع بنجاح',
                    $activeStatus ? 'Factory activated successfully' : 'Factory deactivated successfully'
                )
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}