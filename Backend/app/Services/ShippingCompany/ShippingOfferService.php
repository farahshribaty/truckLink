<?php

namespace App\Services\ShippingCompany;

use App\Enums\RequestStatus;
use App\Models\ShippingOffer;
use Illuminate\Support\Facades\DB;
use NunoMaduro\Collision\Adapters\Laravel\ExceptionHandler;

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
        if($offer && $offer->status != RequestStatus::Rejected->value){
            throw new \Exception("You can make offer for the same shipment request only one time");
        }
        DB::beginTransaction();
        try {
            $data['shipping_company_id'] = $companyID;
            $offer = ShippingOffer::create($data);  
            DB::commit();
            return $offer;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('Error creating shipping offer');
        }
    }

    public function update(ShippingOffer $shippingOffer , $companyID , array $data): ShippingOffer
    {
        DB::beginTransaction();
        try {
            $data['shipping_company_id'] = $companyID;
            $shippingOffer->update($data); 

            DB::commit();
            return $shippingOffer;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('Error updating shipping offer');
        }
    }

    public function delete(ShippingOffer $shippingOffer)
    {
        DB::beginTransaction();
        try {
            $shippingOffer->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('Error deleting shipping offer');
        }
    }
}