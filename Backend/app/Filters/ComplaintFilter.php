<?php

namespace App\Filters;

use App\Models\Factory;
use App\Models\ShippingCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ComplaintFilter
{
    protected Request $request;
    protected Builder $query;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        $this->query = $query;

        $this->filterByStatus()
            ->filterByDate()
            ->filterByType()
            ->filterByComplainant();

        return $this->query; 
    }

    protected function filterByStatus(): self
    {
        if ($this->request->filled('status')) {
            $this->query->where('status', $this->request->status);
        }

        return $this;
    }

    protected function filterByDate(): self
    {
        if ($this->request->filled('from_date')) {
            $this->query->whereDate('created_at', '>=', $this->request->from_date);
        }

        if ($this->request->filled('to_date')) {
            $this->query->whereDate('created_at', '<=', $this->request->to_date);
        }

        return $this;
    }

    protected function filterByType(): self
    {
        if ($this->request->filled('type_id')) {
            $this->query->where('type_id', $this->request->type_id);
        }

        return $this;
    }

    protected function filterByComplainant(): self
    {
        if ($this->request->filled('isImComplainant') && auth()->check()) {
            $isComplainant = filter_var($this->request->get('isImComplainant'), FILTER_VALIDATE_BOOLEAN);
    
            $user = auth('factory')->user() ?? auth('shipping')->user();

            if ($user instanceof \App\Models\FactoryUser) {
                $model = \App\Models\Factory::class;
                $userId = $user->factory->id; 
            } elseif ($user instanceof \App\Models\ShippingCompanyUser) {
                $model = \App\Models\ShippingCompany::class;
                $userId = $user->shippingCompany->id;
            } else {
                return $this;
            }

            if ($isComplainant) {
                $this->query->where('complainant_type', $model)
                            ->where('complainant_id', $userId);
            } else {
                $this->query->where('defendant_type', $model)
                            ->where('defendant_id', $userId);
            }
        }
    
        return $this;
    }
}
