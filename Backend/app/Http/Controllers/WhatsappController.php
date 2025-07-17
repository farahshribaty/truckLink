<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\Trip;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Services\WhatsappService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use App\Http\Requests\SendTripLinkRequest;

class WhatsappController extends Controller
{
    public function __construct(protected WhatsappService $whatsappService){}

    public function send(Request $request)
    {
        $request->validate([
            'to' => 'required',
            'message' => 'required',
        ]);

        $response = $this->whatsappService->sendMessage($request->to, $request->message);

        return response()->json($response);
    }

    public function sendToDriver(SendTripLinkRequest $request): JsonResponse
    {
        try{
            $trip = Trip::findOrFail($request->trip_id);
            $result = $this->whatsappService->sendTripLinkToDriver($trip);
            return ResponseHelper::success('messages.Link_sent' , $result);
        }catch(Exception $e){
            return ResponseHelper::error(errors: $e->getMessage());
        }
    }

    public function sendToCustomer(SendTripLinkRequest $request): JsonResponse
    {
        try{
            $trip = Trip::with('shipments.shipmentRequest')->find($request->trip_id);
            $result = $this->whatsappService->sendTripLinkToCustomer($trip);
            return ResponseHelper::success('messages.Link_sent' , $result);
        }catch(Exception $e){
            return ResponseHelper::error(errors: $e->getMessage());
        }
    }

    public function sendGroup(Request $request)
    {
        $request->validate([
            'to' => 'required',
            'message' => 'required',
        ]);

        $response = $this->whatsappService->sendGroupMessage($request->to, $request->message);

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
