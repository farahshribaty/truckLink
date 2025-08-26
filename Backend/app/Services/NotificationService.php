<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Filters\NotificationFilter;
use App\Models\ShippingCompanyUser;
use App\Notifications\Auth\AccountStatusChangedNotification;

class NotificationService
{
    public function getForCompany($company, NotificationFilter $filter)
    {
        $user = $company->user;
        $query = $user->notifications()->getQuery(); 
        return $filter->apply($query)->paginate($filter->perPage());
    }

    public function getForFactory($factory, NotificationFilter $filter)
    {
        $user = $factory->user;
        $query = $user->notifications()->getQuery();
        return $filter->apply($query)->paginate($filter->perPage());
    }

    public function getForAdmin($admin, NotificationFilter $filter)
    {
        $query = $admin->notifications()->getQuery();
        return $filter->apply($query)->paginate($filter->perPage());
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
