<?php

namespace App\Services\Admin;

use App\Models\City;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class CityService
{
    /**
     * Get all cities with optional search and pagination.
     */
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $query = City::query();
        if (!empty($filters['search'])) {
            $query->where('name_ar', 'LIKE', '%' . $filters['search'] . '%')
                  ->orWhere('name_en', 'LIKE', '%' . $filters['search'] . '%');
        }
        $perPage = Arr::get($filters, 'per_page', 15);
        return $query->orderBy('id')->paginate($perPage);
    }

    /**
     * Update a city by id.
     */
    public function update(int $id, array $data): City
    {
        $city = City::find($id);
        if (!$city) {
            throw new ModelNotFoundException(__('messages.city_not_found'));
        }
        $city->update(Arr::only($data, ['name_ar', 'name_en']));
        return $city;
    }

    /**
     * Create a new city.
     */
    public function create(array $data): City
    {
        return City::create(Arr::only($data, ['name_ar', 'name_en']));
    }

    /**
     * Delete a city by id.
     */
    public function delete(int $id): void
    {
        $city = City::find($id);
        if (!$city) {
            throw new ModelNotFoundException(__('messages.city_not_found'));
        }
        $city->delete();
    }
} 