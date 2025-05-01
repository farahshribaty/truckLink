<?php

namespace App\Http\Controllers\Factory;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Factory\StoreShipmentRequestRequest;
use App\Http\Requests\Factory\UpdateShipmentRequestRequest;
use App\Http\Resources\Factory\ShipmentRequestResource;
use App\Services\Factory\ShipmentRequestService;
use Illuminate\Http\Request;

class ShipmentRequestController extends Controller
{
    /**
     * The shipment request service instance.
     */
    private $shipmentRequestService;

    /**
     * Create a new controller instance.
     *
     * @param ShipmentRequestService $shipmentRequestService
     */
    public function __construct(ShipmentRequestService $shipmentRequestService)
    {
        $this->shipmentRequestService = $shipmentRequestService;
    }

    /**
     * Store a newly created shipment request.
     *
     * @param StoreShipmentRequestRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreShipmentRequestRequest $request)
    {
        $user = auth()->user();
        
        try {
            $shipmentRequest = $this->shipmentRequestService->store($user, $request->validated());
            
            return ResponseHelper::success(
                'messages.shipment_request_created',
                ['shipment_request' => new ShipmentRequestResource($shipmentRequest)]
            );
        } catch (\Exception $e) {
            return ResponseHelper::error($e->getMessage());
        }
    }

    /**
     * Update an existing shipment request.
     *
     * @param UpdateShipmentRequestRequest $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateShipmentRequestRequest $request, $id)
    {
        $user = auth()->user();
        
        try {
            $shipmentRequest = $this->shipmentRequestService->update($user, $id, $request->validated());
            
            return ResponseHelper::success(
                'messages.shipment_request_updated',
                ['shipment_request' => new ShipmentRequestResource($shipmentRequest)]
            );
        } catch (\Exception $e) {
            return ResponseHelper::error($e->getMessage());
        }
    }

    /**
     * Remove the specified shipment request.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $user = auth()->user();
        
        try {
            $this->shipmentRequestService->delete($user, $id);
            
            return ResponseHelper::success('messages.shipment_request_deleted');
        } catch (\Exception $e) {
            return ResponseHelper::error($e->getMessage());
        }
    }

    /**
     * Display the specified shipment request.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $user = auth()->user();
        
        try {
            $shipmentRequest = $this->shipmentRequestService->getById($user, $id);
            
            return ResponseHelper::success(
                'messages.shipment_request_details',
                ['shipment_request' => new ShipmentRequestResource($shipmentRequest)]
            );
        } catch (\Exception $e) {
            return ResponseHelper::error($e->getMessage());
        }
    }

    /**
     * Display a listing of the shipment requests for the authenticated factory.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $filters = $request->only(['status', 'type', 'is_express']);
        
        $shipmentRequests = $this->shipmentRequestService->getAll($user, $filters);
        
        return ResponseHelper::success(
            'messages.shipment_requests_list',
            ['shipment_requests' => ShipmentRequestResource::collection($shipmentRequests)]
        );
    }

    /**
     * Display a listing of the marketplace shipment requests.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function marketplace(Request $request)
    {
        $filters = $request->only(['type', 'is_express', 'city_id']);
        
        $shipmentRequests = $this->shipmentRequestService->getMarketplace($filters);
        
        return ResponseHelper::success(
            'messages.marketplace',
            ['shipment_requests' => ShipmentRequestResource::collection($shipmentRequests)]
        );
    }
}