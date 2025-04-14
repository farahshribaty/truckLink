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
        // Set language from "lang" parameter (defaults to 'en')
        $lang = $request->input('lang', 'en');
        
        // Ensure valid language (only support 'en' and 'ar')
        if (!in_array($lang, ['en', 'ar'])) {
            $lang = 'en';
        }
        
        // Set application locale
        app()->setLocale($lang);
        
        return $next($request);
    }
}