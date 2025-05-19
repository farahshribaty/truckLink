<?php

namespace App\Http\Controllers\Factory;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Factory\StoreShipmentRequestRequest;
use App\Http\Requests\Factory\UpdateShipmentRequestRequest;
use App\Http\Resources\Factory\ShipmentRequestResource;
use App\Services\Factory\ShipmentRequestService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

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
 * @return JsonResponse
 */
public function store(StoreShipmentRequestRequest $request): JsonResponse
{
    $data = $request->validated();
    
    if (isset($data['shipments']) && is_array($data['shipments'])) {
        foreach ($data['shipments'] as $key => $shipment) {
            $imageKey = "shipments.{$key}.image";
            if ($request->hasFile($imageKey)) {
                $data['shipments'][$key]['image'] = $request->file($imageKey);
            }
        }
    }
    
    return $this->shipmentRequestService->store(auth('factory')->user(), $data);
}

    /**
     * Update an existing shipment request.
     *
     * @param UpdateShipmentRequestRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(UpdateShipmentRequestRequest $request, $id): JsonResponse
    {
        return $this->shipmentRequestService->update(auth('factory')->user(), $id, $request->validated());
    }

    /**
     * Remove the specified shipment request.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        return $this->shipmentRequestService->delete(auth('factory')->user(), $id);
    }

    /**
     * Display the specified shipment request.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        return $this->shipmentRequestService->getById(auth('factory')->user(), $id);
    }

    /**
     * Display a listing of the shipment requests for the authenticated factory.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'type', 'is_express', 'per_page']);
        
        return $this->shipmentRequestService->getAll(auth('factory')->user(), $filters);
    }

    /**
     * Display a listing of the marketplace shipment requests.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function marketplace(Request $request): JsonResponse
    {
        $filters = $request->only(['type', 'is_express', 'city_id', 'per_page']);
        
        return $this->shipmentRequestService->getMarketplace($filters);
    }
}