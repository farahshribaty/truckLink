<?php

namespace App\Services\Factory;
use App\Models\ShippingCompany;
use App\Filters\CompanyFilter; 

class CompanyService
{
    public function allCompanies(CompanyFilter $filter)
    {
        $companies = ShippingCompany::with('user','branches','files')->withCount(['shipments as shipments_number', 'offers as offers_number']);
        return $filter->apply($companies)->paginate($filter->perPage());
    }
}
