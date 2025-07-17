<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\ShippingCompany\DashboardResource;
use App\Services\ShippingCompany\DashboardService;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboardService){}

    public function index()
    {
        $data = $this->dashboardService->getDashboardData();
        return ResponseHelper::success(data: new DashboardResource((object)$data));
    }
}
