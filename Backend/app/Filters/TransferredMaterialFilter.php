<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TransferredMaterialFilter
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
        $this->search()->sort();
        
        return $this->query;
    }

    protected function search(): self
    {
        if ($this->request->filled('search')) {
            $this->query->where('name', 'like', '%' . $this->request->search . '%');
        }

        return $this;
    }

    protected function sort(): self
    {
        $sortBy = $this->request->get('sort_by', 'id');
        $sortDirection = $this->request->get('sort_direction', 'asc');

        $this->query->orderBy($sortBy, $sortDirection);

        return $this;
    }
    
    public function perPage(): int
    {
        return (int)$this->request->query('per_page', 15);
    }
}
