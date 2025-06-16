<?php

namespace App\Services\ShippingCompany;

use App\Models\Driver;
use Illuminate\Http\Request;
use App\Enums\AccountStatus;
use App\Filters\DriverFilter;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DriverService
{
    public function getAll($company, DriverFilter $filter)
    {
        $drivers = Driver::where('shipping_company_id', $company->id);
        return $filter->apply($drivers)->paginate($filter->perPage());

    }

    public function getOne($company, int $id): Driver
    {
        $driver = Driver::where('shipping_company_id', $company->id)->find($id);

        if (! $driver) {
        throw new ModelNotFoundException(__('messages.driver_not_found'));
        }

        return $driver;
    }

    public function create($company, array $data): Driver
    {
        $data['shipping_company_id'] = $company->id;
        $data['account_status'] = AccountStatus::ACTIVE->value;
        $data['is_available'] = true;
        return Driver::create($data);
    }

    public function update($company, int $id, array $data): Driver
    {
        $driver = $this->getOne($company, $id);

        if (array_key_exists('account_status', $data)) {
            if (!in_array($data['account_status'], [0, 1])) {
                throw new \InvalidArgumentException(__('messages.driver_account_status_invalid'));
            }
        }
    
        $driver->update($data);
        return $driver;
    }

    public function delete($company, int $id): void
    {
        $driver = $this->getOne($company, $id);
        $driver->delete();
    }

    public function changeAccountStatus($company, int $id, int $status): string
    {
        if (!in_array($status, [0, 1])) {
            throw new \InvalidArgumentException(__('messages.driver_account_status_invalid'));
        }
        $driver = $this->getOne($company, $id);

        $driver->account_status = $status;
        $driver->save();

        return $status == 1 ? 'activated' : 'deactivated';
    }
}