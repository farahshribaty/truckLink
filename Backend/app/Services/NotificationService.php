<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Http\Resources\NotificationResource;
use App\Models\ShippingCompanyUser;
use App\Notifications\Auth\AccountStatusChangedNotification;
use Illuminate\Support\Facades\Auth;

class NotificationService
{
    public function getForCompany($company)
    {
        $user = $company->user; 
        return $user->notifications()->latest()->get();
    }

    public function getForFactory($factory)
    {
        $user = $factory->user; 
        return $user->notifications()->latest()->get();
    }

    public function getForAdmin($admin)
    {
        return $admin->notifications()->latest()->get();
    }

    public function releaseExpiredSuspensions()
    {
        $users = ShippingCompanyUser::where('account_status', AccountStatus::SUSPENDED->value)
            ->where('blocked_until', '<=', now())
            ->get();

        foreach ($users as $user) {
            $previousStatus = $user->previous_account_status ?? AccountStatus::ACTIVE->value;
            $user->update([
                'account_status' => $previousStatus,
                'blocked_until' => null,
            ]);

            $user->notify(new AccountStatusChangedNotification([
                'new_status' => 'Active',
                'message' => __('notifications.account_status_reactivated')
            ]));            
        }
    }

}
