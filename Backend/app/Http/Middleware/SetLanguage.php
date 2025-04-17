<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLanguage
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->header('Accept-Language');
        
        if (!$lang) {
            $lang = $request->input('lang');
        }
        
        if (!$lang || !in_array($lang, ['en', 'ar'])) {
            $lang = 'en';
        }
        
        app()->setLocale($lang);
        
        // Store the language in a request attribute for easy access
        $request->attributes->set('app_language', $lang);
        
        return $next($request);
    }
}