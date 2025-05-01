<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\Admin\FactoryException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\FactoryResource;
use App\Http\Resources\Admin\FactoryUserResource;
use App\Http\Resources\Admin\FactoryAddressResource;
use App\Http\Resources\Admin\FactoryFileResource;
use App\Http\Resources\Admin\NotificationResource;
use App\Http\Resources\Admin\RejectionResource;
use App\Http\Resources\Admin\StatisticsResource;
use App\Services\Admin\FactoriesManagementService;
use App\Helpers\ResponseHelper;
use App\Models\FactoryFile;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\Admin\VerifyFactoryRequest;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Http\Requests\Admin\SendFactoryNotificationRequest;
use App\Http\Requests\Admin\SendEmployeeNotificationRequest;
use App\Http\Requests\Admin\UpdateFactoryStatusRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class AdminFactoryManagementController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(private FactoriesManagementService $factoriesManagementService)
    {
    }
    
    /**
     * Get all factories pending verification.
     */
    public function getPendingVerifications(Request $request)
    {
        $options = [
            'per_page' => $request->input('per_page', 10),
            'page' => $request->input('page', 1),
        ];
        
        $factories = $this->factoriesManagementService->getPendingVerifications($options);
        
        // The service now directly returns a paginator instead of an array with 'success' key
        return ResponseHelper::success(
            'messages.pending_verifications_fetched', 
            ['factories' => FactoryResource::collection($factories), ]
        );
    }
    
    /**
     * Verify a factory.
     */
    public function verifyFactory(int $factoryId, VerifyFactoryRequest $request)
    {
        $result = $this->factoriesManagementService->verifyFactory(
            $factoryId,
            $request->validated('approved'),
            $request->validated('notes')
        );
    
        if (!($result['success'] ?? false)) {
            return ResponseHelper::error($result['message'] ?? 'Unknown error');
        }
    
        return ResponseHelper::success('messages.factory_verification_success', [
            'factory' => new FactoryResource($result['factory']),
            'admin' => new FactoryUserResource($result['admin']),
        ]);
    }
    
    
    /**
     * Block a factory user.
     */
    public function blockUser(int $userId, BlockUserRequest $request)
    {
        $result = $this->factoriesManagementService->blockFactoryUser(
            $userId,
            $request->validated('reason')
        );
        
        return ResponseHelper::success('messages.user_blocked_success', [
            'user' => new FactoryUserResource($result['user']),
        ]);
    }
    
    /**
     * Unblock a factory user.
     */
    public function unblockUser(int $userId)
    {
        $result = $this->factoriesManagementService->unblockFactoryUser($userId);
        
        return ResponseHelper::success('messages.user_unblocked_success', [
            'user' => new FactoryUserResource($result['user']),
        ]);
    }
    
    /**
     * Get all factories with filtering.
     */
    public function getAllFactories(Request $request)
    {
        $filters = [
            'active_status' => $request->input('active_status'),
            'search' => $request->input('search'),
            'city_id' => $request->input('city_id'),
            'is_verified' => $request->input('is_verified'),
            'sort_by' => $request->input('sort_by', 'created_at'),
            'sort_dir' => $request->input('sort_dir', 'desc'),
            'per_page' => $request->input('per_page', 10),
        ];
        
        $factories = $this->factoriesManagementService->getAllFactories($filters);
        
        return ResponseHelper::success(
            'messages.factories_fetched', 
            ['factories' => FactoryResource::collection($factories)]
        );
    }
    
    /**
     * Get factory details.
     */
    public function getFactoryDetails($factoryId)
    {
        $result = $this->factoriesManagementService->getFactoryDetails($factoryId);
        
        return ResponseHelper::success('messages.factory_details_fetched', [
            'factory' => new FactoryResource($result['factory']),
            'commercial_records' => FactoryFileResource::collection($result['commercial_records']),
            'verification_status' => $result['verification_status'],
        ]);
    }
    
    /**
     * Get factory rejection history.
     */
    public function getRejectionHistory(int $factoryId)
    {
        $result = $this->factoriesManagementService->getFactoryRejectionHistory($factoryId);
        
        return ResponseHelper::success('messages.rejection_history_fetched', [
            'rejections' => RejectionResource::collection($result['rejections']),
            'factory' => new FactoryResource($result['factory']),
        ]);
    }
    
    /**
     * Export factory data as CSV.
     */
    public function exportFactoriesData(Request $request)
    {
        $filters = [
            'active_status' => $request->input('active_status'),
            'is_verified' => $request->input('is_verified'),
            'city_id' => $request->input('city_id'),
            'search' => $request->input('search'),
        ];
        
        $result = $this->factoriesManagementService->exportFactoriesData($filters);
        
        return response()->download($result['file_path'], $result['file_name'])
            ->deleteFileAfterSend(true);
    }
    
    /**
     * View factory statistics.
     */
    public function getFactoryStatistics(Request $request)
    {
        $period = $request->input('period', 'month'); // day, week, month, year
        
        $result = $this->factoriesManagementService->getFactoryStatistics($period);
        
        return ResponseHelper::success('messages.factory_statistics_fetched', [
            'statistics' => new StatisticsResource($result['statistics']),
            'period' => $period,
        ]);
    }
    
    /**
     * Get factory commercial records.
     */
    public function getFactoryCommercialRecords(int $factoryId)
    {
        $result = $this->factoriesManagementService->getFactoryCommercialRecords($factoryId);
        
        return ResponseHelper::success('messages.commercial_records_fetched', [
            'commercial_records' => FactoryFileResource::collection($result['commercial_records']),
            'factory' => new FactoryResource($result['factory']),
        ]);
    }
    
    /**
     * View factory document.
     */
    public function viewFactoryDocument(int $fileId)
    {
        try {
            $file = FactoryFile::findOrFail($fileId);
            
            if (!Storage::exists($file->file_path)) {
                throw new FactoryException(__('messages.file_not_found'));
            }
            
            return response()->file(storage_path('app/' . $file->file_path));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.document_view_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Download factory document.
     */
    public function downloadFactoryDocument(int $fileId)
    {
        try {
            $file = FactoryFile::findOrFail($fileId);
            
            if (!Storage::exists($file->file_path)) {
                throw new FactoryException(__('messages.file_not_found'));
            }
            
            return response()->download(storage_path('app/' . $file->file_path));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.document_download_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get factory notifications.
     */
    public function getFactoryNotifications(int $factoryId)
    {
        $result = $this->factoriesManagementService->getFactoryNotifications($factoryId);
        
        return ResponseHelper::success('messages.notifications_fetched', [
            'notifications' => NotificationResource::collection($result['notifications']),
            'factory' => new FactoryResource($result['factory']),
        ]);
    }
    
    /**
     * Send notification to factory.
     */
    public function sendFactoryNotification(int $factoryId, SendFactoryNotificationRequest $request)
    {
        $result = $this->factoriesManagementService->sendFactoryNotification(
            $factoryId,
            $request->validated('title'),
            $request->validated('message'),
            $request->validated('type', 'admin_message')
        );
        
        return ResponseHelper::success('messages.notification_sent', [
            'notification' => new NotificationResource($result['notification']),
            'factory' => new FactoryResource($result['factory']),
        ]);
    }
    
    /**
     * Get factory employees.
     */
    public function getFactoryEmployees(int $factoryId, Request $request)
    {
        $filters = [
            'is_active' => $request->input('is_active'),
            'is_blocked' => $request->input('is_blocked'),
            'search' => $request->input('search'),
            'sort_by' => $request->input('sort_by', 'created_at'),
            'sort_dir' => $request->input('sort_dir', 'desc'),
            'per_page' => $request->input('per_page', 10),
        ];
        
        $result = $this->factoriesManagementService->getFactoryEmployees($factoryId, $filters);
        
        return ResponseHelper::success('messages.factory_employees_fetched', [
            'employees' => FactoryUserResource::collection($result['employees']),
            'factory' => new FactoryResource($result['factory']),
        ]);
    }
    
    /**
     * Add notification to employee.
     */
    public function sendEmployeeNotification(int $userId, SendEmployeeNotificationRequest $request)
    {
        $result = $this->factoriesManagementService->sendEmployeeNotification(
            $userId,
            $request->validated('title'),
            $request->validated('message'),
            $request->validated('type', 'admin_message')
        );
        
        return ResponseHelper::success('messages.employee_notification_sent', [
            'notification' => new NotificationResource($result['notification']),
            'user' => new FactoryUserResource($result['user']),
        ]);
    }
    
    /**
     * Get factory addresses.
     */
    public function getFactoryAddresses(int $factoryId)
    {
        $result = $this->factoriesManagementService->getFactoryAddresses($factoryId);
        
        return ResponseHelper::success('messages.factory_addresses_fetched', [
            'addresses' => FactoryAddressResource::collection($result['addresses']),
            'factory' => new FactoryResource($result['factory']),
        ]);
    }
    
    /**
     * Update factory status.
     */
    public function updateFactoryStatus(int $factoryId, UpdateFactoryStatusRequest $request)
    {
        $result = $this->factoriesManagementService->updateFactoryStatus(
            $factoryId,
            $request->validated('active_status'),
            $request->validated('notes')
        );
        
        return ResponseHelper::success('messages.factory_status_updated', [
            'factory' => new FactoryResource($result['factory']),
        ]);
    }
}