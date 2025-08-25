<?php

namespace App\Services\ShippingCompany;

use App\Enums\RequestStatus;
use App\Filters\OfferFilter;
use App\Filters\ShipmentRequestFilter;
use App\Helpers\ResponseHelper;
use App\Models\Branch;
use App\Models\ShipmentRequest;
use App\Models\ShippingCompany;
use App\Models\ShippingOffer;
use App\Notifications\Offer\NewOfferNotification;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class ShippingOfferService
{
    public function getOffersForCompany(int $companyId, OfferFilter $filter)
    {
        $query = ShippingOffer::where('shipping_company_id', $companyId)
        ->with(['shipmentRequest' , 'shippingCompany.branches']);

        return $filter->apply($query)->paginate($filter->perPage());
    }

    public function getOneOffer(int $companyId , int $offerId)
    {
        $shippingOffer = ShippingOffer::where('shipping_company_id' , $companyId)
        ->with('shipmentRequest' , 'shippingCompany.branches')->find($offerId);
        if (!$shippingOffer) {
            throw new ModelNotFoundException(__('messages.offer_not_found'));
        }
        return $shippingOffer;
    }

    public function create(array $data , $companyID): ShippingOffer
    {
        $offer = ShippingOffer::where([
            ['shipping_company_id', '=', $companyID],
            ['shipment_request_id', '=', $data['shipment_request_id']],
        ])->first();

        //a company can make only one offer for the same request unless it is rejected
        if ($offer && $offer->status !== RequestStatus::Rejected->value) {
            throw new \Exception(__('messages.offer_already_exists'));
        }

        DB::beginTransaction();
        try {
            $data['shipping_company_id'] = $companyID;
            $offer = ShippingOffer::create($data);  

            $shipmentRequest = $offer->shipmentRequest; 
            $factory = $shipmentRequest?->factory;

            if ($factory && $factory->user) { 
                $factory->user->notify(new NewOfferNotification($offer->id));
            }

            DB::commit();
            return $offer;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception(__('messages.offer_creation_failed') . ' - ' . $e->getMessage());
        }
    }

    public function update($shippingOffer , $companyID , array $data): ShippingOffer
    {
        $shippingOffer = ShippingOffer::where('id' , $shippingOffer)->first();
        if(!$shippingOffer) {
            throw new ModelNotFoundException(__('messages.offer_not_found'));
        }
        if ($shippingOffer->status !== 0) {
            throw new Exception(__('messages.offer_locked'));
        }
        if ($shippingOffer->shipping_company_id !== $companyID) {
            throw new AuthorizationException(__('messages.unauthorized_offer_access'));
        }
        DB::beginTransaction();
        try {

            $data['shipping_company_id'] = $companyID;
            $shippingOffer->update($data); 

            DB::commit();
            return $shippingOffer;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception(__('messages.offer_update_failed'));
        }
    }

    public function delete(ShippingOffer $shippingOffer , $companyID)
    {
        DB::beginTransaction();
        try {
            if ($shippingOffer->shipping_company_id !== $companyID) {
                throw new AuthorizationException(__('messages.unauthorized_offer_access'));
            }

            $shippingOffer->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception(__('messages.offer_deletion_failed'));
        }
    }

    public function marketPlace(ShippingCompany $company, ShipmentRequestFilter $filter)
    {
        $branchCityIds = Branch::where('shipping_company_id', $company->id)->pluck('city_id')->toArray();
        $companyMaterialIds = $company->materials()->pluck('transferred_materials.id')->toArray();

        $query = ShipmentRequest::query()->whereNull('shipping_company_id')->whereNull('accepted_offer_id')
            ->with('currentCompanyOffer', 'receiverCity', 'factoryAddress.city', 'items')->withCount('offers');
            
        $query = $filter->apply($query, $companyMaterialIds, $branchCityIds);
        return $query->paginate($filter->perPage());
    }

    public function showRequestDetails($id)
    {
        $shipment_request = ShipmentRequest::with(
            'currentCompanyOffer','receiverCity','factoryAddress.city','items'
        )->find($id);
    
        if (!$shipment_request) {
            throw new ModelNotFoundException(__('messages.shipment_request_not_found'));
        }
    
        return $shipment_request;
    }

}