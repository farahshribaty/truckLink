<?php

namespace App\Filters;

use App\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class FactoryFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyActiveStatusFilter(
            $this->applyVerificationFilter(
                $this->applyCityFilter(
                    $this->applySearchFilter(
                        $this->applySortFilter($query)
                    )
                )
            )
        );
    }

    protected function applyActiveStatusFilter(Builder $query): Builder
    {
        $activeStatus = $this->request->query('active_status');
        
        if ($activeStatus !== null && $activeStatus !== '') {
            $query->where('active_status', filter_var($activeStatus, FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    protected function applyVerificationFilter(Builder $query): Builder
    {
        $isVerified = $this->request->query('is_verified');
        
        if ($isVerified !== null && $isVerified !== '') {
            $query->whereHas('user', function($q) use ($isVerified) {
                if (filter_var($isVerified, FILTER_VALIDATE_BOOLEAN)) {
                    $q->where('account_status', AccountStatus::VERIFIED->value);
                } else {
                    $q->where('account_status', '!=', AccountStatus::VERIFIED->value);
                }
            });
        }

        return $query;
    }

    protected function applyCityFilter(Builder $query): Builder
    {
        $cityId = $this->request->query('city_id');
        
        if ($cityId) {
            $query->whereHas('addresses', function($q) use ($cityId) {
                $q->where('city_id', $cityId);
            });
        }

        return $query;
    }

    protected function applySearchFilter(Builder $query): Builder
    {
        $search = $this->request->query('search');
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('factory_name', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%")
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
            'status_asc' => $query->orderBy('active_status', 'asc'),
            'status_desc' => $query->orderBy('active_status', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };
    }

    public function perPage(): int
    {
        return (int) $this->request->query('perPage', 10);
    }
}