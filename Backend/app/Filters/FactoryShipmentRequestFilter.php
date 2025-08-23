<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class FactoryShipmentRequestFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyWeightVolumeFilter(
            $this->applyStatusFilter(
                $this->applyTypeFilter(
                    $this->applyExpressFilter(
                        $this->applyDateFilter(
                            $this->applySearchFilter(
                                $this->applySortFilter($query)
                            )
                        )
                    )
                )
            )
        );
    }

    protected function applyStatusFilter(Builder $query): Builder
    {
        $status = $this->request->query('status');
        
        if ($status !== null && is_numeric($status)) {
            $query->where('status', (int)$status);
        }

        return $query;
    }

    protected function applyTypeFilter(Builder $query): Builder
    {
        $type = $this->request->query('type');
        
        if ($type !== null && is_numeric($type)) {
            $query->where('shipping_type', (int)$type);
        }

        return $query;
    }

    protected function applyExpressFilter(Builder $query): Builder
    {
        $isExpress = $this->request->query('is_express');
        
        if ($isExpress !== null && $isExpress !== '') {
            $query->where('is_express', filter_var($isExpress, FILTER_VALIDATE_BOOLEAN));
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
                $q->where('receiver_name', 'LIKE', "%{$search}%")
                  ->orWhere('receiver_phone', 'LIKE', "%{$search}%")
                  ->orWhere('receiver_address', 'LIKE', "%{$search}%");
            });
        }

        return $query;
    }

    protected function applyWeightVolumeFilter(Builder $query): Builder
    {
        $minWeight = $this->request->query('min_weight');
        $maxWeight = $this->request->query('max_weight');
        $minVolume = $this->request->query('min_volume');
        $maxVolume = $this->request->query('max_volume');

        if ($minWeight || $maxWeight || $minVolume || $maxVolume) {
            $query->whereHas('items', function($q) use ($minWeight, $maxWeight, $minVolume, $maxVolume) {
                if ($minWeight) {
                    $q->where('weight', '>=', (float)$minWeight);
                }
                if ($maxWeight) {
                    $q->where('weight', '<=', (float)$maxWeight);
                }
                if ($minVolume) {
                    $q->where('volume', '>=', (float)$minVolume);
                }
                if ($maxVolume) {
                    $q->where('volume', '<=', (float)$maxVolume);
                }
            });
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
        return (int) $this->request->query('per_page', 15);
    }
}