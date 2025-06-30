<?php

namespace App\Http\Controllers;

use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class WhatsappController extends Controller
{
    protected $whatsapp;

    public function __construct(WhatsappService $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    public function send(Request $request)
    {
        $request->validate([
            'to' => 'required',
            'message' => 'required',
        ]);

        $response = $this->whatsapp->sendMessage($request->to, $request->message);

        return response()->json($response);
    }

    public function sendGroup(Request $request)
    {
        $request->validate([
            'to' => 'required',
            'message' => 'required',
        ]);

        $response = $this->whatsapp->sendGroupMessage($request->to, $request->message);

        return response()->json($response);
    }

    public function createInstance(Request $request)
    {
        $response = Http::asForm()->post('https://api.ultramsg.com/instance/create', [
            'token' => env('ULTRAMSG_TOKEN'),
            'name'  => $request->name,
        ]);

        return $response->json();
    }

    public function getQr(Request $request)
    {
        $url = "https://api.ultramsg.com/$request->instanceId/instance/qr";

        $response = Http::get($url, [
            'token' => $request->token,
        ]);

        return $response->json();
    }

    public function checkStatus(Request $request)
    {
        $url = "https://api.ultramsg.com/$request->instanceId/instance/status";

        $response = Http::get($url, [
            'token' => $request->token,
        ]);

        return $response->json();
    }
}
