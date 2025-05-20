<?php

namespace App\Services\Factory;

use App\Enums\RequestStatus;
use App\Enums\ShipmentRequestEnum;
use App\Models\ShippingOffer;
use App\Models\ShipmentRequest;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FactoryOfferService
{
    /**
     * Get all offers received by a factory.
     *
     * @param int $factoryId
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getReceivedOffers(int $factoryId, array $filters = [])
    {
        // Get shipment request IDs for this factory
        $shipmentRequestIds = ShipmentRequest::where('factory_id', $factoryId)
            ->pluck('id');
        
        // Query offers for these shipment requests
        $query = ShippingOffer::whereIn('shipment_request_id', $shipmentRequestIds)
            ->with(['shippingCompany', 'shipmentRequest']);

        // Apply status filter
        if (isset($filters['status']) && in_array($filters['status'], ['pending', 'accepted', 'rejected'])) {
            $statusValue = match($filters['status']) {
                'pending' => RequestStatus::Pending->value,
                'accepted' => RequestStatus::Accepted->value,
                'rejected' => RequestStatus::Rejected->value,
                default => null
            };
            
            if ($statusValue !== null) {
                $query->where('status', $statusValue);
            }
        }

        // Apply sorting
        if (isset($filters['sort'])) {
            switch($filters['sort']) {
                case 'cost_asc':
                    $query->orderBy('estimated_cost', 'asc');
                    break;
                case 'cost_desc':
                    $query->orderBy('estimated_cost', 'desc');
                    break;
                case 'date_asc':
                    $query->orderBy('created_at', 'asc');
                    break;
                case 'date_desc':
                    $query->orderBy('created_at', 'desc');
                    break;
                default:
                    $query->latest();
            }
        } else {
            $query->latest(); // Default sort by newest
        }

        $perPage = $filters['per_page'] ?? 10;
        return $query->paginate($perPage);
    }

    /**
     * Get offers for a specific shipment request.
     *
     * @param int $requestId
     * @param int $factoryId
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     * @throws ModelNotFoundException
     */
    public function getOffersForRequest(int $requestId, int $factoryId, array $filters = [])
    {
        // Verify the shipment request belongs to this factory
        $request = ShipmentRequest::where('id', $requestId)
            ->where('factory_id', $factoryId)
            ->firstOrFail();
        
        // Query offers for this request
        $query = ShippingOffer::where('shipment_request_id', $requestId)
            ->with(['shippingCompany']);

        // Apply status filter
        if (isset($filters['status']) && in_array($filters['status'], ['pending', 'accepted', 'rejected'])) {
            $statusValue = match($filters['status']) {
                'pending' => RequestStatus::Pending->value,
                'accepted' => RequestStatus::Accepted->value,
                'rejected' => RequestStatus::Rejected->value,
                default => null
            };
            
            if ($statusValue !== null) {
                $query->where('status', $statusValue);
            }
        }

        // Apply sorting
        if (isset($filters['sort'])) {
            switch($filters['sort']) {
                case 'cost_asc':
                    $query->orderBy('estimated_cost', 'asc');
                    break;
                case 'cost_desc':
                    $query->orderBy('estimated_cost', 'desc');
                    break;
                case 'date_asc':
                    $query->orderBy('created_at', 'asc');
                    break;
                case 'date_desc':
                    $query->orderBy('created_at', 'desc');
                    break;
                default:
                    $query->latest();
            }
        } else {
            $query->latest(); // Default sort by newest
        }

        $perPage = $filters['per_page'] ?? 10;
        return $query->paginate($perPage);
    }

    /**
     * Accept an offer.
     *
     * @param int $offerId
     * @param int $factoryId
     * @return ShippingOffer
     * @throws Exception
     */
    public function acceptOffer(int $offerId, int $factoryId)
    {
        DB::beginTransaction();
        try {
            // Find the offer with relationships
            $offer = ShippingOffer::with('shipmentRequest')
                ->findOrFail($offerId);
            
            // Verify shipment request belongs to this factory
            if ($offer->shipmentRequest->factory_id !== $factoryId) {
                throw new Exception(__('messages.unauthorized_offer_access'));
            }
            
            // Verify the offer is pending
            if ($offer->status !== RequestStatus::Pending->value) {
                throw new Exception(__('messages.offer_not_pending'));
            }
            
            // Update offer status to accepted
            $offer->status = RequestStatus::Accepted->value;
            $offer->save();
            
            // Update shipment request status and set accepted offer
            $shipmentRequest = $offer->shipmentRequest;
            $shipmentRequest->status = ShipmentRequestEnum::Accepted->value;
            $shipmentRequest->accepted_offer_id = $offer->id;
            $shipmentRequest->save();
            
            // Reject all other offers for this shipment request
            ShippingOffer::where('shipment_request_id', $offer->shipment_request_id)
                ->where('id', '!=', $offerId)
                ->update(['status' => RequestStatus::Rejected->value]);
            
            DB::commit();
            
            // Reload the offer with relationships
            return $offer->fresh(['shippingCompany', 'shipmentRequest']);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error accepting offer: ' . $e->getMessage(), [
                'offer_id' => $offerId,
                'factory_id' => $factoryId,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Reject an offer.
     *
     * @param int $offerId
     * @param int $factoryId
     * @return ShippingOffer
     * @throws Exception
     */
    public function rejectOffer(int $offerId, int $factoryId)
    {
        DB::beginTransaction();
        try {
            // Find the offer with relationships
            $offer = ShippingOffer::with('shipmentRequest')
                ->findOrFail($offerId);
            
            // Verify shipment request belongs to this factory
            if ($offer->shipmentRequest->factory_id !== $factoryId) {
                throw new Exception(__('messages.unauthorized_offer_access'));
            }
            
            // Verify the offer is pending
            if ($offer->status !== RequestStatus::Pending->value) {
                throw new Exception(__('messages.offer_not_pending'));
            }
            
            // Update offer status to rejected
            $offer->status = RequestStatus::Rejected->value;
            $offer->save();
            
            DB::commit();
            
            // Reload the offer with relationships
            return $offer->fresh(['shippingCompany', 'shipmentRequest']);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error rejecting offer: ' . $e->getMessage(), [
                'offer_id' => $offerId,
                'factory_id' => $factoryId,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}