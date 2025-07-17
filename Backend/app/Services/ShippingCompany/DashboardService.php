<?php

namespace App\Services\ShippingCompany;

use App\Enums\AccountStatus;
use App\Enums\InvoiceStatus;
use App\Enums\ShipmentStatus;
use App\Http\Resources\Admin\CityResource;
use App\Models\Factory;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\Trip;
use App\Models\Shipment;
use App\Models\ShipmentRequest;
use App\Models\ShippingCompanyUser;
use App\Models\Truck;

class DashboardService
{
    public function getDashboardData()
    {
        $totalRequests = ShipmentRequest::count();
        $ordersCompleted = Shipment::where('shipment_status', ShipmentStatus::DELIVERED)->count();
        $ordersNotCompleted = Shipment::where('shipment_status','!=', ShipmentStatus::DELIVERED)->count();

        $factories = Factory::count();
        $drivers = Driver::count();
        $trucks = Truck::count();

        $company_id = auth('shipping')->user()->id;
        $employees = ShippingCompanyUser::where('manager_id' , $company_id)->count();
        $complaints = 10; 

        $totalFactoryPaymentsPaid = round((float)Invoice::where('status', InvoiceStatus::Paid)->sum('amount'), 2);
        $totalFactoryPaymentsUnpaid = round((float)Invoice::where('status', InvoiceStatus::Unpaid)->sum('amount'), 2);
        $totalEarnings = round(($totalFactoryPaymentsPaid + $totalFactoryPaymentsUnpaid) , 2);

        $totalAdminPaymentsPaid = round((float)Invoice::where('commission_status', InvoiceStatus::Paid)->sum('commission_value') , 2);
        $totalAdminPaymentsUnpaid = round((float)Invoice::where('commission_status', InvoiceStatus::Unpaid)->sum('commission_value') , 2);
        $totalPayments =  (float) number_format($totalAdminPaymentsPaid + $totalAdminPaymentsUnpaid, 2, '.', '');

        $dashboardTopFactoriesCities = $this->getTopCities('factories');
        $dashboardTopReceiversCities = $this->getTopCities('receivers');

        $marketplaceRequests = ShipmentRequest::latest()->take(5)->get();
        $recentTrips = Trip::latest()->take(3)->get();
        $driversData = Driver::where('account_status',AccountStatus::ACTIVE)->where('is_available', true)
        ->withCount('trips')->take(5)->get();
        $factoriesData = Factory::latest()->take(5)->get();

        return [
            'dashboardStats' => [
                'totalRequests' => $totalRequests,
                'ordersCompleted' => $ordersCompleted,
                'ordersNotCompleted' => $ordersNotCompleted,
                'factories' => $factories,
                'drivers' => $drivers,
                'trucks' => $trucks,
                'employees' => $employees,
                'complaints' => $complaints,
            ],
            'dashboardPayments' => [
                'totalEarnings' => $totalEarnings,
                'totalFactoryPaymentsPaid' => $totalFactoryPaymentsPaid,
                'totalFactoryPaymentsUnpaid' => $totalFactoryPaymentsUnpaid,
                'totalAdminPaymentsPaid' => $totalAdminPaymentsPaid,
                'totalAdminPaymentsUnpaid' => $totalAdminPaymentsUnpaid,
                'totalPayments' => $totalPayments,
            ],
            'dashboardTopFactoriesCities' => $dashboardTopFactoriesCities,
            'dashboardTopReceiversCities' => $dashboardTopReceiversCities,
            'marketplaceRequests' => $marketplaceRequests,
            'recentTrips' => $recentTrips,
            'drivers' => $driversData,
            'factories' => $factoriesData,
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
