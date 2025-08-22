<?php

namespace App\Services\Factory;

use App\Models\Invoice;
use App\Models\Shipment;
use App\Enums\InvoiceStatus;
use App\Enums\ShipmentStatus;
use App\Models\ShipmentRequest;
use App\Models\ShippingCompany;
use App\Http\Resources\Admin\CompanyResource;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use App\Http\Resources\ShippingCompany\MarketPlaceResource;
use App\Models\Complaint;
use App\Models\Factory;

class DashboardService
{
    public function getDashboardData()
    {
        $factory = auth('factory')->user()->factory;
        $totalRequests = ShipmentRequest::where('factory_id', $factory->id)->count();
        
        $ordersCompleted = Shipment::whereHas('shipmentRequest', function ($q) use ($factory) {
            $q->where('factory_id', $factory->id);
        })->where('shipment_status', ShipmentStatus::DELIVERED)->count();

        $ordersNotCompleted = Shipment::whereHas('shipmentRequest', function ($q) use ($factory) {
            $q->where('factory_id', $factory->id);
        })->where('shipment_status','!=', ShipmentStatus::DELIVERED)->count();

        $shippingCompanies = ShippingCompany::whereHas('shipments.shipmentRequest', function ($q) use ($factory) {
            $q->where('factory_id', $factory->id);
        })->count();
        
        $paymentsPaid = (float) Invoice::where('factory_id', $factory->id)->where('status', InvoiceStatus::Paid->value)->sum('amount');
        $paymentsUnpaid = (float) Invoice::where('factory_id', $factory->id)->where('status', InvoiceStatus::Unpaid->value)->sum('amount');
        $complaints = Complaint::query()->where(function ($query) use ($factory) {
            $query->where(function ($q) use ($factory) {
                $q->where('complainant_type', Factory::class)
                  ->where('complainant_id', $factory->id);
            })->orWhere(function ($q) use ($factory) {
                $q->where('defendant_type', Factory::class)
                  ->where('defendant_id', $factory->id);
            });
        })->count(); 

        $marketplaceRequests = ShipmentRequest::whereNull('accepted_offer_id')->whereNull('shipping_company_id')->latest()->take(7)->orderBy('id' , 'desc')->get();
        $recentOrders = Shipment::with(['invoice','shipmentRequest.factoryAddress.city', 'shipmentRequest.receiverCity' ,'acceptedOffer'
        ])->whereHas('shipmentRequest', function ($q) use ($factory) {
            $q->where('factory_id', $factory->id);
        })->latest()->take(5)->orderBy('id' , 'desc')->get();

        $companies = ShippingCompany::with('materials')->whereHas('shipments.shipmentRequest', function ($q) use ($factory) {
            $q->where('factory_id', $factory->id);
        })->get();        

        return [
            'dashboardStats' => [
                'totalRequests'     => $totalRequests,
                'ordersCompleted'   => $ordersCompleted,
                'ordersNotCompleted'=> $ordersNotCompleted,
                'shippingCompanies' => $shippingCompanies,
                'paymentsPaid'      => round($paymentsPaid, 2),
                'paymentsUnpaid'    => round($paymentsUnpaid, 2),
                'complaints'        => $complaints,
            ],
            'marketplaceRequests'   => MarketPlaceResource::collection($marketplaceRequests),
            'recentOrders'          => $recentOrders->map(fn($shipment) => (new ShipmentResource($shipment))->toDashboardArray()),
            'companies'             => $companies->map(fn($company) => (new CompanyResource($company))->toDashboardArray())
        ];
    }
}