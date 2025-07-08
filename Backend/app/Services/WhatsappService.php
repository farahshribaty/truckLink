<?php

namespace App\Services;

use App\Models\Trip;
use Illuminate\Support\Facades\Http;

class WhatsappService
{
    protected $instanceId;
    protected $token;
    protected $url;

    public function __construct()
    {
        $this->instanceId = env('ULTRAMSG_INSTANCE_ID');
        $this->token = env('ULTRAMSG_TOKEN');
        $this->url = "https://api.ultramsg.com/{$this->instanceId}/messages/chat";
    }

    public function sendMessage($to, $message)
    {
        $response = Http::asForm()->post($this->url, [
            'token'   => $this->token,
            'to'      => $to,
            'body'    => $message,
        ]);

        return $response->json();
    }

    public function sendTripLinkToDriver(Trip $trip): array
    {
        $phone = $trip->driver?->phone;
        if (!$phone) {
            throw new \Exception('messages.driver_number_not_found');
        }

        $link = "https://trucklink.com/{$trip->private_code}";
        $message = "📦 تم تعيينك على رحلة جديدة، تتبعها من هون: $link";

        return $this->sendMessage($phone, $message);
    }

    public function sendTripLinkToCustomer(Trip $trip)
    {
        foreach($trip->shipments as $shipment){
            if (!$shipment->shipmentRequest->receiver_phone) continue;

            $link = "https://trucklink.com/{$trip->public_code}";
            $message = "📦 مرحباً {$shipment->shipmentRequest->receiver_name}, تتبع شحنتك من خلال الرابط التالي: {$link}";
    
            $to = $shipment->shipmentRequest->receiver_phone;
            $result[] = $this->sendMessage($to, $message);
        }
        return $result;
    }

    public function sendGroupMessage($to , $message)
    {
        $response = Http::get("https://api.ultramsg.com/".env('ULTRAMSG_INSTANCE_ID')."/groups", [
            'token' => env('ULTRAMSG_TOKEN')
        ]);
        
        $groups = $response->json();
        
        dd($groups);
    }
}