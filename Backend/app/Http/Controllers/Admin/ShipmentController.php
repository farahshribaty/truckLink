<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Filters\ShipmentsFilter;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use App\Models\Shipment;
use Illuminate\Http\Request;

class ShipmentController
{
    public function index(Request $request)
    {
        try {
            $filters = new \App\Filters\ShipmentsFilter($request);
            $shipments = Shipment::with(['shipmentRequest', 'acceptedOffer', 'invoice']);
            $shipments = $filters->apply($shipments)->paginate($filters->perPage());
            return ResponseHelper::success('messages.shipments_fetched', ShipmentResource::collection($shipments)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipments_fetch_failed', errors: $e->getMessage());
        }
    }

    // جلب تفاصيل شحنة معينة
    public function show($id)
    {
        try {
            $shipment = Shipment::with(['shipmentRequest', 'acceptedOffer', 'invoice'])->find($id);
            if (!$shipment) {
                return ResponseHelper::error('messages.shipment_not_found', errors: 'Shipment not found');
            }
            return ResponseHelper::success('messages.shipment_fetched', new ShipmentResource($shipment));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_fetch_failed', errors: $e->getMessage());
        }
    }

    public function ratings($id)
    {
        try {
            $shipment = Shipment::find($id);
            if (!$shipment) {
                return ResponseHelper::error('messages.shipment_not_found', errors: 'Shipment not found');
            }
            $ratings = $shipment->ratings()->with('user')->get();
            return ResponseHelper::success('messages.shipment_ratings_fetched', \App\Http\Resources\Admin\RatingResource::collection($ratings));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_ratings_fetch_failed', errors: $e->getMessage());
        }
    }

    public function averageRating($id)
    {
        try {
            $shipment = Shipment::find($id);
            if (!$shipment) {
                return ResponseHelper::error('messages.shipment_not_found', errors: 'Shipment not found');
            }
            $average = $shipment->averageRating();
            return ResponseHelper::success('messages.shipment_average_rating_fetched', ['average_rating' => $average]);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_average_rating_fetch_failed', errors: $e->getMessage());
        }
    }

    public function companyShipmentsRatings($companyId)
    {
        try {
            $shipments = Shipment::where('shipping_company_id', $companyId)->get();
            $ratings = $shipments->map(function($shipment) {
                return [
                    'shipment_id' => $shipment->id,
                    'average_rating' => $shipment->averageRating(),
                ];
            });
            return ResponseHelper::success('messages.company_shipments_ratings_fetched', $ratings);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.company_shipments_ratings_fetch_failed', errors: $e->getMessage());
        }
    }
} 