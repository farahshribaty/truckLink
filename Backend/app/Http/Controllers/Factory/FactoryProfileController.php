<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Helpers\ResponseHelper;
use App\Http\Resources\Factory\PublicFactoryResource;
use App\Models\Factory;
use App\Services\Factory\FactoryProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FactoryProfileController extends Controller
{
    /**
     * The factory profile service instance.
     */
    private $factoryProfileService;

    /**
     * Create a new controller instance.
     *
     * @param FactoryProfileService $factoryProfileService
     */
    public function __construct(FactoryProfileService $factoryProfileService)
    {
        $this->factoryProfileService = $factoryProfileService;
    }

    /**
     * Get public details of a factory.
     *
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getPublicFactoryDetails(int $factoryId): JsonResponse
    {
        Log::info('Get public factory details initiated', [
            'factory_id' => $factoryId,
            'user_id' => auth()->id()
        ]);

        $result = $this->factoryProfileService->getPublicFactoryDetails(auth()->user(), $factoryId);

        if (!$result['success']) {
            Log::warning('Get public factory details failed', [
                'factory_id' => $factoryId,
                'error_type' => $result['error_type'] ?? 'unknown',
                'message' => $result['message']
            ]);

            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type'] ?? 'unknown']
            );
        }

        Log::info('Get public factory details successful', [
            'factory_id' => $factoryId
        ]);

        return ResponseHelper::success(
            $result['message'],
            $result['data']
        );
    }

    /**
     * Get a list of factories with basic details.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getFactoryList(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'city_id', 'per_page']);
        
        Log::info('Get public factory list initiated', [
            'filters' => $filters,
            'user_id' => auth()->id()
        ]);

        $result = $this->factoryProfileService->getPublicFactoryList(auth()->user(), $filters);

        if (!$result['success']) {
            Log::warning('Get public factory list failed', [
                'filters' => $filters,
                'error_type' => $result['error_type'] ?? 'unknown',
                'message' => $result['message']
            ]);

            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type'] ?? 'unknown']
            );
        }

        Log::info('Get public factory list successful', [
            'factories_count' => $result['data']->total() ?? 0
        ]);

        return ResponseHelper::success(
            $result['message'],
            PublicFactoryResource::collection($result['data'])->resource
        );
    }
}