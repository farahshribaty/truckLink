<?php


use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure()
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
    health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SetLanguage::class);

        $middleware->alias([
            // 'super.admin' => \App\Http\Middleware\SuperAdmin::class,
            'role.guard' => \App\Http\Middleware\EnsureUserIsAuthorized::class,
            'smart.auth' => \App\Http\Middleware\SmartAuth::class,
            'verify.trip' => \App\Http\Middleware\VerifyTripAccess::class,
            'factory.verified' => \App\Http\Middleware\FactoryVerificationMiddleware::class,
            'shipping.verified' => \App\Http\Middleware\ShippingCompanyVerificationMiddleware::class,
        ]);
    })
    ->withExceptions(

    )->create();
