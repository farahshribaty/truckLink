<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Enums\ComplaintStatus;
use App\Filters\ComplaintFilter;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ComplaintMessageRequest;
use App\Http\Requests\ComplaintRequest;
use App\Http\Requests\UpdateComplaintStatusRequest;
use App\Http\Resources\ComplaintMessageResource;
use App\Http\Resources\ComplaintResource;
use App\Http\Resources\ComplaintTypeResource;
use App\Models\Complaint;
use App\Models\ComplaintType;
use App\Services\ComplaintService;
use Exception;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function __construct(protected ComplaintService $service) {}

    public function index(Request $request)
    {
        try{
            $filter = new ComplaintFilter($request);
            $filter->setUser(auth('shipping')->user());
            $company_id = auth('shipping')->user()->shippingCompany->id;
            $complaints = $this->service->getAllForCompany($company_id , $filter);
            return ResponseHelper::success('messages.complaints_fetched', $complaints);
        }catch(Exception $e){
            return ResponseHelper::error('messages.complaints_fetch_failed' ,errors: $e->getMessage());
        }
    }

    public function show(Complaint $complaint)
    {
        try{
            $this->authorize('interact', $complaint);
            return ResponseHelper::success('messages.complaint_fetched',ComplaintResource::make($complaint->load('rounds.messages', 'type', 'complainant', 'defendant')));
        }catch(Exception $e){
            return ResponseHelper::error('messages.complaint_fetch_failed' ,errors: $e->getMessage());
        }
    }

    public function store(ComplaintRequest $request)
    {
        try{
            $complaint = $this->service->createComplaint($request->validated(), auth('shipping')->user()->shippingCompany);
            return ResponseHelper::success('messages.complaint_created', ComplaintResource::make($complaint));
        }catch(Exception $e){
            return ResponseHelper::error('messages.complaint_creation_failed' ,errors: $e->getMessage());
        }
    }

    public function sendMessage(Complaint $complaint, ComplaintMessageRequest $request)
    {
        try{
            $this->authorize('interact', $complaint);
            $isComplainant = (auth('shipping')->user()->shippingCompany->id === $complaint->complainant_id && $complaint->complainant_type == 'App\Models\ShippingCompany');
            $message = $this->service->sendMessage($complaint, $request->validated(), auth('shipping')->user()->shippingCompany, $isComplainant);
            return ResponseHelper::success(data: ComplaintMessageResource::make($message));
        }catch(Exception $e){
            return ResponseHelper::error(errors: $e->getMessage());
        }
    }

    public function updateStatus(Complaint $complaint, UpdateComplaintStatusRequest $request)
    {
        try{
            $this->authorize('updateStatus', $complaint);
            $status = ComplaintStatus::from($request->validated()['status']);
            $this->service->updateStatus($complaint, $status);
            return ResponseHelper::success('messages.complaint_updated');
        }catch(Exception $e){
            return ResponseHelper::error('messages.complaint_update_failed' ,errors: $e->getMessage());
        }
    }

    public function complaintTypes()
    {
        $types = ComplaintType::where('complainant_type' , 'shipping_company')->get();
        return ResponseHelper::success('messages.success', ComplaintTypeResource::collection($types)->resource);
    }

}