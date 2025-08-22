<?php

namespace App\Services\ShippingCompany;

use App\Enums\AccountStatus;
use App\Enums\InvoiceStatus;
use App\Enums\ShipmentStatus;
use App\Filters\ShipmentRequestFilter;
use App\Http\Requests\ShippingCompany\MarketPlaceFilterRequest;
use App\Models\Factory;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\Invoice;
use App\Models\Shipment;
use App\Models\ShipmentRequest;
use App\Models\ShippingCompanyUser;
use App\Http\Resources\Admin\CityResource;
use App\Models\Branch;
use App\Models\Complaint;
use App\Models\ShippingCompany;

class DashboardService
{
    public function getDashboardData()
    {
        $company_id = auth('shipping')->user()->shippingCompany->id;
        $company = auth('shipping')->user()->shippingCompany;

        $totalRequests = ShipmentRequest::where('shipping_company_id' , $company_id)->count();
        $ordersCompleted = Shipment::where('shipping_company_id' , $company_id)->where('shipment_status', ShipmentStatus::DELIVERED)->count();
        $ordersNotCompleted = Shipment::where('shipping_company_id' , $company_id)->where('shipment_status','!=', ShipmentStatus::DELIVERED)->count();

        $factories = Factory::count();
        $drivers = Driver::where('shipping_company_id' , $company_id)->count();
        $trucks = Truck::where('shipping_company_id', $company_id)->count();
        $employees = ShippingCompanyUser::where('manager_id' , $company_id)->count();
        $complaints = Complaint::query()->where(function ($query) use ($company_id) {
            $query->where(function ($q) use ($company_id) {
                $q->where('complainant_type', ShippingCompany::class)
                  ->where('complainant_id', $company_id);
            })->orWhere(function ($q) use ($company_id) {
                $q->where('defendant_type', ShippingCompany::class)
                  ->where('defendant_id', $company_id);
            });
        })->count(); 

        $totalFactoryPaymentsPaid = (float)Invoice::whereHas('shipment', function($q) use($company_id) {
            $q->where('shipping_company_id', $company_id);
        })->where('status', InvoiceStatus::Paid)->sum('amount');

        $totalFactoryPaymentsUnpaid = (float)Invoice::whereHas('shipment', function($q) use($company_id) {
            $q->where('shipping_company_id', $company_id);
        })->where('status', InvoiceStatus::Unpaid)->sum('amount');

        $totalEarnings = round(($totalFactoryPaymentsPaid + $totalFactoryPaymentsUnpaid) , 2);
        $totalAdminPaymentsPaid = (float)Invoice::whereHas('shipment', function($q) use($company_id) {
            $q->where('shipping_company_id', $company_id);
        })->where('commission_status', InvoiceStatus::Paid)->sum('commission_value');

        $totalAdminPaymentsUnpaid = (float)Invoice::whereHas('shipment', function($q) use($company_id) {
            $q->where('shipping_company_id', $company_id);
        })->where('commission_status', InvoiceStatus::Unpaid)->sum('commission_value');

        $totalPayments = $totalAdminPaymentsPaid + $totalAdminPaymentsUnpaid;
        $dashboardTopFactoriesCities = $this->getTopCities('factories');
        $dashboardTopReceiversCities = $this->getTopCities('receivers');

        $filter = new ShipmentRequestFilter(new MarketPlaceFilterRequest(request()->all())); 
        $marketplaceRequests = $this->marketPlaceDashboard($company, $filter);

        $recentTrips = Trip::where('shipping_company_id' , $company_id)->latest()->take(5)->get();
        $driversData = Driver::where('shipping_company_id' , $company_id)->where('account_status',AccountStatus::ACTIVE)->where('is_available', true)
        ->withCount('trips')->orderBy('id', 'desc')->take(5)->get();
        $factoriesData = Factory::latest()->take(5)->get();

        return [
            'dashboardStats' => [
                'totalRequests'             => $totalRequests,
                'ordersCompleted'           => $ordersCompleted,
                'ordersNotCompleted'        => $ordersNotCompleted,
                'factories'                 => $factories,
                'drivers'                   => $drivers,
                'trucks'                    => $trucks,
                'employees'                 => $employees,
                'complaints'                => $complaints,
            ],
            'dashboardPayments' => [
                'totalEarnings'             => $totalEarnings,
                'totalFactoryPaymentsPaid'  => $totalFactoryPaymentsPaid,
                'totalFactoryPaymentsUnpaid'=> $totalFactoryPaymentsUnpaid,
                'totalAdminPaymentsPaid'    => $totalAdminPaymentsPaid,
                'totalAdminPaymentsUnpaid'  => $totalAdminPaymentsUnpaid,
                'totalPayments'             => $totalPayments,
            ],
            'dashboardTopFactoriesCities'   => $dashboardTopFactoriesCities,
            'dashboardTopReceiversCities'   => $dashboardTopReceiversCities,
            'marketplaceRequests'           => $marketplaceRequests,
            'recentTrips'                   => $recentTrips,
            'drivers'                       => $driversData,
            'factories'                     => $factoriesData,
        ];
    }

    private function getTopCities(string $type)
    {
        $companyId = auth('shipping')->user()->shippingCompany->id;
        if ($type === 'factories') {
            $shipments = Shipment::query()->with('shipmentRequest.factoryAddress.city')->where('shipping_company_id', $companyId)
                ->whereHas('shipmentRequest.factoryAddress.city')->get()
                ->map(fn($shipment) => optional($shipment->shipmentRequest->factoryAddress->city))->filter();
    
            $totalOrders = $shipments->count();
    
            return $shipments
                ->groupBy('id')->map(fn($items) => [
                    'city' => CityResource::make($items->first())->toArray(request())['name'],
                    'percentage' => $totalOrders > 0 ? round(($items->count() / $totalOrders) * 100) : 0,
                    'totalOrders' => $items->count(),
                ])->sortByDesc('totalOrders')->values()->take(5);
        }
    
        if ($type === 'receivers') {
            $shipments = Shipment::query()->with('shipmentRequest.receiverCity')->where('shipping_company_id', $companyId)
                ->whereHas('shipmentRequest.receiverCity')->get()
                ->map(fn($shipment) => optional($shipment->shipmentRequest->receiverCity))->filter();
    
            $totalOrders = $shipments->count();
    
            return $shipments
                ->groupBy('id')->map(fn($items) => [
                    'city' => CityResource::make($items->first())->toArray(request())['name'],
                    'percentage' => $totalOrders > 0 ? round(($items->count() / $totalOrders) * 100) : 0,
                    'totalOrders' => $items->count(),
                ])->sortByDesc('totalOrders')->values()->take(5);
        }
        return collect();
    }

    public function marketPlaceDashboard(ShippingCompany $company, ShipmentRequestFilter $filter)
    {
        $branchCityIds = Branch::where('shipping_company_id', $company->id)->pluck('city_id')->toArray();
        $companyMaterialIds = $company->materials()->pluck('transferred_materials.id')->toArray();

        $query = ShipmentRequest::query()
            ->whereNull('shipping_company_id')
            ->whereNull('accepted_offer_id')
            ->with('currentCompanyOffer', 'receiverCity', 'factoryAddress.city', 'items')
            ->withCount('offers');

        $query = $filter->apply($query, $companyMaterialIds, $branchCityIds);

        return $query->latest()->take(7)->get();
    }
}
