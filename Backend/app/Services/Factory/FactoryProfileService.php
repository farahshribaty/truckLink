<?php

namespace App\Services\Factory;

use App\Enums\AccountStatus;
use App\Models\Factory;
use App\Models\FactoryUser;
use Illuminate\Support\Facades\Log;
use Exception;

class FactoryProfileService
{
    /**
     * Get public factory details.
     *
     * @param FactoryUser $user
     * @param int $factoryId
     * @return array
     */
    public function getPublicFactoryDetails(FactoryUser $user, int $factoryId): array
    {
        try {
            // Find factory
            $factory = Factory::with(['addresses.city', 'user'])
                ->where('active_status', true)
                ->whereHas('user', function($query) {
                    $query->where('account_status', AccountStatus::VERIFIED->value);
                })
                ->find($factoryId);
            
            if (!$factory) {
                return [
                    'success' => false,
                    'message' => 'messages.factory_not_found',
                    'error_type' => 'factory_not_found'
                ];
            }
            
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
                'admin_user' => $factory->user && $factory->user->is_admin ? [
                    'id' => $factory->user->id,
                    'name' => $factory->user->name,
                    'email' => $factory->user->email,
                ] : null,
            ];
            
            return [
                'success' => true,
                'message' => 'messages.factory_details_fetched_successfully',
                'data' => $factoryDetails
            ];
        
        } catch (Exception $e) {
            Log::error("Error fetching public factory details: " . $e->getMessage(), [
                'factory_id' => $factoryId,
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.factory_details_fetch_failed',
                'error_type' => 'factory_details_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get a list of factories with basic details.
     *
     * @param FactoryUser $user
     * @param array $filters
     * @return array
     */
    public function getPublicFactoryList(FactoryUser $user, array $filters = []): array
    {
        try {
            $query = Factory::query()
                ->with([
                    'addresses' => fn($q) => $q->where('is_main', true)->with('city'),
                    'user'
                ])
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

            // Transform the data to include admin user information
            $factories->through(function ($factory) {
                $factory->admin_user = $factory->user && $factory->user->is_admin ? [
                    'id' => $factory->user->id,
                    'name' => $factory->user->name,
                    'email' => $factory->user->email,
                ] : null;
                return $factory;
            });
        
            return [
                'success' => true,
                'message' => 'messages.factories_fetched_successfully',
                'data' => $factories
            ];
        
        } catch (Exception $e) {
            Log::error("Error fetching public factory list: " . $e->getMessage(), [
                'user_id' => $user->id,
                'filters' => $filters,
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.factories_fetch_failed',
                'error_type' => 'factories_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }
}