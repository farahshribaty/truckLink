<?php

namespace App\Http\Controllers\Factory;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\Factory\DashboardService;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboardService){}

    public function index()
    {
        $data = $this->dashboardService->getDashboardData();
        return ResponseHelper::success(data: $data);
    }
}
