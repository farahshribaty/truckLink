<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Filters\CompanyFilter;

use App\Helpers\ResponseHelper;
use App\Services\Factory\CompanyService;
use App\Http\Resources\Admin\CompanyResource;

class CompanyController extends Controller
{
    public function __construct(protected CompanyService $service) {}

    public function getAllCompanies(Request $request)
    {
        try {
            $filters = new CompanyFilter($request);
            $companies = $this->service->allCompanies($filters);
            return ResponseHelper::success('messages.companies_fetched' , CompanyResource::collection($companies)->resource);
        } catch (\Throwable $e) {
            return ResponseHelper::error('messages.companies_fetched', errors: $e->getMessage());
        }
    }
}
