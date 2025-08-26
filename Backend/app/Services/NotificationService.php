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
        return $filter->apply(
            $this->notificationsForUser($company->user)
        )->paginate(request('per_page', 10));
    }

    public function getForFactory($factory, NotificationFilter $filter)
    {
        return $filter->apply(
            $this->notificationsForUser($factory->user)
        )->paginate(request('per_page', 10));
    }

    public function getForAdmin($admin, NotificationFilter $filter)
    {
        return $filter->apply(
            $this->notificationsForUser($admin)
        )->paginate(request('per_page', 10));
    }

    protected function notificationsForUser($user): \Illuminate\Database\Eloquent\Builder
    {
        return \App\Models\Notification::query()
            ->where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user));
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
