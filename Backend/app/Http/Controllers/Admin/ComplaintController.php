<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Filters\ComplaintFilter;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateComplaintStatusRequest;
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
            $complaints = $this->service->getAllForAdmin($filter);
            return ResponseHelper::success('messages.complaints_fetched', $complaints);
        }catch(Exception $e){
            return ResponseHelper::error('messages.complaints_fetch_failed', errors: $e->getMessage());
        }
    }

    public function show(Complaint $complaint)
    {
        try{
            return ResponseHelper::success('messages.complaint_fetched',ComplaintResource::make($complaint->load('rounds.messages', 'type', 'complainant', 'defendant')));
        }catch(Exception $e){
            return ResponseHelper::error('messages.complaint_fetch_failed' ,errors: $e->getMessage());
        }
    }

    public function updateStatus(Complaint $complaint, UpdateComplaintStatusRequest $request)
    {
        try{
            $status = ComplaintStatus::from($request->validated()['status']);
            $this->service->updateStatus($complaint, $status);
            return ResponseHelper::success('messages.complaint_updated');
        }catch(Exception $e){
            return ResponseHelper::error('messages.complaint_update_failed' ,errors: $e->getMessage());
        }
    }

    public function complaintTypes()
    {
        $types = ComplaintType::all();
        return ResponseHelper::success('messages.success', ComplaintTypeResource::collection($types)->resource);
    }

    public function destroy(Complaint $complaint)
    {
        $complaint->delete();
        return response()->json(['message' => 'Complaint deleted']);
    }
}
