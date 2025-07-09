<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Models\Factory;
use App\Http\Resources\Admin\FactoryResource;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;

class FactoryController
{
    public function index(Request $request)
    {
        $factories = Factory::with('addresses.city')->paginate($request->get('per_page', 15));
        return ResponseHelper::success('messages.factories_fetched', \App\Http\Resources\Factory\PublicFactoryResource::collection($factories)->resource);
    }

    public function show($id)
    {
        $factory = Factory::with('addresses.city', 'user')->find($id);
        if (!$factory) {
            return ResponseHelper::error('messages.factory_not_found', errors: 'Factory not found');
        }
        return ResponseHelper::success('messages.factory_fetched', (new \App\Http\Resources\Factory\PublicFactoryResource($factory))->additional(['withDetails' => true]));
    }
} 