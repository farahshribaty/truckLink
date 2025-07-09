<?php

namespace App\Http\Controllers\Factory;

use App\Filters\FactoryFilter;
use App\Http\Controllers\Controller;
use App\Helpers\ResponseHelper;
use App\Http\Resources\Factory\FactoryProfileResource;
use App\Http\Resources\Factory\PublicFactoryResource;
use App\Models\Factory;
use App\Services\Factory\FactoryProfileService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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

    public function publicProfile(int $factoryId): JsonResponse
    {
        try {
            $factory = $this->factoryProfileService->getPublicFactoryDetails($factoryId);
            return ResponseHelper::success('messages.factory_fetched' , FactoryProfileResource::make($factory)->additional(['withDetails' => true]));
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('messages.factory_not_found');
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factory_details_fetch_failed', errors: $e->getMessage());
        }
    }

    public function publicFactoryList(Request $request): JsonResponse
    {
        try {
            $filters = new FactoryFilter($request);
            $factories = $this->factoryProfileService->getPublicFactoryList($filters);

            return ResponseHelper::success('messages.factories_fetched_successfully', PublicFactoryResource::collection($factories)->resource);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factories_fetch_failed', errors: $e->getMessage());
        }
    }
}