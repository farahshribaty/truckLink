<?php

namespace App\Http\Controllers;

use App\Filters\NotificationFilter;
use App\Helpers\ResponseHelper;
use App\Http\Resources\NotificationResource;
use App\Notifications\SendPushNotification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NotificationController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function getAllForCompany()
    {
        $company = auth('shipping')->user()->shippingCompany;
        $filter = new NotificationFilter(request());
        $notifications = $this->notificationService->getForCompany($company , $filter);

        return ResponseHelper::success('company notifications', NotificationResource::collection($notifications));
    }

    public function getAllForFactory()
    {
        $factory = auth('factory')->user()->factory;
        $filter = new NotificationFilter(request());
        $notifications = $this->notificationService->getForFactory($factory , $filter);

        return ResponseHelper::success('factory notifications', NotificationResource::collection($notifications));
    }

    public function getAllForAdmin()
    {
        $admin = auth('user')->user();
        $filter = new NotificationFilter(request());
        $notifications = $this->notificationService->getForAdmin($admin , $filter);
        return ResponseHelper::success('admin notification', NotificationResource::collection($notifications));
    }
}
