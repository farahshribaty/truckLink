<?php

namespace App\Console\Commands;

use App\Models\FactoryUser;
use Carbon\Carbon;
use Illuminate\Console\Command;

class UnblockExpiredAccounts extends Command
{
    protected $signature = 'accounts:unblock-expired';
    protected $description = 'Unblock users whose suspension period has expired';

    public function handle()
    {
        $now = Carbon::now();

        $users = FactoryUser::where('account_status', 'suspended')
            ->whereNotNull('blocked_until')
            ->where('blocked_until', '<=', $now)
            ->get();

        foreach ($users as $user) {
            $user->update([
                'account_status' => 'active',
                'blocked_until' => null,
            ]);

            $this->info("Unblocked user: {$user->id}");
        }

        return Command::SUCCESS;
    }
}
