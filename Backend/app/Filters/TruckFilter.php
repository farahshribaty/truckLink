<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TruckFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applySearchFilter(
            $this->applyAvailabilityFilter(
                    $this->applyStatusFilter(
                        $this->applySortFilter($query)
                    )
                )
            );
    }

    protected function applyAvailabilityFilter(Builder $query): Builder
    {
        $available = $this->request->query('is_available');

        if (!is_null($available)) {
            if (!in_array($available, ['0', '1', 0, 1, true, false], true)) {
                abort(422, __('messages.truck_account_status_invalid'));
            }
    
        $query->where('is_available', filter_var($available, FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    protected function applySearchFilter(Builder $query): Builder
    {
        $search = $this->request->query('search');

        if ($search) {
            $query->where('plate_number', 'LIKE', "%{$search}%");
        }

        return $query;
    }

    protected function applyStatusFilter(Builder $query): Builder
    {
        $status = $this->request->query('status');

        if (!is_null($status)) {
            if (!in_array($status, ['0', '1' ,'2', 0, 1 ,2], true)) {
                abort(422, __('messages.truck_status_invalid'));
            }

            $query->where('status', $status);
        }

        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sortBy = $this->request->query('sort');
        $order = strtolower($this->request->query('order', 'desc'));

        $sortableFields = [
            'created_at' => 'created_at',
        ];

        if (isset($sortableFields[$sortBy])) {
            return $query->orderBy($sortableFields[$sortBy], in_array($order, ['asc', 'desc']) ? $order : 'desc');
        }

        return $query->latest();
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }
}
