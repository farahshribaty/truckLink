<?php

namespace App\Http\Controllers\Factory;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Factory\StoreShipmentRequestRequest;
use App\Http\Requests\Factory\UpdateShipmentRequestRequest;
use App\Http\Resources\Factory\ShipmentRequestResource;
use App\Services\Factory\ShipmentRequestService;
use App\Filters\FactoryShipmentRequestFilter;
use App\Filters\FactoryMarketplaceFilter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ShipmentRequestController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(private ShipmentRequestService $shipmentRequestService) {}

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
        
        $result = $this->shipmentRequestService->store(auth('factory')->user(), $data);

        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);
        }

        return ResponseHelper::success($result['message'],new ShipmentRequestResource($result['data']));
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
        $data = $request->validated();

        if (isset($data['shipments']) && is_array($data['shipments'])) {
            foreach ($data['shipments'] as $key => $shipment) {
                $imageKey = "shipments.{$key}.image";
                if ($request->hasFile($imageKey)) {
                    $data['shipments'][$key]['image'] = $request->file($imageKey);
                }

                if (isset($shipment['id']) && !empty($shipment['id']) && is_numeric($shipment['id'])) {
                    $data['shipments'][$key]['id'] = (int) $shipment['id'];
                } else {
                    unset($data['shipments'][$key]['id']);
                }
            }
        }

        $result = $this->shipmentRequestService->update(auth('factory')->user(), $id, $data);

        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);
        }

        return ResponseHelper::success($result['message'],new ShipmentRequestResource($result['data']));
    }
   /**
     * Cancel an existing shipment request.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function cancel($id): JsonResponse
    {
        $result = $this->shipmentRequestService->cancel(auth('factory')->user(), $id);

        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);
        }

        return ResponseHelper::success($result['message'],new ShipmentRequestResource($result['data']));
    }

    /**
     * Remove the specified shipment request.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        $result = $this->shipmentRequestService->delete(auth('factory')->user(), $id);

        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);
        }

        return ResponseHelper::success($result['message']);
    }

    /**
     * Display the specified shipment request.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        $result = $this->shipmentRequestService->getById(auth('factory')->user(), $id);

        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);
        }

        return ResponseHelper::success($result['message'],new ShipmentRequestResource($result['data']));
    }

    /**
     * Display a listing of the shipment requests for the authenticated factory.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filter = new FactoryShipmentRequestFilter($request);
            $shipmentRequests = $this->shipmentRequestService->getAll(auth('factory')->user(), $filter);
            
            return ResponseHelper::success('messages.shipment_requests_fetched_successfully',ShipmentRequestResource::collection($shipmentRequests));
        } catch (\Exception $e) {
            return ResponseHelper::error(
                'messages.shipment_requests_fetch_failed',
                null,
                ['error_type' => 'shipment_requests_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Display a listing of the marketplace shipment requests.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function marketplace(Request $request): JsonResponse
    {
        try {
            $filter = new FactoryMarketplaceFilter($request);
            $shipmentRequests = $this->shipmentRequestService->getMarketplace($filter);
            
            return ResponseHelper::success(
                'messages.marketplace_requests_fetched_successfully',
                ShipmentRequestResource::collection($shipmentRequests)
            );
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.marketplace_requests_fetch_failed' , errors: $e->getMessage());
        }
    }
}