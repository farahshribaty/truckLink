<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureShippingUserIsAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        auth()->shouldUse('shipping'); 

        if (auth('shipping')->check()) {
            return $next($request);
        }

        return response()->json(['message' => 'Unauthorized'], 403);
    }
}
