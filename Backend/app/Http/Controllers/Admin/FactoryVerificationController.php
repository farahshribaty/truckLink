<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\FactoryVerificationService;
use App\Filters\PendingVerificationFilter;
use App\Helpers\ResponseHelper;
use App\Http\Requests\Admin\VerifyFactoryRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FactoryVerificationController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private FactoryVerificationService $factoryVerificationService
    ) {}
    
    /**
     * Get all factories pending verification.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getPendingVerifications(Request $request): JsonResponse
    {
        try {
            $filter = new PendingVerificationFilter($request);
            $factories = $this->factoryVerificationService->getPendingVerifications($filter);
            
            return ResponseHelper::success('messages.pending_verifications_fetched', $factories);
        } catch (\Exception $e) {
            return ResponseHelper::error(
                'messages.pending_verifications_fetch_failed',
                null,
                ['error_type' => 'pending_verifications_fetch_failed', 'error' => $e->getMessage()]
            );
        }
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
        $result = $this->factoryVerificationService->verifyFactory(
            $factoryId,
            $request->validated('approved'),
            $request->validated('notes')
        );

        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type'] ?? 'verification_failed']
            );
        }

        return ResponseHelper::success($result['message'], $result['data']);
    }
    
    /**
     * Get factory rejection history.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getRejectionHistory(int $factoryId): JsonResponse
    {
        $result = $this->factoryVerificationService->getFactoryRejectionHistory($factoryId);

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
     * Get factory commercial records.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getFactoryCommercialRecords(int $factoryId): JsonResponse
    {
        $result = $this->factoryVerificationService->getFactoryCommercialRecords($factoryId);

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
     * Get factories with pending commercial record updates.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getPendingCommercialRecordUpdates(Request $request): JsonResponse
    {
        try {
            $filter = new PendingVerificationFilter($request);
            $result = $this->factoryVerificationService->getPendingCommercialRecordUpdates($filter);
            
            return ResponseHelper::success('messages.pending_commercial_record_updates_fetched', $result);
        } catch (\Exception $e) {
            return ResponseHelper::error(
                'messages.pending_commercial_record_updates_fetch_failed',
                null,
                ['error_type' => 'pending_commercial_record_updates_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
}