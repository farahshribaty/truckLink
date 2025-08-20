<?php

namespace App\Services;

use App\Http\Resources\NotificationResource;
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
}
