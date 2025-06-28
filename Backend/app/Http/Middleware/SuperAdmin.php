<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use Symfony\Component\HttpFoundation\Response;

class SuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->isSuperAdmin()) {
            $lang = $request->input('lang', 'en');
            return ResponseHelper::error($lang === 'ar' ? 'غير مصرح لك بالوصول' : 'You are not authorized to access this resource',403);
        }
        
        return $next($request);
    }
}