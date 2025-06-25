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

        if ($status && in_array($status, ['Pending', 'Accepted', 'Rejected'])) {
            $statusValue = match($status) {
                'Pending' => RequestStatus::Pending->value,
                'Accepted' => RequestStatus::Accepted->value,
                'Rejected' => RequestStatus::Rejected->value,
            };

            $query->where('status', $statusValue);
        }

        return $query;
    }

    protected function applySortFilter(Builder $query): Builder
    {
        $sortBy = $this->request->query('sort');
        $order = strtolower($this->request->query('order', 'desc'));
    
        $sortableFields = [
            'estimated_cost' => 'estimated_cost',
            'created_at' => 'created_at',
        ];
    
        if (isset($sortableFields[$sortBy])) {
            return $query->orderBy($sortableFields[$sortBy], in_array($order, ['asc', 'desc']) ? $order : 'desc');
        }
    
        return $query->latest();
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }
}
