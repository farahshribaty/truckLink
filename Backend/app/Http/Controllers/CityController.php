<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use Exception;

class CityController extends Controller
{
    /**
     * Get all cities.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            // Get parameters
            $search = $request->input('search', '');
            $perPage = $request->input('per_page', 15);
            
            // Base query
            $query = City::query();
            
            // Apply search if provided
            if ($search) {
                $query->where('name_ar', 'LIKE', "%{$search}%")
                      ->orWhere('name_en', 'LIKE', "%{$search}%");
            }
            
            // Order by name (default by id)
            $query->orderBy('id');
            
            // Paginate results
            $cities = $query->paginate($perPage);
            
            return ResponseHelper::success('Cities fetched successfully', [
                'cities' => $cities,
                'total' => $cities->total(),
                'per_page' => $cities->perPage(),
                'current_page' => $cities->currentPage(),
                'last_page' => $cities->lastPage(),
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error('Failed to fetch cities', null, ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Get a specific city.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id)
    {
        try {
            $city = City::findOrFail($id);
            
            return ResponseHelper::success('City fetched successfully', $city);
        } catch (Exception $e) {
            return ResponseHelper::error('Failed to fetch city', null, ['error' => $e->getMessage()]);
        }
    }


    public function select(Request $request)
    {
        try {
            // Get language from header
            $lang = $request->header('Accept-Language', 'en');
            
            // Get all cities ordered by ID
            $cities = City::orderBy('id')->get()->map(function ($city) use ($lang) {
                return [
                    'id' => $city->id,
                    'name' => $lang == 'ar' ? $city->name_ar : $city->name_en
                ];
            });
            
            return ResponseHelper::success('messages.cities_fetched_successfully', $cities);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.failed_to_fetch_cities', null, ['error' => $e->getMessage()]);
        }
    }
}