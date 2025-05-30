<?php

namespace App\Http\Controllers\Admin;

use App\Filters\GeneralFilter;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\VerificationRequestsResource;
use App\Services\Admin\CompanyManagementService;
use Illuminate\Http\Request;

class CompanyManagementController extends Controller
{
    public function __construct(protected CompanyManagementService $service) {}

    public function verificationsRequests(Request $request)
    {
        try {
            $filters = new GeneralFilter($request);
            $requests = $this->service->getRequests($filters);
            return ResponseHelper::success('messages.success',VerificationRequestsResource::collection($requests)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }
}
