<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Models\Factory;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Http\Resources\Factory\FactoryProfileResource;
use App\Http\Resources\Factory\PublicFactoryResource;
use App\Services\Factory\FactoryProfileService;

class FactoryController
{
    public function __construct(protected FactoryProfileService $factoryProfileService){}

    public function index(Request $request)
    {
        $factories = Factory::with('addresses.city')->paginate($request->get('per_page', 15));
        return ResponseHelper::success('messages.factories_fetched', PublicFactoryResource::collection($factories)->resource);
    }

    public function show($factoryId)
    {
        $factory = $this->factoryProfileService->getPublicFactoryDetails($factoryId);
        if (!$factory) {
            return ResponseHelper::error('messages.factory_not_found', errors: 'Factory not found');
        }
        return ResponseHelper::success('messages.factory_fetched', (new FactoryProfileResource($factory))->additional(['withDetails' => true]));
    }
} 