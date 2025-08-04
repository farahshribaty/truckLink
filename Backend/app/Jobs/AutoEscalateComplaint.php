<?php

namespace App\Jobs;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AutoEscalateComplaint implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        Complaint::where('status', ComplaintStatus::InProgress)
            ->where('current_round_start_date', '<=', now()->subDays(2))
            ->get()
            ->each(function ($complaint) {
                $complaint->status = ComplaintStatus::Escalated;
                $complaint->rounds()->latest('round_number')->first()?->update(['end_date' => now()]);
                $complaint->save();
            });
    }
}
