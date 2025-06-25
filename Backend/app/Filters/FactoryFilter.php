<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class FactoryFilter
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        return $this->applyActiveStatusFilter(
            $this->applyAccountStatusFilter(
                $this->applyCityFilter(
                    $this->applySearchFilter(
                        $this->applySortFilter($query)
                    )
                )
            )
        );
    }

    protected function applyActiveStatusFilter(Builder $query): Builder
    {
        $activeStatus = $this->request->query('active_status');
        
        if ($activeStatus !== null && $activeStatus !== '') {
            $query->where('active_status', filter_var($activeStatus, FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    protected function applyAccountStatusFilter(Builder $query): Builder
    {
        $accountStatus = $this->request->query('account_status');
        if ($accountStatus !== null && $accountStatus !== '') {
            $query->whereHas('user', function($q) use($accountStatus){
                $q->where('account_status', $accountStatus);
            });
        }
        return $query;
    }

    protected function applyCityFilter(Builder $query): Builder
    {
        $cityId = $this->request->query('city_id');
        
        if ($cityId) {
            $query->whereHas('addresses', function($q) use ($cityId) {
                $q->where('city_id', $cityId);
            });
        }

        return $query;
    }

    protected function applySearchFilter(Builder $query): Builder
    {
        $search = $this->request->query('search');
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('factory_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('first_name', 'LIKE', "%{$search}%")
                        ->orWhere('last_name', 'LIKE', "%{$search}%")
                        ->orWhere('user_name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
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
            'registration_date' =>'registration_date'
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