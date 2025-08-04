<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ComplaintRequest;
use App\Http\Resources\ComplaintResource;
use App\Http\Resources\ComplaintTypeResource;
use App\Models\ComplaintType;
use App\Services\ComplaintService;
use Exception;

class ComplaintController extends Controller
{
    public function __construct(protected ComplaintService $service) {}

    public function index()
    {
        $company_id = auth('shipping')->user()->shippingCompany->id;
        $complaints = $this->service->getAllForCompany($company_id);
        return ResponseHelper::success('messages.success', $complaints);
    }

    public function store(ComplaintRequest $request)
    {
        try{
            $complaint = $this->service->createComplaint($request->validated(), auth('shipping')->user()->shippingCompany);
            return ResponseHelper::success(data: ComplaintResource::make($complaint));
        }catch(Exception $e){
            return ResponseHelper::error(errors: $e->getMessage());
        }
    }

    public function complaintTypes()
    {
        $types = ComplaintType::where('complainant_type' , 'shipping_company')->get();
        return ResponseHelper::success('messages.success', ComplaintTypeResource::collection($types)->resource);
    }

}