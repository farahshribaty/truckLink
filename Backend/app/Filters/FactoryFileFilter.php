<?php

namespace App\Filters;

use App\Enums\FileType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class FactoryFileFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyFileTypeFilter(
            $this->applyDateFilter(
                $this->applySearchFilter(
                    $this->applySortFilter($query)
                )
            )
        );
    }

    protected function applyFileTypeFilter(Builder $query): Builder
    {
        $fileType = $this->request->query('file_type');
        
        if ($fileType && in_array($fileType, ['commercial_register', 'other'])) {
            $fileTypeValue = match($fileType) {
                'commercial_register' => FileType::Commercial_Register->value,
                default => $fileType,
            };
            $query->where('file_type', $fileTypeValue);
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
            $query->where(function ($q) use ($search) {
                $q->where('original_name', 'like', "%{$search}%")
                  ->orWhere('file_name', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sort = $this->request->query('sort');
        
        return match($sort) {
            'name_asc' => $query->orderBy('original_name', 'asc'),
            'name_desc' => $query->orderBy('original_name', 'desc'),
            'size_asc' => $query->orderBy('file_size', 'asc'),
            'size_desc' => $query->orderBy('file_size', 'desc'),
            'type_asc' => $query->orderBy('file_type', 'asc'),
            'type_desc' => $query->orderBy('file_type', 'desc'),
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