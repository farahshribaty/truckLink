<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class GeneralFilter
{
    protected Builder $builder;
    protected Request $request;
    protected array $safeParams = ['page', 'per_page', 'sort', 'order'];
    protected array $filters = [];

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply($query)
    {
        foreach ($this->request->except($this->safeParams) as $key => $value) {
            if (!is_null($value) && $value !== '') {
                $query->where($key, $value);
            }
        }

        if ($sortBy = $this->request->get('sort')) {
            $order = $this->request->get('order', 'asc'); 
            $query->orderBy($sortBy, $order);
        } else {
            $query->latest(); 
        }

        return $query;
    }

    public function perPage(): int
    {
        return (int) $this->request->get('per_page', 15);
    }
}
