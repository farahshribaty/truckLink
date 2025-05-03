<?php

use App\Helpers\ResponseHelper;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure()
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SetLanguage::class);

        $middleware->alias([
            'super.admin' => \App\Http\Middleware\SuperAdmin::class,
        ]);
    })
    ->withExceptions(
        // function (Exceptions $exceptions) {
        // $exceptions->render(function (Throwable $e, Request $request) {
        //     if ($request->expectsJson()) {
        //         $statusCode = method_exists($e, 'getStatusCode') 
        //             ? $e->getStatusCode() 
        //             : 500;
                
        //         return ResponseHelper::error(
        //             $e->getMessage(),
        //             statusCode: $statusCode
        //         );
        //     }
        // }
    // );
    // }
    )->create();
