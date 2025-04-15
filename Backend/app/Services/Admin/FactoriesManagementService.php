<?php
namespace App\Services\Admin;

use App\Models\Factory;
// use App\Models\FactoryUser;
class FactoriesManagementService
{
    /**
     * Get all factories with filtering options.
     * Admin dashboard use only.
     *
     * @param array $filters Filter parameters
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function getAllFactories(array $filters = [], string $lang = 'en'): array
    {
        $query = Factory::with(['user', 'addresses']);
        
        // Apply filters
        if (isset($filters['active_status']) && $filters['active_status'] !== '') {
            $query->where('active_status', $filters['active_status']);
        }
        
        if (isset($filters['search']) && $filters['search']) {
            $search = $filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('factory_name', 'LIKE', "%{$search}%")
                  ->orWhere('contact_person', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('user_name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
            });
        }
        
        if (isset($filters['city_id']) && $filters['city_id']) {
            $query->whereHas('addresses', function($q) use ($filters) {
                $q->where('city_id', $filters['city_id']);
            });
        }
        
        // Sort options
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = $filters['sort_dir'] ?? 'desc';
        $query->orderBy($sortBy, $sortDir);
        
        // Pagination
        $perPage = $filters['per_page'] ?? 10;
        $factories = $query->paginate($perPage);
        
        return [
            'factories' => $factories,
            'total' => $factories->total(),
            'per_page' => $factories->perPage(),
            'current_page' => $factories->currentPage(),
            'last_page' => $factories->lastPage(),
        ];
    }
}