<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\ShippingCompany\MarketPlaceResource;
use App\Http\Resources\ShippingCompany\TripResource;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'dashboardStats'                => $this->dashboardStats,
            'dashboardEarnings'             => $this->dashboardEarnings,
            'dashboardEarnings'             => $this->dashboardEarnings,
            'dashboardCompaniesCities'      => $this->dashboardCompaniesCities,
            'dashboardFactoriesCities'      => $this->dashboardFactoriesCities,
            'dashboardComplaintsStats'      => $this->dashboardComplaintsStats,
            'marketplaceRequests'           => MarketPlaceResource::collection($this->marketplaceRequests),
            'recentTrips'                   => $this->recentTrips->map(fn($trip) => (new TripResource($trip))->toDashboardArray()),
            'dashboardTopCompanies'         => $this->dashboardTopCompanies,
            'dashboardTopFactories'         => $this->dashboardTopFactories->map(fn($factory) => (new FactoryResource($factory))->toDashboardArray()),

        ];
    }
}
