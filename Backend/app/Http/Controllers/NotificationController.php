<?php

namespace App\Http\Controllers;

use App\Notifications\SendPushNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NotificationController extends Controller
{
    public function sendTest(Request $request)
    {
        $user = auth('shipping')->user();
        $device = $user->deviceTokens()->first(); 
    
        if (!$device) {
            return response()->json(['error' => 'No device registered'], 400);
        }
    
        $user->notify(new SendPushNotification());
    
        return response()->json([
            'status' => 'success',
            'message' => 'تم إرسال الإشعار إلى الجهاز: ' . $device->device_id,
            'token' => $device->token
        ]);
    }
}
