<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TripFilter
{
    protected Request $request;

    protected array $allowedStatuses = [0, 1, 2, 3,4]; 
    protected array $allowedTypes = [0, 1];

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyStatusFilter(
            $this->applyTypeFilter(
                $this->applyCityFilters(
                    $this->applyDateFilters(
                        $this->applySortFilter(
                            $this->applySearchFilter($query)
                        )
                    )
                )
            )
        );
    }

    protected function applySearchFilter(Builder $query): Builder
    {
        $search = $this->request->query('search');
        if ($search) {
            $query->where('id', 'LIKE', "%{$search}%");
        }
        return $query;
    }

    protected function applyStatusFilter(Builder $query): Builder
    {
        $status = $this->request->query('status');
        if (!is_null($status)) {
            if (!in_array((int)$status, $this->allowedStatuses, true)) {
                abort(422, __('messages.trip_status_invalid'));
            }
            $query->where('status', (int)$status);
        }
        return $query;
    }

    protected function applyTypeFilter(Builder $query): Builder
    {
        $type = $this->request->query('type');
        if (!is_null($type)) {
            if (!in_array((int)$type, $this->allowedTypes, true)) {
                abort(422, __('messages.trip_type_invalid'));
            }
            $query->where('type', (int)$type);
        }
        return $query;
    }

    protected function applyCityFilters(Builder $query): Builder
    {
        $startCityId = $this->request->query('start_city_id');
        if ($startCityId) {
            $query->where('start_city_id', $startCityId);
        }

        $endCityId = $this->request->query('end_city_id');
        if ($endCityId) {
            $query->where('end_city_id', $endCityId);
        }

        return $query;
    }

    protected function applyDateFilters(Builder $query): Builder
    {
        $startTimeFrom = $this->request->query('start_time_from');
        if ($startTimeFrom) {
            $query->where('start_time', '>=', $startTimeFrom);
        }

        $startTimeTo = $this->request->query('start_time_to');
        if ($startTimeTo) {
            $query->where('start_time', '<=', $startTimeTo);
        }

        $endTimeFrom = $this->request->query('end_time_from');
        if ($endTimeFrom) {
            $query->where('end_time', '>=', $endTimeFrom);
        }

        $endTimeTo = $this->request->query('end_time_to');
        if ($endTimeTo) {
            $query->where('end_time', '<=', $endTimeTo);
        }

        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sortBy = $this->request->query('sort');
        $order = strtolower($this->request->query('order', 'desc'));

        $sortableFields = [
            'start_time' => 'start_time',
            'end_time' => 'end_time',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];

        if (isset($sortableFields[$sortBy])) {
            return $query->orderBy($sortableFields[$sortBy], in_array($order, ['asc', 'desc']) ? $order : 'desc');
        }

        return $query->latest();
    }

    public function perPage(): int
    {
        return (int)$this->request->query('per_page', 15);
    }
}
