<?php

namespace App\Filters;

use App\Enums\ShipmentRequestEnum;
use App\Enums\ShippingType;
use App\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class FactoryMarketplaceFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        // // Always filter for pending requests and verified factories
        // $query->where('status', ShipmentRequestEnum::Pending->value)
        //       ->whereHas('factory.user', function($q) {
        //           $q->where('account_status', AccountStatus::VERIFIED->value);
        //       });

        return $this->applyTypeFilter(
            $this->applyExpressFilter(
                $this->applyDateFilter(
                    $this->applySortFilter($query)
                )
            )
        );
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

    protected function applySortFilter(Builder $query): Builder
    {
        $sort = $this->request->query('sort');
        
        return match($sort) {
            'date_asc' => $query->orderBy('created_at', 'asc'),
            'date_desc' => $query->orderBy('created_at', 'desc'),
            'type_asc' => $query->orderBy('shipping_type', 'asc'),
            'type_desc' => $query->orderBy('shipping_type', 'desc'),
            'express_first' => $query->orderBy('is_express', 'desc')->orderBy('created_at', 'desc'),
            'regular_first' => $query->orderBy('is_express', 'asc')->orderBy('created_at', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 15);
    }
}