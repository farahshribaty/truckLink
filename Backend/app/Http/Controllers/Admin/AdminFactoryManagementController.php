<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Filters\FactoryFilter;
use App\Helpers\ResponseHelper;
use App\Filters\EmployeeFilter;
use App\Filters\FactoryShipmentRequestFilter;
use Illuminate\Http\JsonResponse;
use App\Filters\NotificationFilter;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Http\Resources\Admin\StatisticsResource;
use App\Http\Requests\Admin\SendFactoryNotificationRequest;
use App\Http\Requests\Admin\SendEmployeeNotificationRequest;
use App\Http\Requests\Admin\UpdateFactoryStatusRequest;
use App\Http\Requests\Factory\ChangeStatusRequest;
use App\Http\Resources\Admin\FactoryDetailsResource;
use App\Services\Admin\FactoriesManagementService;
use App\Http\Resources\Admin\FactoryResource;
use App\Http\Resources\Factory\FactoryUserResource;
use App\Http\Resources\Factory\ShipmentRequestResource;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use App\Services\Factory\ShipmentRequestService;
use Exception;

class AdminFactoryManagementController extends Controller
{
    public function __construct(protected FactoriesManagementService $factoriesManagementService , protected ShipmentRequestService $shipmentRequestService) {}
    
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
    
    public function getFactoryDetails(int $factoryId): JsonResponse
    {
        try{
            $factory = $this->factoriesManagementService->getFactoryDetails($factoryId);        
            return ResponseHelper::success('messages.factory_details_fetched', FactoryDetailsResource::make($factory));
        }catch(Exception $e){
            return ResponseHelper::error('messages.factory_details_fetch_failed', $e->getMessage());
        }
    }

    public function getFactoryRequests(int $factoryId , Request $request)
    {
        try{
            $filters = new FactoryShipmentRequestFilter($request);
            $requests = $this->factoriesManagementService->allShipmentRequests($factoryId , $filters);        
            return ResponseHelper::success('messages.shipment_requests_fetched_successfully', ShipmentRequestResource::collection($requests));
        }catch(Exception $e){
            return ResponseHelper::error('messages.shipment_requests_fetch_failed ', $e->getMessage());
        }
    }

    public function getFactoryShipments(int $factoryId)
    {
        try{
            $factory = $this->factoriesManagementService->allShipments($factoryId);        
            return ResponseHelper::success('messages.shipments_fetched', ShipmentResource::collection($factory));
        }catch(Exception $e){
            return ResponseHelper::error('messages.shipments_fetch_failed', $e->getMessage());
        }
    }
    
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
            
            return response()->file(
                $result['file_path'],
                [
                    'Content-Type' => $result['content_type'],
                    'Content-Disposition' => 'inline',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                    'X-Content-Type-Options' => 'nosniff'
                ]
            );
        } catch (\Exception $e) {
            return ResponseHelper::error(
                'messages.document_view_failed', 
                null, 
                ['error_type' => 'document_view_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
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
            
            return response()->download(
                $result['file_path'],
                $result['filename'],
                [
                    'Content-Type' => $result['content_type'],
                    'Content-Disposition' => 'attachment; filename="' . $result['filename'] . '"',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => '0'
                ]
            );
        } catch (\Exception $e) {
            return ResponseHelper::error(
                'messages.document_download_failed', 
                null, 
                ['error_type' => 'document_download_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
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

    /**
     * API: Get all factories (no file type filter), filterable by account_status, paginated, etc.
     */
    public function getAllFactoriesNoFileFilter(Request $request): JsonResponse
    {
        try {
            $filter = new FactoryFilter($request);
            $factories = $this->factoriesManagementService->getAllFactoriesNoFileFilter($filter);
            return ResponseHelper::success('messages.factories_fetched', FactoryResource::collection($factories)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.factories_fetch_failed', errors: $e->getMessage());
        }
    }

    public function changeStatus(ChangeStatusRequest $request)
    {
        try{
            $data = $this->factoriesManagementService->changeAccountStatus($request->validated());
            return ResponseHelper::success('messages.success' , FactoryDetailsResource::make($data));

        }catch(Exception $e){
            return ResponseHelper::error('messages.default_error' , $e->getMessage());
        }
    }
}