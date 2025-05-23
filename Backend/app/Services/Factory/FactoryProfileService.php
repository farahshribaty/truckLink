<?php

namespace App\Services\Factory;

use App\Enums\AccountStatus;
use App\Helpers\ResponseHelper;
use App\Http\Resources\Factory\PublicFactoryResource;
use App\Models\Factory;
use App\Models\FactoryUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Exception;

class FactoryProfileService
{
    /**
     * Get public factory details.
     *
     * @param FactoryUser $user
     * @param int $factoryId
     * @return JsonResponse
     */
    public function getPublicFactoryDetails(FactoryUser $user, int $factoryId): JsonResponse
    {
        try {
            // Find factory
            $factory = Factory::with(['addresses.city'])
                ->where('active_status', true)
                ->whereHas('user', function($query) {
                    $query->where('account_status', AccountStatus::VERIFIED->value);
                })
                ->findOrFail($factoryId);
            
            // Get the main address
            $mainAddress = $factory->addresses->where('is_main', true)->first();
            
            // Prepare limited factory details
            $factoryDetails = [
                'id' => $factory->id,
                'factory_name' => $factory->factory_name,
                'registration_date' => $factory->registration_date->format('Y-m-d'),
                'main_address' => $mainAddress ? [
                    'city' => [
                        'id' => $mainAddress->city->id ?? null,
                        'name' => $mainAddress->city->name_en ?? null,
                    ],
                    'address' => $mainAddress->address ?? null,
                ] : null,
                // Add any other public details you want to expose
            ];
            
            return ResponseHelper::success('messages.factory_details_fetched_successfully', $factoryDetails);
        
        } catch (Exception $e) {
            Log::error("Error fetching public factory details: " . $e->getMessage(), [
                'factory_id' => $factoryId,
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error('messages.factory_details_fetch_failed', errors: $e->getMessage());
        }
    }

    /**
     * Get a list of factories with basic details.
     *
     * @param FactoryUser $user
     * @param array $filters
     * @return JsonResponse
     */
    public function getPublicFactoryList(FactoryUser $user, array $filters = []): JsonResponse
    {
        try {
            $query = Factory::query()
            ->with(['addresses' => fn($q) => $q->where('is_main', true)->with('city')])
            ->where('active_status', true)
            ->whereHas('user', fn($q) =>
                $q->where('account_status', AccountStatus::VERIFIED->value)
            );
            
            if (!empty($filters['search'])) {
                $query->where('factory_name', 'LIKE', '%' . $filters['search'] . '%');
            }
    
            if (!empty($filters['city_id'])) {
                $query->whereHas('addresses', fn($q) =>
                    $q->where('is_main', true)->where('city_id', $filters['city_id'])
                );
            }
    
            $perPage = $filters['per_page'] ?? 15;
            $factories = $query->paginate($perPage);
        
            return ResponseHelper::success('messages.factories_fetched_successfully', PublicFactoryResource::collection($factories)->resource);
        
        } catch (Exception $e) {
            return ResponseHelper::error('messages.factories_fetch_failed', errors: $e->getMessage());
        }
    }
}