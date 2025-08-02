<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Filters\TruckFilter;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\ShippingCompany\TruckService;
use App\Http\Requests\ShippingCompany\TruckRequest;
use App\Http\Resources\ShippingCompany\TruckResource;

class TruckController extends Controller
{
    public function __construct(protected TruckService $truckService) {}

    public function index(Request $request)
    {
        try {
            $filters = new TruckFilter($request);
            $company = auth('shipping')->user()->shippingCompany;
            $trucks = $this->truckService->getAll($company, $filters);
            return ResponseHelper::success('messages.trucks_fetched', TruckResource::collection($trucks)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.trucks_fetch_failed', errors: $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $truck = $this->truckService->getOne($company, $id);
            return ResponseHelper::success('messages.truck_fetched', new TruckResource($truck));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.truck_fetch_failed', errors: $e->getMessage());
        }
    }

    public function store(TruckRequest $request)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $truck = $this->truckService->create($company, $request->validated());
            return ResponseHelper::success('messages.truck_created', new TruckResource($truck));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.truck_creation_failed', errors: $e->getMessage());
        }
    }

    public function update(TruckRequest $request, $id)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $truck = $this->truckService->update($company, $id, $request->validated());
            return ResponseHelper::success('messages.truck_updated', new TruckResource($truck));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.truck_update_failed', errors: $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $this->truckService->delete($company, $id);
            return ResponseHelper::success('messages.truck_deleted');
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.truck_deletion_failed', errors: $e->getMessage());
        }
    }

    public function changeStatus($id, $status)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $statusLabel = $this->truckService->changeAccountStatus($company, $id, $status);
            return ResponseHelper::success('messages.truck_status_' . $statusLabel);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.truck_status_update_failed', errors: $e->getMessage());
        }
    }
}
