<?php

namespace App\Services\ShippingCompany;

use App\Enums\TruckStatus;
use App\Models\Truck;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class TruckService
{
    public function getAll($company, Request $request)
    {
        return Truck::where('shipping_company_id', $company->id)->paginate($request->perPage ?? 5);
    }

    public function getOne($company, $id)
    {
        $truck = Truck::where('shipping_company_id', $company->id)->find($id);

        if (!$truck) {
            throw new ModelNotFoundException(__('messages.truck_not_found'));
        }
        return $truck;
    }

    public function create($company, array $data)
    {
        $data['shipping_company_id'] = $company->id;
        return Truck::create($data);
    }

    public function update($company, $id, array $data)
    {
        $truck = $this->getOne($company, $id);
        $truck->update($data);
        return $truck;
    }

    public function delete($manager, $id)
    {
        $truck = $this->getOne($manager, $id);
        $truck->delete();
    }

    public function changeAccountStatus($manager, $id, $status)
    {
        if (!in_array($status, [0, 1 ,2])) {
            throw new \InvalidArgumentException(__('messages.truck_status_invalid'));
        }
        $truck = $this->getOne($manager, $id);

        $truck->status = $status;
        $truck->save();

        return strtoupper(TruckStatus::getLabel((int)$status));
    }
}