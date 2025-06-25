<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class FactoryAddressFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyMainFilter(
            $this->applyCityFilter(
                $this->applySearchFilter(
                    $this->applySortFilter($query)
                )
            )
        );
    }

    protected function applyMainFilter(Builder $query): Builder
    {
        $isMain = $this->request->query('is_main');
        
        if ($isMain !== null) {
            $query->where('is_main', filter_var($isMain, FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    protected function applyCityFilter(Builder $query): Builder
    {
        $cityId = $this->request->query('city_id');
        
        if ($cityId) {
            $query->where('city_id', $cityId);
        }

        return $query;
    }

    protected function applySearchFilter(Builder $query): Builder
    {
        $search = $this->request->query('search');
        
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('address', 'like', "%{$search}%")
                  ->orWhere('street', 'like', "%{$search}%")
                  ->orWhere('building_number', 'like', "%{$search}%")
                  ->orWhereHas('city', function ($cityQuery) use ($search) {
                      $cityQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sort = $this->request->query('sort');
        
        return match($sort) {
            'address_asc' => $query->orderBy('address', 'asc'),
            'address_desc' => $query->orderBy('address', 'desc'),
            'city_asc' => $query->orderByRelation('city', 'name', 'asc'),
            'city_desc' => $query->orderByRelation('city', 'name', 'desc'),
            'main_first' => $query->orderBy('is_main', 'desc')->orderBy('created_at', 'desc'),
            'created_asc' => $query->orderBy('created_at', 'asc'),
            'created_desc' => $query->orderBy('created_at', 'desc'),
            default => $query->orderBy('is_main', 'desc')->orderBy('created_at', 'desc'),
        };
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }
}