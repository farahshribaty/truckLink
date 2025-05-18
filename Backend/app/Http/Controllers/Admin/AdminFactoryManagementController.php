<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\FactoriesManagementService;
use App\Services\Admin\FactoryVerificationService;
use App\Helpers\ResponseHelper;
use App\Http\Requests\Admin\VerifyFactoryRequest;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Http\Requests\Admin\SendFactoryNotificationRequest;
use App\Http\Requests\Admin\SendEmployeeNotificationRequest;
use App\Http\Requests\Admin\UpdateFactoryStatusRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AdminFactoryManagementController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private FactoriesManagementService $factoriesManagementService,
        private FactoryVerificationService $factoryVerificationService
    ) {
    }
    
    /**
     * Get all factories pending verification.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getPendingVerifications(Request $request): JsonResponse
    {
        $options = [
            'per_page' => $request->input('per_page', 10),
            'page' => $request->input('page', 1),
        ];
        
        return $this->factoryVerificationService->getPendingVerifications($options);
    }
    
    /**
     * Verify a factory.
     *
     * @param int $factoryId
     * @param VerifyFactoryRequest $request
     * @return JsonResponse
     */
    public function verifyFactory(int $factoryId, VerifyFactoryRequest $request): JsonResponse
    {
        return $this->factoryVerificationService->processVerification(
            $factoryId,
            $request->validated('approved'),
            $request->validated('notes')
        );
    }
    
    /**
     * Block a factory user.
     *
     * @param int $userId
     * @param BlockUserRequest $request
     * @return JsonResponse
     */
    public function blockUser(int $userId, BlockUserRequest $request): JsonResponse
    {
        return $this->factoriesManagementService->blockFactoryUser(
            $userId,
            $request->validated('reason')
        );
    }
    
    /**
     * Unblock a factory user.
     *
     * @param int $userId
     * @return JsonResponse
     */
    public function unblockUser(int $userId): JsonResponse
    {
        return $this->factoriesManagementService->unblockFactoryUser($userId);
    }
    
    /**
     * Get all factories with filtering.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getAllFactories(Request $request): JsonResponse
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
        
        return $this->factoriesManagementService->getAllFactories($filters);
    }
    
    /**
     * Get factory details.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryDetails(int $factoryId): JsonResponse
    {
        return $this->factoriesManagementService->getFactoryDetails($factoryId);
    }
    
    /**
     * Get factory rejection history.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getRejectionHistory(int $factoryId): JsonResponse
    {
        return $this->factoryVerificationService->getFactoryRejectionHistory($factoryId);
    }
    
    /**
     * Export factory data as CSV.
     *
     * @param Request $request
     * @return mixed
     */
    public function exportFactoriesData(Request $request)
    {
        $filters = [
            'active_status' => $request->input('active_status'),
            'is_verified' => $request->input('is_verified'),
            'city_id' => $request->input('city_id'),
            'search' => $request->input('search'),
        ];
        
        // Export will convert 'is_verified' to account_status in the service
        $result = $this->factoriesManagementService->exportFactoriesData($filters);
        $data = json_decode($result->getContent(), true);
        
        if (!($data['success'] ?? false)) {
            return $result; // Return the error as JsonResponse
        }
        
        return response()->download($data['data']['file_path'] ?? '', $data['data']['file_name'] ?? '')
            ->deleteFileAfterSend(true);
    }
    
    /**
     * View factory statistics.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getFactoryStatistics(Request $request): JsonResponse
    {
        $period = $request->input('period', 'month'); // day, week, month, year
        return $this->factoriesManagementService->getFactoryStatistics($period);
    }
    
    /**
     * Get factory commercial records.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryCommercialRecords(int $factoryId): JsonResponse
    {
        return $this->factoriesManagementService->getFactoryCommercialRecords($factoryId);
    }
    
    /**
     * View factory document.
     *
     * @param int $fileId
     * @return mixed
     */
    public function viewFactoryDocument(int $fileId)
    {
        try {
            $result = $this->factoriesManagementService->getDocumentForView($fileId);
            
            if (!$result['success']) {
                return ResponseHelper::error(
                    $result['message'],
                    null,
                    ['error_type' => $result['error_type'], 'error' => $result['error'] ?? null]
                );
            }
            
            return response()->file($result['file_path']);
        } catch (\Exception $e) {
            return ResponseHelper::error(
                'messages.document_view_failed', 
                null, 
                ['error_type' => 'document_view_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Download factory document.
     *
     * @param int $fileId
     * @return mixed
     */
    public function downloadFactoryDocument(int $fileId)
    {
        try {
            $result = $this->factoriesManagementService->getDocumentForDownload($fileId);
            
            if (!$result['success']) {
                return ResponseHelper::error(
                    $result['message'],
                    null,
                    ['error_type' => $result['error_type'], 'error' => $result['error'] ?? null]
                );
            }
            
            return response()->download($result['file_path'], $result['filename']);
        } catch (\Exception $e) {
            return ResponseHelper::error(
                'messages.document_download_failed', 
                null, 
                ['error_type' => 'document_download_failed', 'error' => $e->getMessage()]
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
        return $this->factoriesManagementService->getFactoryNotifications($factoryId);
    }
    
    /**
     * Send notification to factory.
     *
     * @param int $factoryId
     * @param SendFactoryNotificationRequest $request
     * @return JsonResponse
     */
    public function sendFactoryNotification(int $factoryId, SendFactoryNotificationRequest $request): JsonResponse
    {
        return $this->factoriesManagementService->sendFactoryNotification(
            $factoryId,
            $request->validated('title'),
            $request->validated('message'),
            $request->validated('type', 'admin_message')
        );
    }
    
    /**
     * Get factory employees.
     *
     * @param int $factoryId
     * @param Request $request
     * @return JsonResponse
     */
    public function getFactoryEmployees(int $factoryId, Request $request): JsonResponse
    {
        // Convert traditional is_active and is_blocked filters to account_status compatible format
        // This is handled in the service layer, but keeping the same parameter names for compatibility
        $filters = [
            'is_active' => $request->input('is_active'),
            'is_blocked' => $request->input('is_blocked'),
            'search' => $request->input('search'),
            'sort_by' => $request->input('sort_by', 'created_at'),
            'sort_dir' => $request->input('sort_dir', 'desc'),
            'per_page' => $request->input('per_page', 10),
        ];
        
        return $this->factoriesManagementService->getFactoryEmployees($factoryId, $filters);
    }
    
    /**
     * Add notification to employee.
     *
     * @param int $userId
     * @param SendEmployeeNotificationRequest $request
     * @return JsonResponse
     */
    public function sendEmployeeNotification(int $userId, SendEmployeeNotificationRequest $request): JsonResponse
    {
        return $this->factoriesManagementService->sendEmployeeNotification(
            $userId,
            $request->validated('title'),
            $request->validated('message'),
            $request->validated('type', 'admin_message')
        );
    }
    
    /**
     * Get factory addresses.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryAddresses(int $factoryId): JsonResponse
    {
        return $this->factoriesManagementService->getFactoryAddresses($factoryId);
    }
    
    /**
     * Update factory status.
     *
     * @param int $factoryId
     * @param UpdateFactoryStatusRequest $request
     * @return JsonResponse
     */
    public function updateFactoryStatus(int $factoryId, UpdateFactoryStatusRequest $request): JsonResponse
    {
        return $this->factoriesManagementService->updateFactoryStatus(
            $factoryId,
            $request->validated('active_status'),
            $request->validated('notes')
        );
    }

    /**
     * Get factories with pending commercial record updates.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getPendingCommercialRecordUpdates(Request $request): JsonResponse
    {
        $options = [
            'per_page' => $request->input('per_page', 10),
            'page' => $request->input('page', 1),
        ];
        
        return $this->factoryVerificationService->getPendingCommercialRecordUpdates($options);
    }
}