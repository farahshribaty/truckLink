<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Resources\NotificationResource;
use App\Notifications\SendPushNotification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NotificationController extends Controller
{
    // public function sendTest(Request $request)
    // {
    //     $user = auth('shipping')->user();
    //     $device = $user->deviceTokens()->first(); 
    
    //     if (!$device) {
    //         return response()->json(['error' => 'No device registered'], 400);
    //     }
    
    //     $user->notify(new SendPushNotification());
    
    //     return response()->json([
    //         'status' => 'success',
    //         'message' => 'تم إرسال الإشعار إلى الجهاز: ' . $device->device_id,
    //         'token' => $device->token
    //     ]);
    // }
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function getAllForCompany()
    {
        $company = auth('shipping')->user()->shippingCompany;
        $notifications = $this->notificationService->getForCompany($company);

        return ResponseHelper::success('company notifications', NotificationResource::collection($notifications));
    }

    public function getAllForFactory()
    {
        $factory = auth('factory')->user()->factory;
        $notifications = $this->notificationService->getForFactory($factory);

        return ResponseHelper::success('factory notifications', NotificationResource::collection($notifications));
    }

    public function getAllForAdmin()
    {
        $admin = auth('user')->user();
        $notifications = $this->notificationService->getForAdmin($admin);
        return ResponseHelper::success('admin notification', NotificationResource::collection($notifications));
    }
}
