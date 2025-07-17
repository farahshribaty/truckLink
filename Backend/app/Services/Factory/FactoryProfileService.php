<?php

namespace App\Services\Factory;

use App\Models\Factory;
use App\Enums\AccountStatus;
use App\Filters\FactoryFilter;
use App\Models\FactoryUser;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class FactoryProfileService
{
    public function getPublicFactoryDetails(int $factoryId): FactoryUser
    {
        $factory = Factory::with('user') 
        ->findOrFail($factoryId);

        if (!$factory) {
            throw new ModelNotFoundException(__('messages.factory_not_found'));
        }
        $user = $factory->user;

        $user->load(['factory','addresses.city','commercialRecords','employees']);

        return $user;
    }

    public function getPublicFactoryList(FactoryFilter $filter)
    {
        $query = Factory::query()
        ->with(['addresses' => fn($q) => $q->where('is_main', true)->with('city'), 'user']);
        return $filter->apply($query)->paginate($filter->perPage());

    }
}