<?php

namespace App\Services\Factory;

use Exception;
use App\Enums\RequestStatus;
use App\Filters\OfferFilter;
use App\Models\ShippingOffer;
use App\Models\ShipmentRequest;
use App\Notifications\Offer\OfferAcceptedNotification;
use App\Notifications\Offer\OfferRejectedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class FactoryOfferService
{
    public function getReceivedOffers(int $factoryId, OfferFilter $filter)
    {
        $query = ShippingOffer::whereHas('shipmentRequest', function ($q) use ($factoryId) {
            $q->where('factory_id', $factoryId);
        })->with(['shipmentRequest' , 'shippingCompany.branches']);

        return $filter->apply($query)->paginate($filter->perPage());
    }

    public function getOffersForRequest(int $requestId, int $factoryId, OfferFilter $filter)
    {
        $request = ShipmentRequest::where('id', $requestId)->where('factory_id', $factoryId)->first();

        if(!$request) {
            throw new ModelNotFoundException(__('messages.shipment_request_not_found'));
        }

        $query = ShippingOffer::where('shipment_request_id', $requestId)
            ->with(['shippingCompany.branches']);

        return $filter->apply($query)->paginate($filter->perPage());
    }

    public function acceptOffer(int $offerId, int $factoryId)
    {
        DB::beginTransaction();

        try {
            $offer = $this->getFactoryOffer($offerId, $factoryId);
            
            if (!$offer) {
                throw new Exception(__('messages.offer_not_found'));
            }

            if ($offer->status == RequestStatus::Rejected->value) {
                throw new Exception(__('messages.offer_cannot_be_accepted_after_rejection'));
            }
            
            if ($offer->status == RequestStatus::Accepted->value) {
                throw new Exception(__('messages.offer_already_accepted'));
            }
            
            $offer->status = RequestStatus::Accepted->value;
            $offer->save();

            ShippingOffer::where('shipment_request_id', $offer->shipment_request_id)
                ->where('id', '!=', $offer->id)
                ->update(['status' => RequestStatus::Rejected->value]);

            ShipmentRequest::where('id' , $offer->shipment_request_id)->update(['status' => RequestStatus::Accepted->value,'accepted_offer_id' => $offer->id]);

            $offer->shippingCompany?->user?->notify(
                new OfferAcceptedNotification($offer)
            );

            DB::commit();
            return $offer;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function rejectOffer(int $offerId, int $factoryId)
    {
        return DB::transaction(function () use ($offerId, $factoryId) { 
            $offer = $this->getFactoryOffer($offerId, $factoryId);
            if ($offer->status == RequestStatus::Rejected->value) {
                throw new Exception(__('messages.offer_cannot_be_accepted_after_rejection'));
            }
            
            if ($offer->status == RequestStatus::Accepted->value) {
                throw new Exception(__('messages.offer_already_accepted'));
            }
            
            $offer->status = RequestStatus::Rejected->value;
            $offer->save();

            $offer->shippingCompany?->user?->notify(
                new OfferRejectedNotification($offer)
            );
            
            return $offer;
        });
    }

    private function getFactoryOffer(int $offerId, int $factoryId): ShippingOffer
    {
        $offer = ShippingOffer::where('id', $offerId)
            ->whereHas('shipmentRequest', function ($query) use ($factoryId) {
                $query->where('factory_id', $factoryId);
            })
            ->first();

        if (!$offer) {
            throw new ModelNotFoundException("Offer not found for this factory.");
        }

        return $offer;
    }
    
}