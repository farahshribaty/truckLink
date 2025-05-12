<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;

class FactoryVerificationMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = auth('factory')->user();
        
        if (!$user) {
            return ResponseHelper::error(
                'messages.unauthorized',
                null,
                ['error_type' => 'unauthorized'],
                401
            );
        }
        
        if (!$user->isVerified()) {
            return ResponseHelper::error(
                'messages.factory_verification_required',
                null,
                [
                    'error_type' => 'verification_required',
                    'account_status' => $user->account_status,
                    'account_status_label' => $user->account_status_label,
                    'verification_message' => 'messages.please_complete_verification'
                ],
                403
            );
        }
        
        return $next($request);
    }
}