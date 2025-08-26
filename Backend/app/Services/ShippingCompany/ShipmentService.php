<?php

namespace App\Services\ShippingCompany;

use Exception;
use App\Models\Invoice;
use App\Models\Shipment;
use Illuminate\Support\Str;
use App\Enums\InvoiceStatus;
use Illuminate\Http\Request;
use App\Enums\ShipmentStatus;
use App\Models\Setting;
use App\Models\ShipmentRequest;
use App\Notifications\Shipment\ShipmentDeliveredNotification;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ShipmentService
{
    public function create(array $data, int $companyId): Shipment
    {
        $shipmentRequest = ShipmentRequest::with('items')->find($data['shipment_request_id']);

        $shipment = Shipment::create([
            'shipment_request_id' => $shipmentRequest->id,
            'shipping_company_id' => $companyId,
            'tracking_code' => Str::uuid(),
            'total_weight' => $shipmentRequest->items->sum('weight'),
            'total_volume' => $shipmentRequest->items->sum('volume'),
            'payment_status' => InvoiceStatus::Unpaid->value,
            'shipment_status' => ShipmentStatus::PENDING->value,
        ]);

        $acceptedOffer = $shipment->acceptedOffer()->first();
        if (!$acceptedOffer) {
            throw new Exception("No accepted offer found for this shipment.");
        }
        
        $invoice['commission_value'] = (int)Setting::where('key', 'percentage')->value('value');
        $invoice['shipment_id'] = $shipment->id;
        $invoice['factory_id'] = $shipment->shipmentRequest->factory_id;
        $invoice['amount'] = $acceptedOffer->estimated_cost;
        $invoice = Invoice::create($invoice);

        return $shipment->load('invoice');
        
    }

    public function getAllForShippingCompany(int $companyId ,$filter)
    {
        $shipments = Shipment::where('shipping_company_id', $companyId)
                ->with(['shipmentRequest' , 'invoice' ,'acceptedOffer']);

        return $filter->apply($shipments)->paginate($filter->perPage());
    }

    public function getOneForShippingCompany(int $shipmentId, int $companyId): Shipment
    {
        $shipment = Shipment::where('id', $shipmentId)
            ->where('shipping_company_id', $companyId)
            ->with(['shipmentRequest.receiverCity' , 'shipmentRequest.items' ,'invoice' , 'acceptedOffer'])
            ->first();

        if (!$shipment) {
            throw new ModelNotFoundException(__('messages.shipment_not_found',['id' => $shipmentId]));
        }

        return $shipment;
    }
    
    public function getAllForFactory(int $factoryId, $filter)
    {
        $shipments = Shipment::whereHas('shipmentRequest', function($q) use ($factoryId) {
            $q->where('factory_id', $factoryId);
        })->with('shipmentRequest', 'invoice');
        return $filter->apply($shipments)->paginate($filter->perPage());
    }

    public function getOneForFactory(int $shipmentId, int $factoryId)
    {
        $shipment = Shipment::where('id', $shipmentId)
            ->whereHas('shipmentRequest', function($q) use ($factoryId) {
                $q->where('factory_id', $factoryId);
        })->with('shipmentRequest.receiverCity' ,'shipmentRequest.items', 'invoice' , 'acceptedOffer')
        ->firstOrFail();

        if (!$shipment) {
            throw new ModelNotFoundException('Shipment not found.');
        }
        return $shipment;
    }
    
    public function getShipmentsToFactory(int $companyId, int $factoryId, Request $request)
    {
        return Shipment::where('shipping_company_id', $companyId)
            ->whereHas('shipmentRequest', function ($q) use ($factoryId) {
                $q->where('factory_id', $factoryId);
            })->with('shipmentRequest','acceptedOffer')
            ->paginate($request->perPage ?? 5);
    }

    public function getShipmentsFromCompany(int $factoryId, int $companyId, Request $request)
    {
        return Shipment::where('shipping_company_id', $companyId)
            ->whereHas('shipmentRequest', function ($q) use ($factoryId) {
                $q->where('factory_id', $factoryId);
            })->with('shipmentRequest')
            ->paginate($request->perPage ?? 5);
    }

    /**
     * Get shipment requests assigned to this shipping company.
     */
    public function getAssignedRequests(int $companyId, $filter)
    {
        $requests = \App\Models\ShipmentRequest::where('shipping_company_id', $companyId)
            ->with(['factory', 'factoryAddress.city', 'receiverCity', 'items'])
            ->orderByDesc('created_at');
        return $filter->apply($requests)->paginate($filter->perPage());
    }

    public function rateShipment(Shipment $shipment, $user, array $data)
    {
        if ($shipment->shipment_status->value !== ShipmentStatus::DELIVERED->value) {
            throw new Exception(__('messages.only_delivered_shipments_can_be_rated'));
        }
        if ($shipment->ratings()->where('user_id', $user->id)->exists()) {
            throw new Exception(__('messages.shipment_already_rated'));
        }
        // Ensure user exists in users table
        $userModel = \App\Models\User::where('email', $user->email)->first();
        if (!$userModel) {
            $userModel = \App\Models\User::create([
                'user_name' => $user->name ?? $user->email,
                'name' => $user->name ?? $user->email, 
                'email' => $user->email,
                'password' => bcrypt(uniqid()), 
            ]);
        }
        $shipment->rate($data['rating'], $data['comment'] ?? null, $userModel->id);
        return true;
    }

    public function changeShipmentStatus($companyId ,$shipmentId ,$status)
    {
        $shipment = Shipment::where('id' , $shipmentId)->where('shipping_company_id' , $companyId)->first();
        if(!$shipment)
        {
            throw new ModelNotFoundException(__('messages.shipment_not_found',['id' => $shipmentId]));
        }
        $shipment->update(['shipment_status' => $status]);
        if ($status == ShipmentStatus::DELIVERED->value) {
            $shipment->shipmentRequest?->factory?->user?->notify(new ShipmentDeliveredNotification($shipment));
        }
        return $shipment;
    }
}