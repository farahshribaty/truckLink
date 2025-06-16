<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Filters\DriverFilter;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\ShippingCompany\DriverService;
use App\Http\Requests\ShippingCompany\DriverRequest;
use App\Http\Resources\ShippingCompany\DriverResource;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    public function __construct(protected DriverService $driverService){}

    public function index(Request $request)
    {
        try {
            $filters = new DriverFilter($request);
            $company = auth('shipping')->user()->shippingCompany;
            $drivers   = $this->driverService->getAll($company, $filters);
            return ResponseHelper::success('messages.drivers_fetched', DriverResource::collection($drivers)->resource);

        } catch (\Exception $th) {
            return ResponseHelper::error('messages.drivers_fetch_failed', errors: $th->getMessage());
        }

    }
    public function show($id)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $driver  = $this->driverService->getOne($company, $id);
            return ResponseHelper::success('messages.driver_fetched',new DriverResource($driver));

        } catch (\Exception $th) {
            return ResponseHelper::error('messages.driver_fetch_failed', errors: $th->getMessage());
        }
    }
    public function store(DriverRequest $request)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $driver  = $this->driverService->create($company, $request->validated());
            return ResponseHelper::success('messages.driver_created',new DriverResource($driver));

        } catch (\Exception $th) {
            return ResponseHelper::error('messages.driver_creation_failed', errors: $th->getMessage());
        }
    }
    public function update(DriverRequest $request , $id)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $driver  = $this->driverService->update($company, $id, $request->validated());
            return ResponseHelper::success('messages.driver_updated', new DriverResource($driver));
        } catch (\Exception $th) {
            return ResponseHelper::error('messages.driver_update_failed', errors: $th->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $this->driverService->delete($company, $id);
            return ResponseHelper::success('messages.driver_deleted');
        } catch (\Exception $th) {
            return ResponseHelper::error('messages.driver_deletion_failed', errors: $th->getMessage());
        }
    }
    public function changeStatus($id, $status)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;                
            $statusLabel = $this->driverService->changeAccountStatus($company, $id ,$status);
            return ResponseHelper::success('messages.driver_account_status_'. $statusLabel);
        } catch (\Exception $th) {
            return ResponseHelper::error('messages.driver_status_update_failed', errors: $th->getMessage());
        }
    }
}
