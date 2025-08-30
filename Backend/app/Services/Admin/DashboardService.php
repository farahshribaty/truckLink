<?php

namespace App\Services\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\ShipmentStatus;
use App\Http\Resources\Admin\CityResource;
use App\Http\Resources\Admin\CompanyResource;
use App\Models\Branch;
use App\Models\City;
use App\Models\Complaint;
use App\Models\Driver;
use App\Models\Factory;
use App\Models\FactoryAddress;
use App\Models\Invoice;
use App\Models\Shipment;
use App\Models\ShipmentRequest;
use App\Models\ShippingCompany;
use App\Models\Trip;
use Carbon\Carbon;

class DashboardService
{
    public function getDashboardData()
    {
        $totalRequests = ShipmentRequest::count();
        $ordersCompleted = Shipment::where('shipment_status' , ShipmentStatus::DELIVERED)->count();
        $ordersNotCompleted = Shipment::where('shipment_status' ,'!=',ShipmentStatus::DELIVERED)->count();
        $factories = Factory::count();
        $drivers = Driver::count();
        $companies = ShippingCompany::count();
        $trips = Trip::count();
        $complaintsCount = Complaint::count();

        $marketplaceRequests = ShipmentRequest::whereNull('accepted_offer_id')->whereNull('shipping_company_id')->latest()->orderBy('id' , 'desc')->take(7)->get();
        $recentTrips = Trip::latest()->orderBy('id' , 'desc')->take(5)->get();
        // $dashboardEarnings = collect(range(1, 12))->map(function ($month) {
        //     $total = Invoice::where('status' , InvoiceStatus::Paid->value)->whereMonth('issue_date', $month)
        //         ->whereYear('issue_date', now()->year) ->sum('commission_value');
        
        //     return [
        //         'month' => Carbon::create()->month($month)->format('M'), 
        //         'earnings' => round($total, 2),
        //     ];
        // });

        $dashboardEarnings = collect([
            ['month' => 'Jan', 'earnings' => 2345.50],
            ['month' => 'Feb', 'earnings' => 1987.30], 
            ['month' => 'Mar', 'earnings' => 6789.40],
            ['month' => 'Apr', 'earnings' => 1456.90], 
            ['month' => 'May', 'earnings' => 8456.10],
            ['month' => 'Jun', 'earnings' => 3567.25],
            ['month' => 'Jul', 'earnings' => 2654.70], 
            ['month' => 'Aug', 'earnings' => 9021.80],
            ['month' => 'Sep', 'earnings' => 1234.65], 
            ['month' => 'Oct', 'earnings' => 6345.15],
            ['month' => 'Nov', 'earnings' => 1890.20],
            ['month' => 'Dec', 'earnings' => 9543.75],
        ]);        
            
        $dashboardTopCompanies = ShippingCompany::with(['user','materials','shipments.ratings','shipments.invoice'])
        ->withCount('shipments')->get()->map(function ($company) {
            $allRatings = $company->shipments->flatMap->ratings;
            $avgRating = $allRatings->avg('rating') ?? 0;
            $revenue = $company->shipments->flatMap->invoices->sum('commission_value');
    
            $company->average_rating = $avgRating;
            $company->total_revenue = $revenue;
    
            return new CompanyResource($company);
        })
        ->sortByDesc(fn($r) => [$r->resource->average_rating, $r->resource->shipments_count])->take(5)
        ->map(fn($company) => $company->toDashboardCard())->values();

        $dashboardTopFactories = Factory::withCount(['shipmentRequests as requestsCount',
            'shipmentRequests as ordersCount' => function ($q) {
                $q->whereHas('shipment');
            },])->orderByDesc('ordersCount')->orderByDesc('requestsCount')->take(5)->get();

        $totalBranches = Branch::count();
        $dashboardCompaniesCities = City::withCount('branches')->get()->filter(fn($city) => $city->branches_count > 0)
        ->map(function ($city) use ($totalBranches) {
            return [
                'city' => CityResource::make($city),
                'branch_count' => $city->branches_count,
                'value' => $totalBranches? round(($city->branches_count / $totalBranches) * 100, 2): 0,
            ];
        })
        ->sortByDesc('value')
        ->values();

        $topFive = $dashboardCompaniesCities->take(5);
        $others = $dashboardCompaniesCities->skip(5);
        $othersCount = $others->sum('branch_count');
        $othersValue = $others->sum('value');

        if ($othersCount > 0) {
            $topFive->push([
                'city' => [
                    'id' => null,
                    'name' => 'Others'
                ],
                'address_count' => $othersCount,
                'value' => round($othersValue, 2),
            ]);
        }

        $dashboardCompaniesCities = $topFive->values();

        $totalAdresses = FactoryAddress::count();
        $dashboardFactoriesCities = City::withCount('addresses')
        ->get()
        ->filter(fn($city) => $city->addresses_count > 0)
        ->map(function ($city) use ($totalAdresses) {
            return [
                'city' => CityResource::make($city),
                'address_count' => $city->addresses_count,
                'value' => $totalAdresses ? round(($city->addresses_count / $totalAdresses) * 100, 2) : 0,
            ];
        })
        ->sortByDesc('value')
        ->values();
    
        $topFive = $dashboardFactoriesCities->take(5);
        
        $others = $dashboardFactoriesCities->skip(5);
        $othersCount = $others->sum('address_count');
        $othersValue = $others->sum('value');
        
        if ($othersCount > 0) {
            $topFive->push([
                'city' => [
                    'id' => null,
                    'name' => 'Others'
                ],
                'address_count' => $othersCount,
                'value' => round($othersValue, 2),
            ]);
        }
        
        $dashboardFactoriesCities = $topFive->values();
        
        $months = collect(range(1, 12))->map(fn ($month) => [
            'month'   => Carbon::create()->month($month)->format('M'),
            'solved'  => 0,
            'pending' => 0,
        ]);

        $complaints = Complaint::query()
            ->selectRaw("MONTH(created_at) as month_number")
            ->selectRaw("COUNT(CASE WHEN status = 'solved' THEN 1 END) as solved")
            ->selectRaw("COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending")
            ->whereYear('created_at', now()->year)
            ->groupBy('month_number')
            ->get();

        $dashboardComplaintsStats = $months->map(function ($monthData) use ($complaints) {
            $monthNumber = Carbon::parse($monthData['month'])->month;
            $data = $complaints->firstWhere('month_number', $monthNumber);

            return [
                'month'   => $monthData['month'],
                'solved'  => $data->solved ?? 0,
                'pending' => $data->pending ?? 0,
            ];
        });

        
        return [
            'dashboardStats' => [
                'totalRequests'             => $totalRequests,
                'ordersCompleted'           => $ordersCompleted,
                'ordersNotCompleted'        => $ordersNotCompleted,
                'factories'                 => $factories,
                'drivers'                   => $drivers,
                'companies'                 => $companies,
                'trips'                     => $trips,
                'complaints'                => $complaintsCount,
            ],
            'dashboardEarnings'             => $dashboardEarnings,
            'dashboardCompaniesCities'      => $dashboardCompaniesCities,
            'dashboardFactoriesCities'      => $dashboardFactoriesCities,
            'dashboardComplaintsStats'      => $dashboardComplaintsStats,
            'marketplaceRequests'           => $marketplaceRequests,
            'recentTrips'                   => $recentTrips,
            'dashboardTopCompanies'         => $dashboardTopCompanies,
            'dashboardTopFactories'         => $dashboardTopFactories,
        ];
    }
    
}