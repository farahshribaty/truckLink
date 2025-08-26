<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class NotificationFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply($query)
    {
        return $this->applyReadStatusFilter(
            $this->applyTypeFilter(
                $this->applyDateFilter(
                    $this->applySearchFilter(
                        $this->applySortFilter($query)
                    )
                )
            )
        );
    }

    protected function applyReadStatusFilter($query)
    {
        $isRead = $this->request->query('is_read');
        if ($isRead !== null && $isRead !== '') {
            $query->where('read', filter_var($isRead, FILTER_VALIDATE_BOOLEAN));
        }
        return $query;
    }

    protected function applyTypeFilter($query)
    {
        $type = $this->request->query('type');
        if ($type) {
            $query->where('type', $type);
        }
        return $query;
    }

    protected function applyDateFilter($query)
    {
        $dateFrom = $this->request->query('date_from');
        $dateTo = $this->request->query('date_to');

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        return $query;
    }

    protected function applySearchFilter($query)
    {
        $search = $this->request->query('search');
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                  ->orWhere('body', 'LIKE', "%{$search}%");
            });
        }
        return $query;
    }

    protected function applySortFilter($query)
    {
        $sortField = $this->request->query('sort', 'created_at');
        $sortOrder = strtolower($this->request->query('order', 'desc')) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortField, $sortOrder);
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }
}