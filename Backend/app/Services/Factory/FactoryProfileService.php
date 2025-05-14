<?php

namespace App\Services\Factory;

use App\Enums\AccountStatus;
use App\Helpers\ResponseHelper;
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
            
            return ResponseHelper::success(
                'messages.factory_details_fetched_successfully',
                ['factory' => $factoryDetails]
            );
        } catch (Exception $e) {
            Log::error("Error fetching public factory details: " . $e->getMessage(), [
                'factory_id' => $factoryId,
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.factory_details_fetch_failed',
                null,
                ['error_type' => 'factory_details_fetch_failed', 'error' => $e->getMessage()]
            );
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
            $query = Factory::with(['addresses.city'])
                ->where('active_status', true)
                ->whereHas('user', function($query) {
                    $query->where('account_status', AccountStatus::VERIFIED->value);
                });
            
            // Apply filters
            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $query->where('factory_name', 'LIKE', "%{$search}%");
            }
            
            if (!empty($filters['city_id'])) {
                $query->whereHas('addresses', function($q) use ($filters) {
                    $q->where('city_id', $filters['city_id']);
                });
            }
            
            // Pagination
            $perPage = $filters['per_page'] ?? 15;
            $factories = $query->paginate($perPage);
            
            // Transform to simple format
            $simpleFactories = $factories->map(function($factory) {
                $mainAddress = $factory->addresses->where('is_main', true)->first();
                
                return [
                    'id' => $factory->id,
                    'factory_name' => $factory->factory_name,
                    'city' => $mainAddress && $mainAddress->city ? $mainAddress->city->name_en : null,
                    'city_id' => $mainAddress && $mainAddress->city ? $mainAddress->city->id : null,
                ];
            });
            
            return ResponseHelper::success(
                'messages.factories_fetched_successfully',
                [
                    'factories' => $simpleFactories,
                    'pagination' => [
                        'total' => $factories->total(),
                        'per_page' => $factories->perPage(),
                        'current_page' => $factories->currentPage(),
                        'last_page' => $factories->lastPage(),
                    ]
                ]
            );
        } catch (Exception $e) {
            Log::error("Error fetching factories list: " . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.factories_fetch_failed',
                null,
                ['error_type' => 'factories_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
}