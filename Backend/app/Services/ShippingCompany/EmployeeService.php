<?php

namespace App\Services\ShippingCompany;

use Illuminate\Http\Request;
use App\Enums\AccountStatus;
use App\Models\ShippingCompanyUser;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class EmployeeService{

    public function getAll(ShippingCompanyUser $manager, Request $request)
    {
        return ShippingCompanyUser::where('manager_id', $manager->id)
        ->paginate($request->perPage ?? 5);
    }

    public function getOne(ShippingCompanyUser $manager , int $id)
    {
        $employee = ShippingCompanyUser::where('id', $id)
        ->where('manager_id', $manager->id)
        ->first();

        if (!$employee) {
            throw new ModelNotFoundException("Employee not found or doesn't belong to your company.");
        }

        return $employee;   
     }

    public function create(ShippingCompanyUser $manager, array $data)
    {
        $data ['manager_id'] = $manager->id;
        $data ['account_status'] = AccountStatus::VERIFIED->value;
        $employee = ShippingCompanyUser::create($data);
        // $manager->notify(new \App\Notifications\SendPushNotification());
        return $employee;
    }

    public function update(ShippingCompanyUser $manager, int $id, array $data)
    {
        $employee = $this->getOne($manager, $id);
        $employee->update($data);
        return $employee;
    }

    public function delete(ShippingCompanyUser $manager, int $id)
    {
        $employee = $this->getOne($manager, $id);
        $employee->delete();
    }

    public function changeAccountStatus(ShippingCompanyUser $manager, int $id, int $status)
    {
        if (!in_array($status, [1,2,3,4])) {
            throw new \InvalidArgumentException(__('messages.account_status_invalid'));
        }
        $employee = $this->getOne($manager, $id);

        $employee['account_status'] = $status;
        $employee->save();
        
        return strtoupper(AccountStatus::getLabel((int) $status));
    }
}