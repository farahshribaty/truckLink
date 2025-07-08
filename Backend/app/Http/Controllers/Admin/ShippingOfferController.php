<?php

namespace App\Http\Controllers\Admin;

use App\Filters\OfferFilter;
use Illuminate\Http\Request;
use App\Models\ShippingOffer;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\ShippingCompany\ShippingOfferService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Http\Requests\ShippingCompany\ShippingOfferRequest;
use App\Http\Resources\ShippingCompany\ShippingOfferResource;

class ShippingOfferController extends Controller
{
    protected ShippingOfferService $service;

    public function __construct(ShippingOfferService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        try {
            $filters = new OfferFilter($request);
            $offers = ShippingOffer::with(['shipmentRequest', 'shippingCompany.branches']);
            $offers = $filters->apply($offers)->paginate($filters->perPage());
            $offers->getCollection()->transform(function ($item) {
                return (new ShippingOfferResource($item))->additional(['withDetails' => true]);
            });
            return ResponseHelper::success('messages.success', $offers);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', $e->getMessage());
        }
    }

    public function show(int $offerId)
    {
        try {
            $offer = ShippingOffer::with(['shipmentRequest', 'shippingCompany.branches'])->findOrFail($offerId);
            return ResponseHelper::success('messages.success', ShippingOfferResource::make($offer)->additional(['withDetails' => true]));
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('messages.offer_not_found', errors: $e->getMessage(), statusCode: 404);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    public function getByShipmentRequest($shipmentRequestId)
    {
        try {
            $offers = ShippingOffer::with(['shipmentRequest', 'shippingCompany.branches'])
                ->where('shipment_request_id', $shipmentRequestId)
                ->get();
            $offers = $offers->map(function ($item) {
                return (new ShippingOfferResource($item))->additional(['withDetails' => true]);
            });
            return ResponseHelper::success('messages.success', $offers);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', $e->getMessage());
        }
    }
} 