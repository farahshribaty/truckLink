<?php

namespace App\Services\ShippingCompany;

use App\Models\ShippingOffer;
use Illuminate\Support\Facades\DB;

class ShippingOfferService
{

    public function create(array $data , $companyID): ShippingOffer
    {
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

    public function update(ShippingOffer $shippingOffer, array $data): ShippingOffer
    {
        DB::beginTransaction();
        try {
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