<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Filters\TripFilter;
use App\Http\Resources\ShippingCompany\TripResource;
use App\Models\ShippingCompany;
use App\Services\ShippingCompany\TripService;
use Illuminate\Http\Request;
use App\Models\Trip;

class TripController
{
    public function __construct(protected TripService $tripService) {}

    public function index(Request $request)
    {
        try {
            $filters = new \App\Filters\TripFilter($request);
            $trips = \App\Models\Trip::with('truck','driver','shippingCompany:id,company_name,company_image','startCity','endCity', 'checkpoints.city');
            $trips = $filters->apply($trips)->paginate($filters->perPage());
            return \App\Helpers\ResponseHelper::success('messages.trips_fetched', \App\Http\Resources\ShippingCompany\TripResource::collection($trips)->resource);
        } catch (\Exception $e) {
            return \App\Helpers\ResponseHelper::error('messages.trips_fetch_failed', errors: $e->getMessage());
        }
    }

    // جلب تفاصيل رحلة معينة
    public function show(Request $request, $id)
    {
        try {
            $trip = \App\Models\Trip::with('truck','driver','shippingCompany:id,company_name,company_image','startCity','endCity', 'checkpoints.city')->find($id);
            if (!$trip) {
                return \App\Helpers\ResponseHelper::error('messages.trip_not_found', errors: 'Trip not found');
            }
            return \App\Helpers\ResponseHelper::success('messages.trip_fetched', new \App\Http\Resources\ShippingCompany\TripResource($trip));
        } catch (\Exception $e) {
            return \App\Helpers\ResponseHelper::error('messages.trip_fetch_failed', errors: $e->getMessage());
        }
    }
} 