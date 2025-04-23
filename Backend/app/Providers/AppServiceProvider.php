<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $personalAccessClient = DB::table('oauth_clients')
            ->where('personal_access_client', 1)
            ->first();
            
        if (!$personalAccessClient) {
            Artisan::call('passport:client', ['--personal' => true, '--name' => 'Personal Access Client']);
        }
    }
}
