<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use App\Http\Requests\ShippingCompany\MarketPlaceFilterRequest;

class ShipmentRequestFilter
{
    public function __construct(public MarketPlaceFilterRequest $request) {}

    public function apply(Builder $query , array $companyMaterialIds , array $branchCityIds) : Builder
    {
        $materialIds = $this->request->input('materials');
        $finalMaterials = empty($materialIds) ? $companyMaterialIds : array_values(array_intersect($materialIds , $companyMaterialIds));
        
        $query->whereHas('factoryAddress.city' , function($q) use ($branchCityIds){
            $q->whereIn('id',$branchCityIds);
        });

        $query->whereHas('items' , function($q) use ($finalMaterials){
            $q->whereIn('transferred_materials_id' , $finalMaterials);
        });

        if($this->request->filled('status')){
            $query->where('status' , $this->request->input('status'));
        }

        if($this->request->filled('type')){
            $query->where('shipping_type' , $this->request->input('type'));
        }

        if($this->request->filled('is_express')){
            $query->where('is_express' , filter_var($this->request->input('is_express') , FILTER_VALIDATE_BOOLEAN));
        }

        if($this->request->filled('has_offer')){
            $value = filter_var($this->request->input('has_offer') , FILTER_VALIDATE_BOOLEAN);
            $value ? $query->has('offers') : $query->doesntHave('offers');
        }

        if($this->request->filled('created_from') && $this->request->filled('created_to')){
            $query->whereBetween('created_at' , [
                $this->request->input('created_from'),
                $this->request->input('created_to')
            ]);
        }

        if ($this->request->filled('from_city_id')) {
            $query->whereHas('factoryAddress.city', function ($q) {
                $q->where('id', $this->request->input('from_city_id'));
            });
        }
        
        if ($this->request->filled('to_city_id')) {
            $query->whereHas('receiverCity', function ($q) {
                $q->where('id', $this->request->input('to_city_id'));
            });
        }

        if($this->request->filled('sort')){
                $query->orderBy($this->request->input('sort') , $this->request->input('order'));
        }


        return $query;

    }
    
    public function perPage(): int
    {
        return (int)$this->request->query('per_page', 15);
    }
}