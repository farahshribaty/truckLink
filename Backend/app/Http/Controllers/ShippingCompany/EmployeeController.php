<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\EmployeeRequest;
use App\Http\Resources\ShippingCompany\EmployeeResource;
use App\Models\ShippingCompanyUser;
use App\Services\ShippingCompany\EmployeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EmployeeController extends Controller
{
    public function __construct(protected EmployeeService $employeeService){}

    public function index(Request $request)
    {
        try {
            $manager = auth('shipping')->user();
            $employees = $this->employeeService->getAll($manager , $request);
            return ResponseHelper::success('messages.employees_fetched', EmployeeResource::collection($employees)->resource);

        } catch (\Exception $th) {
            return ResponseHelper::error('employees_fetch_failed', errors: $th->getMessage());
        }

    }
    public function show($id)
    {
        try {
            $manager = auth('shipping')->user();
            $employee = $this->employeeService->getOne($manager , $id);
            return ResponseHelper::success('messages.employee_fetched',new EmployeeResource($employee));

        } catch (\Exception $th) {
            return ResponseHelper::error('', errors: $th->getMessage());
        }
    }
    public function store(EmployeeRequest $request)
    {
        try {
            $manager = auth('shipping')->user();
            $employees = $this->employeeService->create($manager, $request->validated());
            return ResponseHelper::success('messages.employee_created',new EmployeeResource($employees));

        } catch (\Exception $th) {
            return ResponseHelper::error('messages.employee_creation_failed', errors: $th->getMessage());
        }
    }
    public function update(EmployeeRequest $request , $id)
    {
        try {
            $manager = auth('shipping')->user();
            $employee = $this->employeeService->update($manager, $id, $request->validated());
            return ResponseHelper::success('messages.employee_updated', new EmployeeResource($employee));
        } catch (\Exception $th) {
            return ResponseHelper::error('employee_update_failed', errors: $th->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $manager = auth('shipping')->user();
            $this->employeeService->delete($manager, $id);
            return ResponseHelper::success('messages.employee_deleted');
        } catch (\Exception $th) {
            return ResponseHelper::error('employee_deletion_failed', errors: $th->getMessage());
        }
    }
    public function changeStatus($id, $status)
    {
        try {
            $manager = auth('shipping')->user();
            $validated = Validator ::make(
                ['status' => $status],['status' => 'required|in:1,2,3,4'])->validate();
                
            $statusLabel = $this->employeeService->changeAccountStatus($manager, $id ,$status);
            return ResponseHelper::success('messages.account_status_'. strtoupper($statusLabel));
        } catch (\Exception $th) {
            return ResponseHelper::error('employee_status_update_failed', errors: $th->getMessage());
        }
    }

}
