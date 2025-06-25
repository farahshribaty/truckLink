<?php

namespace App\Filters;

use App\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class EmployeeFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyStatusFilter(
            $this->applySearchFilter(
                $this->applySortFilter($query)
            )
        );
    }

    protected function applyStatusFilter(Builder $query): Builder
    {
        $status = $this->request->query('status');
        
        if ($status && in_array($status, ['active', 'pending', 'suspended', 'blocked', 'verified'])) {
            $statusValue = match($status) {
                'active' => AccountStatus::ACTIVE->value,
                'pending' => AccountStatus::PENDING->value,
                'suspended' => AccountStatus::SUSPENDED->value,
                'blocked' => AccountStatus::BLOCKED->value,
                'verified' => AccountStatus::VERIFIED->value,
            };
            $query->where('account_status', $statusValue);
        }

        return $query;
    }

    protected function applySearchFilter(Builder $query): Builder
    {
        $search = $this->request->query('search');
        
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sort = $this->request->query('sort');
        
        return match($sort) {
            'name_asc' => $query->orderBy('first_name', 'asc')->orderBy('last_name', 'asc'),
            'name_desc' => $query->orderBy('first_name', 'desc')->orderBy('last_name', 'desc'),
            'email_asc' => $query->orderBy('email', 'asc'),
            'email_desc' => $query->orderBy('email', 'desc'),
            'username_asc' => $query->orderBy('user_name', 'asc'),
            'username_desc' => $query->orderBy('user_name', 'desc'),
            'created_asc' => $query->orderBy('created_at', 'asc'),
            'created_desc' => $query->orderBy('created_at', 'desc'),
            'status_asc' => $query->orderBy('account_status', 'asc'),
            'status_desc' => $query->orderBy('account_status', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }
}