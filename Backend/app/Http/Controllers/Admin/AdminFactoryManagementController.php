<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryAuthService;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;
use App\Models\Factory;
use App\Models\FactoryFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Services\Admin\FactoriesManagementService;
use App\Http\Requests\Admin\VerifyFactoryRequest;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Http\Requests\Admin\SendFactoryNotificationRequest;
use App\Http\Requests\Admin\SendEmployeeNotificationRequest;
use App\Http\Requests\Admin\UpdateFactoryStatusRequest;

class AdminFactoryManagementController extends Controller
{
    protected $adminFactoryService;
    
    /**
     * Create a new controller instance.
     *
     * @param FactoriesManagementService $adminFactoryService
     */
    public function __construct(FactoriesManagementService $adminFactoryService)
    {
        $this->adminFactoryService = $adminFactoryService;
    }
    
    /**
     * Get all factories pending verification.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPendingVerifications(Request $request)
    {
        try {
            $options = [
                'per_page' => $request->input('per_page', 10),
                'page' => $request->input('page', 1),
            ];
            
            $result = $this->adminFactoryService->getPendingVerifications($options);
            
            return ResponseHelper::success('messages.pending_verifications_fetched', [
                'factories' => $result['factories'],
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.fetch_verification_requests_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Verify a factory.
     *
     * @param int $factoryId
     * @param VerifyFactoryRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function verifyFactory(int $factoryId, VerifyFactoryRequest $request)
    {
        try {
            $validatedData = $request->validated();
            
            $result = $this->adminFactoryService->verifyFactory(
                $factoryId,
                $validatedData['approved'],
                $validatedData['notes'] ?? null
            );
            
            return ResponseHelper::success('messages.factory_verification_success', [
                'factory' => $result['factory'],
                'admin' => $result['admin'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.verification_process_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Block a factory user.
     *
     * @param int $userId
     * @param BlockUserRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function blockUser(int $userId, BlockUserRequest $request)
    {
        try {
            $validatedData = $request->validated();
            
            $result = $this->adminFactoryService->blockFactoryUser(
                $userId,
                $validatedData['reason'] ?? null
            );
            
            return ResponseHelper::success('messages.user_blocked_success', [
                'user' => $result['user'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.user_block_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Unblock a factory user.
     *
     * @param int $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function unblockUser(int $userId)
    {
        try {
            $result = $this->adminFactoryService->unblockFactoryUser($userId);
            
            return ResponseHelper::success('messages.user_unblocked_success', [
                'user' => $result['user'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.user_unblock_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get all factories with filtering.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllFactories(Request $request)
    {
        try {
            $filters = [
                'active_status' => $request->input('active_status'),
                'search' => $request->input('search'),
                'city_id' => $request->input('city_id'),
                'is_verified' => $request->input('is_verified'),
                'sort_by' => $request->input('sort_by', 'created_at'),
                'sort_dir' => $request->input('sort_dir', 'desc'),
                'per_page' => $request->input('per_page', 10),
            ];
            
            $result = $this->adminFactoryService->getAllFactories($filters);
            
            return ResponseHelper::success('messages.factories_fetched', [
                'factories' => $result['factories'],
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factories_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get factory details.
     *
     * @param int $factoryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryDetails(int $factoryId)
    {
        try {
            $result = $this->adminFactoryService->getFactoryDetails($factoryId);
            
            return ResponseHelper::success('messages.factory_details_fetched', [
                'factory' => $result['factory'],
                'commercial_records' => $result['commercial_records'],
                'verification_status' => $result['verification_status'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factory_details_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get factory rejection history.
     *
     * @param int $factoryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRejectionHistory(int $factoryId)
    {
        try {
            $result = $this->adminFactoryService->getFactoryRejectionHistory($factoryId);
            
            return ResponseHelper::success('messages.rejection_history_fetched', [
                'rejections' => $result['rejections'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.rejection_history_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Export factory data as CSV.
     *
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\JsonResponse
     */
    public function exportFactoriesData(Request $request)
    {
        try {
            $filters = [
                'active_status' => $request->input('active_status'),
                'is_verified' => $request->input('is_verified'),
                'city_id' => $request->input('city_id'),
                'search' => $request->input('search'),
            ];
            
            $result = $this->adminFactoryService->exportFactoriesData($filters);
            
            return response()->download($result['file_path'], $result['file_name'])
                ->deleteFileAfterSend(true);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factories_export_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * View factory statistics.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryStatistics(Request $request)
    {
        try {
            $period = $request->input('period', 'month'); // day, week, month, year
            
            $result = $this->adminFactoryService->getFactoryStatistics($period);
            
            return ResponseHelper::success('messages.factory_statistics_fetched', [
                'statistics' => $result['statistics'],
                'period' => $period,
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factory_statistics_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get factory commercial records.
     *
     * @param int $factoryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryCommercialRecords(int $factoryId)
    {
        try {
            $result = $this->adminFactoryService->getFactoryCommercialRecords($factoryId);
            
            return ResponseHelper::success('messages.commercial_records_fetched', [
                'commercial_records' => $result['commercial_records'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.commercial_records_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * View factory document.
     *
     * @param int $fileId
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\JsonResponse
     */
    public function viewFactoryDocument(int $fileId)
    {
        try {
            $file = FactoryFile::findOrFail($fileId);
            
            if (!Storage::exists($file->file_path)) {
                throw new Exception(__('messages.file_not_found'));
            }
            
            return response()->file(storage_path('app/' . $file->file_path));
        } catch (Exception $e) {
            return ResponseHelper::error('messages.document_view_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Download factory document.
     *
     * @param int $fileId
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\JsonResponse
     */
    public function downloadFactoryDocument(int $fileId)
    {
        try {
            $file = FactoryFile::findOrFail($fileId);
            
            if (!Storage::exists($file->file_path)) {
                throw new Exception(__('messages.file_not_found'));
            }
            
            return response()->download(storage_path('app/' . $file->file_path));
        } catch (Exception $e) {
            return ResponseHelper::error('messages.document_download_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get factory notifications.
     *
     * @param int $factoryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryNotifications(int $factoryId)
    {
        try {
            $result = $this->adminFactoryService->getFactoryNotifications($factoryId);
            
            return ResponseHelper::success('messages.notifications_fetched', [
                'notifications' => $result['notifications'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.notifications_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Send notification to factory.
     *
     * @param int $factoryId
     * @param SendFactoryNotificationRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendFactoryNotification(int $factoryId, SendFactoryNotificationRequest $request)
    {
        try {
            $validatedData = $request->validated();
            
            $result = $this->adminFactoryService->sendFactoryNotification(
                $factoryId,
                $validatedData['title'],
                $validatedData['message'],
                $validatedData['type'] ?? 'admin_message'
            );
            
            return ResponseHelper::success('messages.notification_sent', [
                'notification' => $result['notification'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.notification_send_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get factory employees.
     *
     * @param int $factoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryEmployees(int $factoryId, Request $request)
    {
        try {
            $result = $this->adminFactoryService->getFactoryEmployees(
                $factoryId,
                [
                    'is_active' => $request->input('is_active'),
                    'is_blocked' => $request->input('is_blocked'),
                    'search' => $request->input('search'),
                    'sort_by' => $request->input('sort_by', 'created_at'),
                    'sort_dir' => $request->input('sort_dir', 'desc'),
                    'per_page' => $request->input('per_page', 10),
                ]
            );
            
            return ResponseHelper::success('messages.factory_employees_fetched', [
                'employees' => $result['employees'],
                'factory' => $result['factory'],
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factory_employees_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Add notification to employee.
     *
     * @param int $userId
     * @param SendEmployeeNotificationRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendEmployeeNotification(int $userId, SendEmployeeNotificationRequest $request)
    {
        try {
            $validatedData = $request->validated();
            
            $result = $this->adminFactoryService->sendEmployeeNotification(
                $userId,
                $validatedData['title'],
                $validatedData['message'],
                $validatedData['type'] ?? 'admin_message'
            );
            
            return ResponseHelper::success('messages.employee_notification_sent', [
                'notification' => $result['notification'],
                'user' => $result['user'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.notification_send_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get factory addresses.
     *
     * @param int $factoryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryAddresses(int $factoryId)
    {
        try {
            $result = $this->adminFactoryService->getFactoryAddresses($factoryId);
            
            return ResponseHelper::success('messages.factory_addresses_fetched', [
                'addresses' => $result['addresses'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factory_addresses_fetch_failed', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Update factory status.
     *
     * @param int $factoryId
     * @param UpdateFactoryStatusRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateFactoryStatus(int $factoryId, UpdateFactoryStatusRequest $request)
    {
        try {
            $validatedData = $request->validated();
            
            $result = $this->adminFactoryService->updateFactoryStatus(
                $factoryId,
                $validatedData['active_status'],
                $validatedData['notes'] ?? null
            );
            
            return ResponseHelper::success('messages.factory_status_updated', [
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factory_status_update_failed', null, ['error' => $e->getMessage()]);
        }
    }
}