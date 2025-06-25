<?php

namespace App\Filters;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class VerificationRequestFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyStatusFilter(
            $this->applyDateFilter(
                $this->applySortFilter($query)
            )
        );
    }

    protected function applyStatusFilter(Builder $query): Builder
    {
        $status = $this->request->query('status');
        
        if ($status && in_array($status, ['pending', 'approved', 'rejected'])) {
            $statusValue = match($status) {
                'pending' => RequestStatus::Pending->value,
                'approved' => RequestStatus::Accepted->value,
                'rejected' => RequestStatus::Rejected->value,
            };
            $query->where('status', $statusValue);
        }

        return $query;
    }

    protected function applyDateFilter(Builder $query): Builder
    {
        $dateFrom = $this->request->query('date_from');
        $dateTo = $this->request->query('date_to');

        if ($dateFrom) {
            $query->whereDate('submitted_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('submitted_at', '<=', $dateTo);
        }

        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sort = $this->request->query('sort');
        
        return match($sort) {
            'date_asc' => $query->orderBy('submitted_at', 'asc'),
            'date_desc' => $query->orderBy('submitted_at', 'desc'),
            'processed_asc' => $query->orderBy('processed_at', 'asc'),
            'processed_desc' => $query->orderBy('processed_at', 'desc'),
            'status_asc' => $query->orderBy('status', 'asc'),
            'status_desc' => $query->orderBy('status', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }
}