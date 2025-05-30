<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAuthorized
{
    public function handle(Request $request, Closure $next, $guard)
    {
        $user = Auth::guard($guard)->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: no user found for this guard.',
            ], 401);
        }

        $providerKey = config("auth.guards.{$guard}.provider");
        $expectedModel = config("auth.providers.{$providerKey}.model");

        if (!$expectedModel || !($user instanceof $expectedModel)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: user model mismatch for this guard.',
            ], 401);
        }

        return $next($request);
    }
}
