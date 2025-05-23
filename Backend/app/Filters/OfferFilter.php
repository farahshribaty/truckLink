<?php

namespace App\Filters;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class OfferFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyStatusFilter(
                    $this->applySortFilter($query)
               );
    }

    protected function applyStatusFilter(Builder $query): Builder
    {
        $status = $this->request->query('status');

        if ($status && in_array($status, ['pending', 'accepted', 'rejected'])) {
            $statusValue = match($status) {
                'pending' => RequestStatus::Pending->value,
                'accepted' => RequestStatus::Accepted->value,
                'rejected' => RequestStatus::Rejected->value,
            };

            $query->where('status', $statusValue);
        }

        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sort = $this->request->query('sort');

        return match($sort) {
            'cost_asc' => $query->orderBy('estimated_cost', 'asc'),
            'cost_desc' => $query->orderBy('estimated_cost', 'desc'),
            'date_asc' => $query->orderBy('created_at', 'asc'),
            'date_desc' => $query->orderBy('created_at', 'desc'),
            default => $query->latest(),
        };
    }

    public function perPage(): int
    {
        return (int) $this->request->query('perPage', 10);
    }
}
