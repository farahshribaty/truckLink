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

    public function apply(Builder $query): Builder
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

    protected function applyReadStatusFilter(Builder $query): Builder
    {
        $isRead = $this->request->query('is_read');
        
        if ($isRead !== null && $isRead !== '') {
            $query->where('read', filter_var($isRead, FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    protected function applyTypeFilter(Builder $query): Builder
    {
        $type = $this->request->query('type');
        
        if ($type) {
            $query->where('type', $type);
        }

        return $query;
    }

    protected function applyDateFilter(Builder $query): Builder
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

    protected function applySearchFilter(Builder $query): Builder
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

    protected function applySortFilter(Builder $query): Builder
    {
        $sort = $this->request->query('sort');
        
        return match($sort) {
            'title_asc' => $query->orderBy('title', 'asc'),
            'title_desc' => $query->orderBy('title', 'desc'),
            'type_asc' => $query->orderBy('type', 'asc'),
            'type_desc' => $query->orderBy('type', 'desc'),
            'read_first' => $query->orderBy('read', 'asc')->orderBy('created_at', 'desc'),
            'unread_first' => $query->orderBy('read', 'desc')->orderBy('created_at', 'desc'),
            'created_asc' => $query->orderBy('created_at', 'asc'),
            'created_desc' => $query->orderBy('created_at', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }
}