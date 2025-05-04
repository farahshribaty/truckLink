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
        return $this->shipmentRequestService->store(auth()->user(), $request->validated());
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
        return $this->shipmentRequestService->update(auth()->user(), $id, $request->validated());
    }

    /**
     * Remove the specified shipment request.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        return $this->shipmentRequestService->delete(auth()->user(), $id);
    }

    /**
     * Display the specified shipment request.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        return $this->shipmentRequestService->getById(auth()->user(), $id);
    }

    /**
     * Display a listing of the shipment requests for the authenticated factory.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'type', 'is_express']);
        
        return $this->shipmentRequestService->getAll(auth()->user(), $filters);
    }

    /**
     * Display a listing of the marketplace shipment requests.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function marketplace(Request $request): JsonResponse
    {
        $filters = $request->only(['type', 'is_express', 'city_id']);
        
        return $this->shipmentRequestService->getMarketplace($filters);
    }
}