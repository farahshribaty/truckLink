<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CompanyFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyShippingTypeFilter(
            $this->applyIsAvailableFilter(
                $this->applyAccountStatusFilter(
                    $this->applyCityFilter(
                        $this->applySearchFilter(
                            $this->applySortFilter($query)
                        )
                    )
                )
            )
        );
    }

    protected function applyIsAvailableFilter(Builder $query): Builder
    {
        $available = $this->request->query('is_available');
        if ($available !== null && $available !== '') {
            $query->where('is_available', filter_var($available, FILTER_VALIDATE_BOOLEAN));
        }
        return $query;
    }

    protected function applyShippingTypeFilter(Builder $query): Builder
    {
        $type = $this->request->query('shipping_type');
        if ($type !== null && $type !== '') {
            $query->where('shipping_type', $type);
        }
        return $query;
    }

    protected function applyAccountStatusFilter(Builder $query): Builder
    {
        $status = $this->request->query('account_status');
        if ($status !== null && $status !== '') {
            $query->whereHas('user', function ($q) use ($status) {
                $q->where('account_status', $status);
            });
        }
        return $query;
    }

    protected function applyCityFilter(Builder $query): Builder
    {
        $cityId = $this->request->query('city_id');
        if ($cityId) {
            $query->whereHas('branches', function ($q) use ($cityId) {
                $q->where('city_id', $cityId);
            });
        }
        return $query;
    }

    protected function applySearchFilter(Builder $query): Builder
    {
        $search = $this->request->query('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%$search%")
                  ->orWhere('company_email', 'like', "%$search%")
                  ->orWhere('description', 'like', "%$search%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('first_name', 'like', "%$search%")
                         ->orWhere('last_name', 'like', "%$search%")
                         ->orWhere('email', 'like', "%$search%")
                         ->orWhere('phone', 'like', "%$search%");
                  });
            });
        }
        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sortBy = $this->request->query('sort', 'created_at');
        $order = strtolower($this->request->query('order', 'desc'));

        $allowed = [
            'created_at' => 'created_at',
            'founding_date' => 'founding_date',
        ];

        if (isset($allowed[$sortBy])) {
            return $query->orderBy($allowed[$sortBy], in_array($order, ['asc', 'desc']) ? $order : 'desc');
        }

        return $query->latest();
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }
}