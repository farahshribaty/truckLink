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
use Exception;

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
        $factoryUser = auth('factory')->user();
        $factoryId = null;
        if ($factoryUser) {
            if (isset($factoryUser->factory_id) && $factoryUser->factory_id) {
                $factoryId = $factoryUser->factory_id;
            } elseif ($factoryUser->employeeOf) {
                $factoryId = $factoryUser->employeeOf->id;
            } elseif ($factoryUser->factory) {
                $factoryId = $factoryUser->factory->id;
            }
        }
        if (!$factoryId) {
            return ResponseHelper::error('messages.no_factory_associated', errors: 'factory_id is required');
        }
        if (isset($data['shipments']) && is_array($data['shipments'])) {
            foreach ($data['shipments'] as $key => $shipment) {
                $imageKey = "shipments.{$key}.image";
                if ($request->hasFile($imageKey)) {
                    $data['shipments'][$key]['image'] = $request->file($imageKey);
                }
            }
        }
        $result = $this->shipmentRequestService->store($factoryId, $data);
        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);}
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
        $factoryUser = auth('factory')->user();
        $factoryId = null;
        if ($factoryUser) {
            if (isset($factoryUser->factory_id) && $factoryUser->factory_id) {
                $factoryId = $factoryUser->factory_id;
            } elseif ($factoryUser->employeeOf) {
                $factoryId = $factoryUser->employeeOf->id;
            } elseif ($factoryUser->factory) {
                $factoryId = $factoryUser->factory->id;
            }
        }
        if (!$factoryId) {
            return ResponseHelper::error('messages.no_factory_associated', errors: 'factory_id is required');
        }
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
        $result = $this->shipmentRequestService->update($factoryId, $id, $data);
        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);}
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
        $factoryUser = auth('factory')->user();
        $factoryId = null;
        if ($factoryUser) {
            if (isset($factoryUser->factory_id) && $factoryUser->factory_id) {
                $factoryId = $factoryUser->factory_id;
            } elseif ($factoryUser->employeeOf) {
                $factoryId = $factoryUser->employeeOf->id;
            } elseif ($factoryUser->factory) {
                $factoryId = $factoryUser->factory->id;
            }
        }
        if (!$factoryId) {
            return ResponseHelper::error('messages.no_factory_associated', errors: 'factory_id is required');
        }
        $result = $this->shipmentRequestService->cancel($factoryId, $id);
        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);}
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
        $factoryUser = auth('factory')->user();
        $factoryId = null;
        if ($factoryUser) {
            if (isset($factoryUser->factory_id) && $factoryUser->factory_id) {
                $factoryId = $factoryUser->factory_id;
            } elseif ($factoryUser->employeeOf) {
                $factoryId = $factoryUser->employeeOf->id;
            } elseif ($factoryUser->factory) {
                $factoryId = $factoryUser->factory->id;
            }
        }
        if (!$factoryId) {
            return ResponseHelper::error('messages.no_factory_associated', errors: 'factory_id is required');
        }
        $result = $this->shipmentRequestService->delete($factoryId, $id);
        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);}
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
        $factoryUser = auth('factory')->user();
        $factoryId = null;
        if ($factoryUser) {
            if (isset($factoryUser->factory_id) && $factoryUser->factory_id) {
                $factoryId = $factoryUser->factory_id;
            } elseif ($factoryUser->employeeOf) {
                $factoryId = $factoryUser->employeeOf->id;
            } elseif ($factoryUser->factory) {
                $factoryId = $factoryUser->factory->id;
            }
        }
        if (!$factoryId) {
            return ResponseHelper::error('messages.no_factory_associated', errors: 'factory_id is required');
        }
        $result = $this->shipmentRequestService->getById($factoryId, $id);
        if (!$result['success']) {return ResponseHelper::error($result['message'],null,['error_type' => $result['error_type']]);}
        return ResponseHelper::success($result['message'], ShipmentRequestResource::make($result['data'])->additional(['withDetails' => true]));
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
            $factoryUser = auth('factory')->user();
            $factoryId = null;
            if ($factoryUser) {
                if (isset($factoryUser->factory_id) && $factoryUser->factory_id) {
                    $factoryId = $factoryUser->factory_id;
                } elseif ($factoryUser->employeeOf) {
                    $factoryId = $factoryUser->employeeOf->id;
                } elseif ($factoryUser->factory) {
                    $factoryId = $factoryUser->factory->id;
                }
            }
            if (!$factoryId) {
                return ResponseHelper::error('messages.no_factory_associated', errors: 'factory_id is required');
            }
            $filter = new FactoryShipmentRequestFilter($request);
            $shipmentRequests = $this->shipmentRequestService->getAll($factoryId, $filter);
            return ResponseHelper::success('messages.shipment_requests_fetched_successfully',ShipmentRequestResource::collection($shipmentRequests)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_requests_fetch_failed', errors: $e->getMessage());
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
            
            return ResponseHelper::success('messages.marketplace_requests_fetched_successfully',ShipmentRequestResource::collection($shipmentRequests)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.marketplace_requests_fetch_failed' , errors: $e->getMessage());
        }
    }

    /**
     * View customs declaration file
     */
    public function viewCustomsDeclaration(int $shipmentRequestId)
    {
        try {
            $result = $this->shipmentRequestService->getCustomsDeclarationFile($shipmentRequestId);

            if (!$result['success']) {
                return ResponseHelper::error(
                    $result['message'],
                    null,
                    ['error_type' => $result['error_type']],
                    404
                );
            }

            // Return file as inline display
            return response()->file(
                $result['file_path'],
                [
                    'Content-Type' => $result['content_type'],
                    'Content-Disposition' => 'inline',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                    'X-Content-Type-Options' => 'nosniff'
                ]
            );

        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.customs_declaration_view_failed',
                null,
                ['error_type' => 'customs_declaration_view_failed', 'error' => $e->getMessage()],
                500
            );
        }
    }

    /**
     * Download customs declaration file
     */
    public function downloadCustomsDeclaration(int $shipmentRequestId)
    {
        try {
            $result = $this->shipmentRequestService->getCustomsDeclarationFile($shipmentRequestId);

            if (!$result['success']) {
                return ResponseHelper::error(
                    $result['message'],
                    null,
                    ['error_type' => $result['error_type']],
                    404
                );
            }

            // Return file as download
            return response()->download(
                $result['file_path'],
                $result['filename'],
                [
                    'Content-Type' => $result['content_type'],
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                    'X-Content-Type-Options' => 'nosniff'
                ]
            );

        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.customs_declaration_download_failed',
                null,
                ['error_type' => 'customs_declaration_download_failed', 'error' => $e->getMessage()],
                500
            );
        }
    }
}