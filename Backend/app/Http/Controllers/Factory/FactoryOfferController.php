<?php

namespace App\Http\Controllers\Factory;

use App\Enums\AccountStatus;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\Factory\FactoryOfferResource;
use App\Services\Factory\FactoryOfferService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FactoryOfferController extends Controller
{
    protected FactoryOfferService $service;

    public function __construct(FactoryOfferService $service)
    {
        $this->service = $service;
    }

    /**
     * Get all offers received by the factory.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getReceivedOffers(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            
            // Verify user has a verified factory
            if ($user->account_status !== AccountStatus::VERIFIED->value) {
                return ResponseHelper::error(
                    'messages.account_not_verified',
                    null,
                    ['error_type' => 'account_not_verified']
                );
            }
            
            if (!$user->factory) {
                return ResponseHelper::error(
                    'messages.no_factory_associated',
                    null,
                    ['error_type' => 'no_factory_associated']
                );
            }
            
            $filters = [
                'status' => $request->query('status'),
                'sort' => $request->query('sort'),
                'per_page' => $request->query('per_page', 10),
            ];

            $offers = $this->service->getReceivedOffers($user->factory->id, $filters);

            return ResponseHelper::success(
                'messages.offers_fetched_successfully',
                [
                    'data' => FactoryOfferResource::collection($offers),
                    'pagination' => [
                        'total' => $offers->total(),
                        'per_page' => $offers->perPage(),
                        'current_page' => $offers->currentPage(),
                        'last_page' => $offers->lastPage(),
                    ]
                ]
            );
        } catch (Exception $e) {
            Log::error('Error fetching received offers: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.offers_fetch_failed',
                null,
                ['error_type' => 'offers_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Get offers for a specific shipment request.
     *
     * @param Request $request
     * @param int $requestId
     * @return JsonResponse
     */
    public function getOffersForRequest(Request $request, int $requestId): JsonResponse
    {
        try {
            $user = auth()->user();
            
            // Verify user has a verified factory
            if ($user->account_status !== AccountStatus::VERIFIED->value) {
                return ResponseHelper::error(
                    'messages.account_not_verified',
                    null,
                    ['error_type' => 'account_not_verified']
                );
            }
            
            if (!$user->factory) {
                return ResponseHelper::error(
                    'messages.no_factory_associated',
                    null,
                    ['error_type' => 'no_factory_associated']
                );
            }
            
            $filters = [
                'status' => $request->query('status'),
                'sort' => $request->query('sort'),
                'per_page' => $request->query('per_page', 10),
            ];

            $offers = $this->service->getOffersForRequest($requestId, $user->factory->id, $filters);

            return ResponseHelper::success(
                'messages.offers_fetched_successfully',
                [
                    'data' => FactoryOfferResource::collection($offers),
                    'pagination' => [
                        'total' => $offers->total(),
                        'per_page' => $offers->perPage(),
                        'current_page' => $offers->currentPage(),
                        'last_page' => $offers->lastPage(),
                    ]
                ]
            );
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error(
                'messages.shipment_request_not_found',
                null,
                ['error_type' => 'shipment_request_not_found'],
                404
            );
        } catch (Exception $e) {
            Log::error('Error fetching offers for request: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'request_id' => $requestId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.offers_fetch_failed',
                null,
                ['error_type' => 'offers_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Accept an offer.
     *
     * @param int $offerId
     * @return JsonResponse
     */
    public function acceptOffer(int $offerId): JsonResponse
    {
        try {
            $user = auth()->user();
            
            // Verify user has a verified factory
            if ($user->account_status !== AccountStatus::VERIFIED->value) {
                return ResponseHelper::error(
                    'messages.account_not_verified',
                    null,
                    ['error_type' => 'account_not_verified']
                );
            }
            
            if (!$user->factory) {
                return ResponseHelper::error(
                    'messages.no_factory_associated',
                    null,
                    ['error_type' => 'no_factory_associated']
                );
            }
            
            $offer = $this->service->acceptOffer($offerId, $user->factory->id);

            return ResponseHelper::success(
                'messages.offer_accepted_successfully',
                new FactoryOfferResource($offer)
            );
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error(
                'messages.offer_not_found',
                null,
                ['error_type' => 'offer_not_found'],
                404
            );
        } catch (Exception $e) {
            Log::error('Error accepting offer: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'offer_id' => $offerId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.offer_acceptance_failed',
                null,
                ['error_type' => 'offer_acceptance_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Reject an offer.
     *
     * @param int $offerId
     * @return JsonResponse
     */
    public function rejectOffer(int $offerId): JsonResponse
    {
        try {
            $user = auth()->user();
            
            // Verify user has a verified factory
            if ($user->account_status !== AccountStatus::VERIFIED->value) {
                return ResponseHelper::error(
                    'messages.account_not_verified',
                    null,
                    ['error_type' => 'account_not_verified']
                );
            }
            
            if (!$user->factory) {
                return ResponseHelper::error(
                    'messages.no_factory_associated',
                    null,
                    ['error_type' => 'no_factory_associated']
                );
            }
            
            $offer = $this->service->rejectOffer($offerId, $user->factory->id);

            return ResponseHelper::success(
                'messages.offer_rejected_successfully',
                new FactoryOfferResource($offer)
            );
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error(
                'messages.offer_not_found',
                null,
                ['error_type' => 'offer_not_found'],
                404
            );
        } catch (Exception $e) {
            Log::error('Error rejecting offer: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'offer_id' => $offerId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.offer_rejection_failed',
                null,
                ['error_type' => 'offer_rejection_failed', 'error' => $e->getMessage()]
            );
        }
    }
}