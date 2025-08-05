<?php

use App\Models\User;
use App\Notifications\SendPushNotification;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/realtime-broadcast', function () {
    return view('realtime-broadcast');
});
Route::get('/test-fcm', function () {
    $user = \App\Models\ShippingCompanyUser::find(4);
    $user->notify(new \App\Notifications\SendPushNotification());
    return 'Notification sent';
});

Route::get('/test-fcm-direct', function () {
    $token = 'cCy177s17OjECMcVIjgdoU:APA91bF4gZTSOPBstUDY9ZFlt_EQ48w8Qh3wFELA4PDpJDMr1Dwcrsymb2Zfno-INb4vs1LoRIu4v6y3z4IBQGMF2Z26dr0qySr8XalAxODPUeoemsEMq30'; // توكن حقيقي
    $serverKey = env('FIREBASE_SERVER_KEY'); // لازم تكون موجودة في .env

    $response = Http::withToken($serverKey)
        ->post('https://fcm.googleapis.com/fcm/send', [
            'to' => $token,
            'notification' => [
                'title' => 'اختبار مباشر',
                'body' => 'وصلتك؟',
            ],
            'data' => [
                'custom_data' => 'value',
            ]
        ]);

    return $response->json();
});
