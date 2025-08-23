<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShippingCompanyVerificationMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth('shipping')->user();
        
        if (!$user) {
            return ResponseHelper::error(
                'Access denied - Shipping company authentication required',
                null,
                ['error_type' => 'shipping_auth_required'],
                401
            );
        }
        
        // Check if the user is verified
        if ($user->account_status !== AccountStatus::VERIFIED->value) {
            return ResponseHelper::error(
                'Access denied - Shipping company account must be verified',
                null,
                [
                    'error_type' => 'shipping_not_verified',
                    'account_status' => $user->account_status,
                    'account_status_label' => AccountStatus::tryFrom($user->account_status)?->label() ?? 'Unknown'
                ],
                403
            );
        }
        
        return $next($request);
    }
}