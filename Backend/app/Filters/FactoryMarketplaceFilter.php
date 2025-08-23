<?php

namespace App\Filters;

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