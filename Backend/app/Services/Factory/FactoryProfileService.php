<?php

namespace App\Services\Factory;

use App\Models\Factory;
use App\Enums\AccountStatus;
use App\Filters\FactoryFilter;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class FactoryProfileService
{
    public function getPublicFactoryDetails(int $factoryId): Factory
    {
        $factory = Factory::with(['addresses.city', 'user'])->where('active_status', true)
            ->whereHas('user', function ($query) {$query->where('account_status', AccountStatus::VERIFIED->value);
            })
            ->find($factoryId);

        if (!$factory) {
            throw new ModelNotFoundException(__('messages.factory_not_found'));
        }

        return $factory;
    }

    public function getPublicFactoryList(FactoryFilter $filter)
    {
        $query = Factory::query()
        ->with(['addresses' => fn($q) => $q->where('is_main', true)->with('city'), 'user']);
        return $filter->apply($query)->paginate($filter->perPage());

    }
}