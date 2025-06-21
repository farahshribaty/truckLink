<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\FactoriesManagementService;
use App\Filters\FactoryFilter;
use App\Filters\EmployeeFilter;
use App\Filters\NotificationFilter;
use App\Helpers\ResponseHelper;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Http\Requests\Admin\SendFactoryNotificationRequest;
use App\Http\Requests\Admin\SendEmployeeNotificationRequest;
use App\Http\Requests\Admin\UpdateFactoryStatusRequest;
use App\Http\Resources\Admin\FactoryDetailsResource;
use App\Http\Resources\Admin\FactoryResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\Admin\StatisticsResource;
use App\Http\Resources\Factory\PublicFactoryResource;
use Exception;

class AdminFactoryManagementController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private FactoriesManagementService $factoriesManagementService
    ) {}
    
    /**
     * Block a factory user.
     *
     * @param int $userId
     * @param BlockUserRequest $request
     * @return JsonResponse
     */
    public function blockUser(int $userId, BlockUserRequest $request): JsonResponse
    {
        $result = $this->factoriesManagementService->blockFactoryUser(
            $userId,
            $request->validated('reason')
        );

        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type']]
            );
        }

        return ResponseHelper::success($result['message'], $result['data']);
    }
    
    /**
     * Unblock a factory user.
     *
     * @param int $userId
     * @return JsonResponse
     */
    public function unblockUser(int $userId): JsonResponse
    {
        $result = $this->factoriesManagementService->unblockFactoryUser($userId);

        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type']]
            );
        }

        return ResponseHelper::success($result['message'], $result['data']);
    }
    
    /**
     * Get all factories with filtering.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getAllFactories(Request $request): JsonResponse
    {
        try {
            $filter = new FactoryFilter($request);
            $factories = $this->factoriesManagementService->getAllFactories($filter);
            
            return ResponseHelper::success('messages.factories_fetched', FactoryResource::collection($factories)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.factories_fetch_failed', errors: $e->getMessage());
        }
    }
    
    /**
     * Get factory details.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryDetails(int $factoryId): JsonResponse
    {
        try{
            $factory = $this->factoriesManagementService->getFactoryDetails($factoryId);        
            return ResponseHelper::success('messages.factory_details_fetched', FactoryDetailsResource::make($factory));
        }catch(Exception $e){
            return ResponseHelper::error('messages.factory_details_fetch_failed', $e->getMessage());
        }
    }
    
    /**
     * Export factory data as CSV.
     *
     * @param Request $request
     * @return mixed
     */
    public function exportFactoriesData(Request $request)
    {
        try {
            $filter = new FactoryFilter($request);
            $result = $this->factoriesManagementService->exportFactoriesData($filter);
            
            if (!$result['success']) {
                return ResponseHelper::error(
                    $result['message'],
                    null,
                    ['error_type' => $result['error_type']]
                );
            }
            
            return response()->download($result['data']['file_path'], $result['data']['file_name'])
                ->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            return ResponseHelper::error(
                'messages.factories_export_failed',
                null,
                ['error_type' => 'factories_export_failed', 'error' => $e->getMessage()]
            );
        }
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
        $result = $this->factoriesManagementService->getFactoryStatistics($period);
    
        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type']]
            );
        }
    
        // استخدم الـ Resource هنا
        return ResponseHelper::success(
            $result['message'],
            new StatisticsResource($result['data']['statistics'])
        );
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
    public function getFactoryNotifications(int $factoryId, Request $request): JsonResponse
    {
        try {
            $filter = new NotificationFilter($request);
            $result = $this->factoriesManagementService->getFactoryNotifications($factoryId, $filter);
            
            return ResponseHelper::success('messages.notifications_fetched_successfully', $result);
        } catch (\Exception $e) {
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
     * @param SendFactoryNotificationRequest $request
     * @return JsonResponse
     */
    public function sendFactoryNotification(int $factoryId, SendFactoryNotificationRequest $request): JsonResponse
    {
        $result = $this->factoriesManagementService->sendFactoryNotification(
            $factoryId,
            $request->validated('title'),
            $request->validated('message'),
            $request->validated('type', 'admin_message')
        );

        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type']]
            );
        }

        return ResponseHelper::success($result['message'], $result['data']);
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
        try {
            $filter = new EmployeeFilter($request);
            $result = $this->factoriesManagementService->getFactoryEmployees($factoryId, $filter);
            
            return ResponseHelper::success('messages.factory_employees_fetched_successfully', $result);
        } catch (\Exception $e) {
            return ResponseHelper::error(
                'messages.factory_employees_fetch_failed',
                null,
                ['error_type' => 'factory_employees_fetch_failed', 'error' => $e->getMessage()]
            );
        }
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
        $result = $this->factoriesManagementService->sendEmployeeNotification(
            $userId,
            $request->validated('title'),
            $request->validated('message'),
            $request->validated('type', 'admin_message')
        );

        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type']]
            );
        }

        return ResponseHelper::success($result['message'], $result['data']);
    }
    
    /**
     * Get factory addresses.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryAddresses(int $factoryId): JsonResponse
    {
        $result = $this->factoriesManagementService->getFactoryAddresses($factoryId);

        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type']]
            );
        }

        return ResponseHelper::success($result['message'], $result['data']);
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
        $result = $this->factoriesManagementService->updateFactoryStatus(
            $factoryId,
            $request->validated('active_status'),
            $request->validated('notes')
        );

        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type']]
            );
        }

        return ResponseHelper::success($result['message'], $result['data']);
    }
}