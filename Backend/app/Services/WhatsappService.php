<?php

namespace App\Services;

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

    public function sendGroupMessage($to , $message)
    {
        $response = Http::get("https://api.ultramsg.com/".env('ULTRAMSG_INSTANCE_ID')."/groups", [
            'token' => env('ULTRAMSG_TOKEN')
        ]);
        
        $groups = $response->json();
        
        dd($groups);
    }
}