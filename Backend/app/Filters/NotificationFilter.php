<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class NotificationFilter
{
    protected Request $request;
    protected Builder $query;

    // أسماء الفلاتر = أسماء الميثودات تحت
    protected array $filters = [
        'is_read',
        'type',
        'date_from',
        'date_to',
        'search',
        'sort',
    ];

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply(Builder $query): Builder
    {
        $this->query = $query;

        foreach ($this->filters as $filter) {
            if (method_exists($this, $filter) && $this->request->filled($filter)) {
                $this->$filter($this->request->get($filter));
            }
        }

        return $this->query;
    }

    protected function is_read($value)
    {
        $isRead = filter_var($value, FILTER_VALIDATE_BOOLEAN);

        if ($isRead) {
            $this->query->whereNotNull('read_at');
        } else {
            $this->query->whereNull('read_at');
        }
    }

    protected function type($value)
    {
        $this->query->where('data->type', $value);
        // أو:
        // $this->query->whereJsonContains('data->type', $value);
    }

    protected function date_from($value)
    {
        $this->query->whereDate('created_at', '>=', $value);
    }

    protected function date_to($value)
    {
        $this->query->whereDate('created_at', '<=', $value);
    }

    protected function search($value)
    {
        $this->query->where('data', 'LIKE', "%$value%");
    }

    protected function sort($value)
    {
        $sortOrder = strtolower($this->request->get('order', 'desc'));
        if (!in_array($sortOrder, ['asc', 'desc'])) {
            $sortOrder = 'desc';
        }
    
        $sortable = ['created_at', 'updated_at','id'];
        $sortBy = in_array($value, $sortable) ? $value : 'created_at';
    
        $this->query->orderBy($sortBy, $sortOrder)
                    ->orderBy('id', $sortOrder);
    }

    public function perPage(): int
    {
        return (int) $this->request->query('per_page', 10);
    }   
}
