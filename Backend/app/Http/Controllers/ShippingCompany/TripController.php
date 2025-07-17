<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Enums\TripStatus;
use App\Filters\ShipmentsFilter;
use App\Filters\TripFilter;
use App\Helpers\ResponseHelper;
use App\Http\Requests\ShippingCompany\TripRequest;
use App\Http\Requests\ShippingCompany\UpdateTripStatusRequest;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use App\Http\Resources\ShippingCompany\TripResource;
use App\Models\Trip;
use App\Services\ShippingCompany\TripService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;

class TripController
{
    public function __construct(protected TripService $tripService) {}

    public function index(Request $request)
    {
        try {
            $filters =new TripFilter($request);
            $company = auth('shipping')->user()->shippingCompany;
            $trips = $this->tripService->getAll($company , $filters);
            return ResponseHelper::success('messages.trips_fetched', TripResource::collection($trips)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.trips_fetch_failed', errors: $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $trip = $this->tripService->getOne($company, $id);
            return ResponseHelper::success('messages.trip_fetched', new TripResource($trip));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.trip_fetch_failed', errors: $e->getMessage());
        }
    }

    public function store(TripRequest $request)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $trip = $this->tripService->create($company, $request->validated());
            return ResponseHelper::success('messages.trip_created', new TripResource($trip));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.trip_creation_failed', errors: $e->getMessage());
        }
    }

    public function update(TripRequest $request, $id)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $trip = Trip::where('shipping_company_id', $company->id)->findOrFail($id);

            $trip = $this->tripService->update($trip, $company, $request->validated());

            return ResponseHelper::success('messages.trip_updated', new TripResource($trip));
        }catch (ModelNotFoundException $e) {
            throw ValidationException::withMessages(['trip' => __('messages.trip_not_found'),]);
        }
         catch (\Exception $e) {
            return ResponseHelper::error('messages.trip_update_failed', errors: $e->getMessage());
        }
    }

    public function changeStatus(UpdateTripStatusRequest $updateRequest , $tripId)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $trip = $this->tripService->changeTripStatusWithEffects($company ,$tripId, $updateRequest->enum('status' , TripStatus::class) , $updateRequest->checkpoint_id);
            return ResponseHelper::success(data:TripResource::make($trip));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.trip_status_update_failed', errors: $e->getMessage());
        }
    }

    public function tripShipments(int $tripId , Request $request)
    {
        try {
            $filters = new ShipmentsFilter($request);
            $company = auth('shipping')->user()->shippingCompany;
            $shipments = $this->tripService->allShipments($company , $tripId , $filters);
            return ResponseHelper::success('messages.trips_fetched', ShipmentResource::collection($shipments)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.trips_fetch_failed', errors: $e->getMessage());
        }
    }

}