<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Enums\ShipmentStatus;
use App\Filters\ComplaintFilter;
use App\Http\Resources\ComplaintResource;
use App\Models\Complaint;
use App\Models\ComplaintMessage;
use App\Models\Factory;
use App\Models\Shipment;
use App\Models\ShippingCompany;
use App\Models\User;
use App\Notifications\Complaint\ComplaintStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use ParagonIE\Sodium\Compat;

class ComplaintService
{
    public function createComplaint(array $data, $user): Complaint
    {
        $existing = Complaint::where([
            'complainant_id' => $user->id,
            'complainant_type' => get_class($user),
            'shipment_id' => $data['shipment_id'],
        ])
        ->where('defendant_id', $this->resolveDefendant($user, $data['shipment_id']))
        ->where('defendant_type', $this->resolveDefendantType($user, $data['shipment_id']))
        ->whereNotIn('status', [ComplaintStatus::Solved, ComplaintStatus::Escalated])
        ->first();
        
        if ($existing) {
            throw ValidationException::withMessages([
                'shipment_id' => __('messages.complaint_already_exists')
            ]);
        }
        $shipment = Shipment::with('shipmentRequest')->findOrFail($data['shipment_id']);
        if ($user instanceof \App\Models\Factory) {
            if ($shipment->shipmentRequest->factory_id !== $user->id) {
                throw ValidationException::withMessages([
                    'shipment_id' => __('messages.shipment_not_found',['id' => $shipment->id])
                ]);
            }
        }
        
        if ($user instanceof \App\Models\ShippingCompany) {
            if ($shipment->shipping_company_id !== $user->id) {
                throw ValidationException::withMessages([
                    'shipment_id' => __('messages.shipment_not_found',['id' => $shipment->id])
                ]);
            }
        }
        
        return DB::transaction(function () use ($data, $user , $shipment) {
            $complaint = Complaint::create([
                ...$data,
                'complainant_id' => $user->id,
                'complainant_type' => get_class($user),
                'defendant_id' => $this->resolveDefendant($user,$data['shipment_id']),
                'defendant_type' => $this->resolveDefendantType($user,$data['shipment_id']),
                'status' => ComplaintStatus::Pending,
                'current_round_start_date' => now(),
            ]);

            $round = $complaint->rounds()->create([
                'round_number' => 1,
                'start_date' => now()
            ]);

            $complaint->messages()->create([
                'round_id' => $round->id,
                'sender_id' => $user->id,
                'sender_type' => get_class($user),
                'message' => $data['description'],
                'is_complainant' => true,
            ]);

            $complaint->update([
                'current_round_number' => $round->round_number,
            ]);
            $shipment->update(['shipment_status' , ShipmentStatus::SUSPENDED->value]);
            return $complaint;
        });
    }

    public function sendMessage(Complaint $complaint, array $data, $user, bool $isComplainant): ComplaintMessage
    {
        $currentRound = $complaint->rounds()->latest('round_number')->first();

        if (!$isComplainant && $complaint->status === ComplaintStatus::Pending) {
            $complaint->update(['status' => ComplaintStatus::InProgress]);
        }

        if ($isComplainant && $complaint->status === ComplaintStatus::InProgress) {
            $currentRound->update(['end_date' => now()]);
            $newRound = $complaint->rounds()->create([
                'round_number' => $complaint->current_round_number + 1,
                'start_date' => now()
            ]);
            $complaint->update([
                'current_round_number' => $newRound->round_number,
                'current_round_start_date' => now()
            ]);
            $currentRound = $newRound;
        }

        return $complaint->messages()->create([
            'round_id' => $currentRound->id,
            'sender_id' => $user->id,
            'sender_type' => get_class($user),
            'message' => $data['message'] ?? null,
            'image' => isset($data['image']) ? $data['image']->store('complaint_messages', 'public') : null,
            'is_complainant' => $isComplainant,
        ]);
    }

    public function updateStatus(Complaint $complaint, ComplaintStatus $status): void
    {
        if($complaint->status === ComplaintStatus::Pending){
            throw ValidationException::withMessages([ 'status' => __('messages.complaint_status_update_waiting_response')]);
        }
        if (in_array($status, [ComplaintStatus::Solved, ComplaintStatus::Escalated])) {
            $complaint->rounds()->latest('round_number')->first()?->update([
                'end_date' => now()
            ]);
        }

        $complaint->update(['status' => $status]);
        $this->notifyComplaintParties($complaint, $status);
    }

    private function notifyComplaintParties(Complaint $complaint): void
    {
        $notification = new ComplaintStatusChangedNotification($complaint);

        if ($complaint->complainant?->user) {
            $complaint->complainant->user->notify($notification);
        }

        if ($complaint->defendant?->user) {
            $complaint->defendant->user->notify($notification);
        }

        $admins = User::get();
        foreach ($admins as $admin) {
            $admin->notify($notification);
        }
    }


    private function resolveDefendant($user,$shipmentId)
    {
        if(get_class($user) == 'App\\Models\\Factory')
        {
            $shipment = Shipment::where('id' , $shipmentId)->first();
            return $shipment->shipping_company_id; 
        }else if(get_class($user) == 'App\\Models\\ShippingCompany')
        {
            $shipment = Shipment::where('id' , $shipmentId)->with('shipmentRequest')->first();
            return $shipment->shipmentRequest->factory_id; 
        }
    }

    private function resolveDefendantType($user,$shipmentId)
    {
        if(get_class($user) === 'App\\Models\\Factory')
        {
            return 'App\\Models\\ShippingCompany';

        }else if(get_class($user) === 'App\\Models\\ShippingCompany')
        {
            return 'App\\Models\\Factory';
        }
    }

    public function getAllForFactory(int $factory_id , ComplaintFilter $filter)
    {
        $baseQuery = Complaint::query()
        ->where(function ($query) use ($factory_id) {
            $query->where(function ($q) use ($factory_id) {
                $q->where('complainant_type', Factory::class)
                  ->where('complainant_id', $factory_id);
            })->orWhere(function ($q) use ($factory_id) {
                $q->where('defendant_type', Factory::class)
                  ->where('defendant_id', $factory_id);
            });
        })
        ->with(['type', 'complainant', 'defendant']);
        $baseQuery = $filter->apply($baseQuery);
        
        return [
            'pending' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::Pending)->get()),
            'in_progress' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::InProgress)->get()),
            'escalated' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::Escalated)->get()),
            'solved' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::Solved)->get()),
        ]; 
    }

    public function getAllForCompany(int $company_id , ComplaintFilter $filter)
    {
        $baseQuery = Complaint::query()
        ->where(function ($query) use ($company_id) {
            $query->where(function ($q) use ($company_id) {
                $q->where('complainant_type', ShippingCompany::class)
                  ->where('complainant_id', $company_id);
            })->orWhere(function ($q) use ($company_id) {
                $q->where('defendant_type', ShippingCompany::class)
                  ->where('defendant_id', $company_id);
            });
        })
        ->with(['type', 'complainant', 'defendant']);
        $baseQuery = $filter->apply($baseQuery);

        return [
            'pending' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::Pending)->get()),
            'in_progress' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::InProgress)->get()),
            'escalated' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::Escalated)->get()),
            'solved' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::Solved)->get()),
        ];        
    }
    public function getAllForAdmin(ComplaintFilter $filter)
    {
        $baseQuery = Complaint::with(['type', 'complainant', 'defendant']);
        $baseQuery = $filter->apply($baseQuery);

        return [
            'pending' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::Pending)->get()),
            'in_progress' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::InProgress)->get()),
            'escalated' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::Escalated)->get()),
            'solved' => ComplaintResource::collection((clone $baseQuery)->where('status', ComplaintStatus::Solved)->get()),
        ];  
    }
}
