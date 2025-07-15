<?php

namespace App\Filters;

use App\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PendingVerificationFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyAccountStatusFilter(
            $this->applyDateFilter(
                $this->applyUpdateFilter(
                    $this->applySearchFilter(
                        $this->applySortFilter($query)
                    )
                )
            )
        );
    }

    protected function applyDateFilter(Builder $query): Builder
    {
        $dateFrom = $this->request->query('date_from');
        $dateTo = $this->request->query('date_to');

        if ($dateFrom) {
            $query->whereDate('registration_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('registration_date', '<=', $dateTo);
        }

        return $query;
    }

    protected function applyUpdateFilter(Builder $query): Builder
    {
        $isUpdate = $this->request->query('is_update');
        
        if ($isUpdate !== null && $isUpdate !== '') {
            // This will be handled at the verification request level
            // For now, we'll just return the query as is
        }

        return $query;
    }

    protected function applySearchFilter(Builder $query): Builder
    {
        $search = $this->request->query('search');
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('factory_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('first_name', 'LIKE', "%{$search}%")
                        ->orWhere('last_name', 'LIKE', "%{$search}%")
                        ->orWhere('user_name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
            });
        }

        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sort = $this->request->query('sort');
        
        return match($sort) {
            'name_asc' => $query->orderBy('factory_name', 'asc'),
            'name_desc' => $query->orderBy('factory_name', 'desc'),
            'date_asc' => $query->orderBy('registration_date', 'asc'),
            'date_desc' => $query->orderBy('registration_date', 'desc'),
            'created_asc' => $query->orderBy('created_at', 'asc'),
            'created_desc' => $query->orderBy('created_at', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };
    }

    protected function applyAccountStatusFilter(Builder $query): Builder
    {
        $accountStatus = $this->request->query('account_status');
        if ($accountStatus !== null && $accountStatus !== '') {
            $query->whereHas('user', function($q) use ($accountStatus) {
                $q->where('account_status', $accountStatus);
            });
        }
        return $query;
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }
}