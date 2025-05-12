<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Helpers\ResponseHelper;
use App\Models\Factory;
use App\Services\Factory\FactoryProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        return $this->factoryProfileService->getPublicFactoryDetails(auth()->user(), $factoryId);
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
        return $this->factoryProfileService->getPublicFactoryList(auth()->user(), $filters);
    }
}