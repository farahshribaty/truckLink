<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\Factory;
use App\Models\FactoryUser;
use App\Models\Shipment;
use App\Models\ShippingCompany;
use App\Models\ShippingCompanyUser;
use App\Models\User;
use App\Notifications\Auth\UploadDocumentsReminder;
use App\Notifications\Complaint\ComplaintEscalatedNotification;
use App\Notifications\Complaint\ComplaintResponseReminder;
use App\Notifications\Shipment\ShipmentAssignmentReminder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ReminderService
{
    public function sendUploadDocumentReminders(): void
    {
        $factories = FactoryUser::whereHas('factory' , function($query){
            $query->whereDoesntHave('verificationRequests');
        })->get();

        foreach ($factories as $factory) {
            $factory->notify(new UploadDocumentsReminder($factory->first_name . ' ' . $factory->last_name));
        }

        $shippings = ShippingCompanyUser::whereHas('shippingCompany' , function($query){
            $query->whereDoesntHave('verificationRequest');
        })->get();

        foreach ($shippings as $shipping) {
            $shipping->notify(new UploadDocumentsReminder($shipping->first_name));
        }
    }

    public function sendUnassignedOrderReminders(): void
    {
        $orders = Shipment::whereNull('trip_id')
            ->where('created_at', '<=', Carbon::now()->subDay())
            ->with('shippingCompany.user')
            ->get();

        foreach ($orders as $order) {
            $user = $order->shippingCompany?->user;
            if ($user) {
                $user->notify(new ShipmentAssignmentReminder($order->id));
            } else {
                Log::warning("Shipment {$order->id} has no user to notify. ShippingCompany ID: {$order->shipping_company_id}");                
            }
        }
    }

    public function sendPendingComplaintReminders(): void
    {
        $pendingComplaints = Complaint::where('status', ComplaintStatus::Pending->value)
            ->where('created_at', '<=', Carbon::now()->subDay())
            ->with('defendant')
            ->get();

        foreach ($pendingComplaints as $complaint) {
            $defendant = $complaint->defendant;

            if (!$defendant) {
                Log::warning("Complaint {$complaint->id} has no defendant.");
                continue;
            }

            $responsibleUser = null;

            if ($complaint->defendant_type === ShippingCompany::class) {
                $responsibleUser = $defendant->user; 
            } elseif ($complaint->defendant_type === Factory::class) {
                $responsibleUser = $defendant->user; 
            }

            if ($responsibleUser) {
                $responsibleUser->notify(new ComplaintResponseReminder($complaint));
            } else {
                Log::warning("Complaint {$complaint->id} defendant has no user.");
            }
        }
    }


    public function escalateUnansweredComplaints(): void
    {
        $escalatedComplaints = Complaint::where('status', ComplaintStatus::Pending->value)
            ->where('created_at', '<=', Carbon::now()->subDays(2))
            ->get();

        foreach ($escalatedComplaints as $complaint) {
            $complaint->status = ComplaintStatus::Escalated->value;
            $complaint->save();

            $adminUsers = User::get();
            foreach ($adminUsers as $admin) {
                $admin->notify(new ComplaintEscalatedNotification($complaint));
            }
        }
    }
}
