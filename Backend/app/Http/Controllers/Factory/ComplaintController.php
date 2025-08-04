<?php

namespace App\Http\Controllers\Factory;

use App\Models\Complaint;
use App\Enums\ComplaintStatus;
use App\Filters\ComplaintFilter;
use App\Helpers\ResponseHelper;
use App\Services\ComplaintService;
use App\Http\Controllers\Controller;
use App\Http\Requests\ComplaintRequest;
use App\Http\Resources\ComplaintResource;
use App\Http\Resources\ComplaintMessageResource;
use App\Http\Resources\ComplaintTypeResource;
use App\Models\ComplaintType;
use Exception;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function __construct(protected ComplaintService $service) {}

    public function index(Request $request)
    {
        try{
            $filter = new ComplaintFilter($request);
            $factory_id = auth('factory')->user()->factory->id;
            $complaints = $this->service->getAllForFactory($factory_id , $filter);
            return ResponseHelper::success('messages.complaints_fetched', $complaints);
        }catch(Exception $e){
            return ResponseHelper::error('messages.complaints_fetch_failed', errors: $e->getMessage());
        }
    }

    public function store(ComplaintRequest $request)
    {
        try{
            $complaint = $this->service->createComplaint($request->validated(), auth('factory')->user()->factory);
            return ResponseHelper::success(data:ComplaintResource::make($complaint));
        }catch(Exception $e){
            return ResponseHelper::error(errors: $e->getMessage());
        }
    }

    public function show(Complaint $complaint)
    {
        return new ComplaintResource($complaint->load('rounds.messages'));
    }

    public function sendMessage(Complaint $complaint, SendComplaintMessageRequest $request)
    {
        $isComplainant = auth('factory')->user()->factory->id === $complaint->complainant_id;
        $message = $this->service->sendMessage($complaint, $request->validated(), auth()->user(), $isComplainant);
        return new ComplaintMessageResource($message);
    }

    public function updateStatus(Complaint $complaint, UpdateComplaintStatusRequest $request)
    {
        $status = ComplaintStatus::from($request->validated()['status']);
        $this->service->updateStatus($complaint, $status);
        return response()->json(['message' => 'Status updated']);
    }

    public function destroy(Complaint $complaint)
    {
        // TODO: authorize
        $complaint->delete();
        return response()->json(['message' => 'Complaint deleted']);
    }

    public function complaintTypes()
    {
        $types = ComplaintType::where('complainant_type' , 'factory')->get();
        return ResponseHelper::success('messages.success', ComplaintTypeResource::collection($types)->resource);
    }
}
