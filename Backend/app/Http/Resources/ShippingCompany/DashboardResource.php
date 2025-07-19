<?php

namespace App\Http\Resources\ShippingCompany;

use App\Http\Resources\Admin\FactoryResource;
use App\Http\Resources\Factory\PublicFactoryResource;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'dashboardStats' => $this->dashboardStats,
            'dashboardPayments' => $this->dashboardPayments,
            'dashboardTopFactoriesCities' => $this->dashboardTopFactoriesCities,
            'dashboardTopReceiversCities' => $this->dashboardTopReceiversCities,
            'marketplaceRequests' => MarketPlaceResource::collection($this->marketplaceRequests),
            'recentTrips' => $this->recentTrips->map(fn($trip) => (new TripResource($trip))->toDashboardArray()),
            'drivers' => DriverResource::collection($this->drivers),
            'factories' => $this->factories->map(fn($factory) => (new PublicFactoryResource($factory))->toDashboardArray()),
        ];
    }
}
