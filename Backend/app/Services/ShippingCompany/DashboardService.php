<?php

namespace App\Services\ShippingCompany;

use App\Enums\AccountStatus;
use App\Enums\InvoiceStatus;
use App\Enums\ShipmentStatus;
use App\Models\Factory;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\Invoice;
use App\Models\Shipment;
use App\Models\ShipmentRequest;
use App\Models\ShippingCompanyUser;
use App\Http\Resources\Admin\CityResource;

class DashboardService
{
    public function getDashboardData()
    {
        $company_id = auth('shipping')->user()->shippingCompany->id;
        $totalRequests = ShipmentRequest::where('shipping_company_id' , $company_id)->count();
        $ordersCompleted = Shipment::where('shipping_company_id' , $company_id)->where('shipment_status', ShipmentStatus::DELIVERED)->count();
        $ordersNotCompleted = Shipment::where('shipping_company_id' , $company_id)->where('shipment_status','!=', ShipmentStatus::DELIVERED)->count();

        $factories = Factory::count();
        $drivers = Driver::where('shipping_company_id' , $company_id)->count();
        $trucks = Truck::where('shipping_company_id', $company_id)->count();
        $employees = ShippingCompanyUser::where('manager_id' , $company_id)->count();
        $complaints = 10; 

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

        $marketplaceRequests = ShipmentRequest::whereNull('accepted_offer_id')->whereNull('shipping_company_id')->latest()->take(5)->orderBy('id' , 'desc')->get();
        $recentTrips = Trip::where('shipping_company_id' , $company_id)->latest()->take(5)->get();
        $driversData = Driver::where('shipping_company_id' , $company_id)->where('account_status',AccountStatus::ACTIVE)->where('is_available', true)
        ->withCount('trips')->take(5)->get();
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
}
