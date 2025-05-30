<?php

namespace App\Services\Admin;

use App\Enums\RequestStatus;
use App\Filters\GeneralFilter;
use App\Models\VerificationRequest;

class CompanyManagementService
{
    public function getRequests(GeneralFilter $filter)
    {
        $query = VerificationRequest::whereNotNull('company_id');
        return $filter->apply($query)->paginate($filter->perPage());
    }
}