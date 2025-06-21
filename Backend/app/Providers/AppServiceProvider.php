<?php

namespace App\Providers;

use App\Customize\CustomPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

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
        Paginator::useBootstrapFive();
        $this->app->alias(CustomPaginator::class, LengthAwarePaginator::class);

        // إعدادات مدة صلاحية التوكنات
        $this->configurePassportTokens();
    }

    /**
     * Configure Passport token expiration settings.
     */
    private function configurePassportTokens(): void
    {
        // مدة صلاحية التوكنات العادية (Access Tokens)
        Passport::tokensExpireIn(now()->addDays(15));

        // مدة صلاحية توكنات التحديث (Refresh Tokens)
        Passport::refreshTokensExpireIn(now()->addDays(30));

        // مدة صلاحية التوكنات الشخصية (Personal Access Tokens)
        // يمكن تعديل هذه القيمة حسب احتياجاتك
        Passport::personalAccessTokensExpireIn(now()->addMonths(3));

        // أمثلة على تعديلات أخرى:
        // Passport::personalAccessTokensExpireIn(now()->addYear()); // سنة كاملة
        // Passport::personalAccessTokensExpireIn(now()->addDays(90)); // 90 يوم
        // Passport::personalAccessTokensExpireIn(now()->addWeeks(26)); // 6 أشهر
    }
}
