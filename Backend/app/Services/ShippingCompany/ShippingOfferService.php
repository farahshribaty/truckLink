<?php

namespace App\Services\ShippingCompany;

use App\Enums\RequestStatus;
use App\Helpers\ResponseHelper;
use App\Models\Branch;
use App\Models\ShipmentRequest;
use App\Models\ShippingCompany;
use App\Models\ShippingOffer;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class ShippingOfferService
{
    public function getOffersForCompany(int $companyId, ?string $status = null, ?string $sort = null)
    {
        $query = ShippingOffer::where('shipping_company_id', $companyId);

        if ($status && in_array($status, ['pending', 'accepted', 'rejected'])) {
            $query->where('status', $status);
        }

        if ($sort === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } else {
            $query->latest();
        }

        return $query->paginate(10);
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
            DB::commit();
            return $offer;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception(__('messages.offer_creation_failed') . ' - ' . $e->getMessage());
        }
    }

    public function update(ShippingOffer $shippingOffer , $companyID , array $data): ShippingOffer
    {
        DB::beginTransaction();
        try {
            if ($shippingOffer->shipping_company_id !== $companyID) {
                throw new AuthorizationException(__('messages.unauthorized_offer_access'));
            }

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

    public function marketPlace(ShippingCompany $company , array $filterMaterialIds = []){
        
        $branchCityIds = Branch::where('shipping_company_id' , $company->id)->pluck('city_id')->toArray();
        $companyMaterialIds = $company->materials()->pluck('transferred_materials.id')->toArray();

        $finalMaterialIds = array_intersect(
            $filterMaterialIds ?: $companyMaterialIds,
            $companyMaterialIds
        );

        $shipmentRequests = ShipmentRequest::whereHas('factory.addresses' , function($query) use ($branchCityIds){
            $query->whereIn('city_id' , $branchCityIds);
        })->whereHas('items', function($query) use ($finalMaterialIds){
            $query->whereIn('transferred_materials_id' , $finalMaterialIds);
        })
        ->get();
        
        return $shipmentRequests;
    }
}