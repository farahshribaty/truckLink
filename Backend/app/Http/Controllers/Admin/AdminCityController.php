<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\CityService;
use App\Http\Resources\Admin\CityResource;
use App\Http\Resources\Admin\CityCollection;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Helpers\ResponseHelper;

class AdminCityController extends Controller
{
    protected CityService $cityService;

    public function __construct(CityService $cityService)
    {
        $this->cityService = $cityService;
    }

    /**
     * List cities (with search and pagination)
     */
    public function index(Request $request)
    {
        try {
            $filters = $request->only(['search', 'per_page']);
            $cities = $this->cityService->getAll($filters);
            return ResponseHelper::success('messages.cities_fetched_successfully', CityResource::collection($cities));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.failed_to_fetch_cities', null, ['error' => $e->getMessage()]);
        }
    }

    /**
     * Update a city
     */
    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'name_ar' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
        ]);
        try {
            $city = $this->cityService->update($id, $validated);
            return ResponseHelper::success('messages.city_updated_successfully', new CityResource($city));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.city_update_failed', null, ['error' => $e->getMessage()], 404);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name_ar' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
        ]);
        try {
            $city = $this->cityService->create($validated);
            return ResponseHelper::success('messages.city_created_successfully', new CityResource($city));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.city_create_failed', null, ['error' => $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        try {
            $this->cityService->delete($id);
            return ResponseHelper::success('messages.city_deleted_successfully');
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.city_delete_failed', null, ['error' => $e->getMessage()], 404);
        }
    }

    public function allCities()
    {
        $cities = \App\Models\City::select('id', 'name_en', 'name_ar')->orderBy('id')->get();
        return ResponseHelper::success('messages.cities_fetched_successfully', $cities);
    }
} 