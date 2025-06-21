# دليل تحديد مدة صلاحية التوكنات

## 📍 المكان: AppServiceProvider.php

### الملف: `app/Providers/AppServiceProvider.php`

```php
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
        Passport::personalAccessTokensExpireIn(now()->addMonths(3));
    }
}
```

## ⏰ طرق تحديد المدة

### 1. بالدقائق (Minutes)
```php
Passport::personalAccessTokensExpireIn(now()->addMinutes(30)); // 30 دقيقة
Passport::personalAccessTokensExpireIn(now()->addMinutes(60)); // ساعة واحدة
```

### 2. بالساعات (Hours)
```php
Passport::personalAccessTokensExpireIn(now()->addHours(1)); // ساعة واحدة
Passport::personalAccessTokensExpireIn(now()->addHours(24)); // يوم واحد
```

### 3. بالأيام (Days)
```php
Passport::personalAccessTokensExpireIn(now()->addDays(1)); // يوم واحد
Passport::personalAccessTokensExpireIn(now()->addDays(7)); // أسبوع واحد
Passport::personalAccessTokensExpireIn(now()->addDays(30)); // شهر واحد
Passport::personalAccessTokensExpireIn(now()->addDays(90)); // 3 أشهر
```

### 4. بالأسابيع (Weeks)
```php
Passport::personalAccessTokensExpireIn(now()->addWeeks(1)); // أسبوع واحد
Passport::personalAccessTokensExpireIn(now()->addWeeks(4)); // 4 أسابيع
Passport::personalAccessTokensExpireIn(now()->addWeeks(26)); // 6 أشهر
```

### 5. بالأشهر (Months)
```php
Passport::personalAccessTokensExpireIn(now()->addMonths(1)); // شهر واحد
Passport::personalAccessTokensExpireIn(now()->addMonths(3)); // 3 أشهر
Passport::personalAccessTokensExpireIn(now()->addMonths(6)); // 6 أشهر
Passport::personalAccessTokensExpireIn(now()->addMonths(12)); // سنة واحدة
```

### 6. بالسنوات (Years)
```php
Passport::personalAccessTokensExpireIn(now()->addYear()); // سنة واحدة
Passport::personalAccessTokensExpireIn(now()->addYears(2)); // سنتان
```

## 🎯 أمثلة عملية

### مثال 1: توكنات قصيرة المدة (للتطبيقات الحساسة)
```php
private function configurePassportTokens(): void
{
    Passport::tokensExpireIn(now()->addHours(1)); // ساعة واحدة
    Passport::refreshTokensExpireIn(now()->addDays(1)); // يوم واحد
    Passport::personalAccessTokensExpireIn(now()->addDays(7)); // أسبوع واحد
}
```

### مثال 2: توكنات متوسطة المدة (للتطبيقات العادية)
```php
private function configurePassportTokens(): void
{
    Passport::tokensExpireIn(now()->addDays(15)); // 15 يوم
    Passport::refreshTokensExpireIn(now()->addDays(30)); // 30 يوم
    Passport::personalAccessTokensExpireIn(now()->addMonths(3)); // 3 أشهر
}
```

### مثال 3: توكنات طويلة المدة (للتطبيقات الموثوقة)
```php
private function configurePassportTokens(): void
{
    Passport::tokensExpireIn(now()->addMonths(1)); // شهر واحد
    Passport::refreshTokensExpireIn(now()->addMonths(2)); // شهران
    Passport::personalAccessTokensExpireIn(now()->addYear()); // سنة واحدة
}
```

### مثال 4: توكنات لا تنتهي (غير مستحسن للأمان)
```php
private function configurePassportTokens(): void
{
    Passport::tokensExpireIn(now()->addYears(100)); // 100 سنة (عملياً لا تنتهي)
    Passport::refreshTokensExpireIn(now()->addYears(100));
    Passport::personalAccessTokensExpireIn(now()->addYears(100));
}
```

## 🔧 استخدام متغيرات البيئة

### في AppServiceProvider.php:
```php
private function configurePassportTokens(): void
{
    // قراءة القيم من ملف .env
    $accessTokenDays = env('PASSPORT_ACCESS_TOKEN_DAYS', 15);
    $refreshTokenDays = env('PASSPORT_REFRESH_TOKEN_DAYS', 30);
    $personalTokenMonths = env('PASSPORT_PERSONAL_TOKEN_MONTHS', 3);

    Passport::tokensExpireIn(now()->addDays($accessTokenDays));
    Passport::refreshTokensExpireIn(now()->addDays($refreshTokenDays));
    Passport::personalAccessTokensExpireIn(now()->addMonths($personalTokenMonths));
}
```

### في ملف .env:
```env
PASSPORT_ACCESS_TOKEN_DAYS=15
PASSPORT_REFRESH_TOKEN_DAYS=30
PASSPORT_PERSONAL_TOKEN_MONTHS=3
```

## 📊 أنواع التوكنات المختلفة

### 1. Access Tokens (التوكنات العادية)
- **الاستخدام**: OAuth flows
- **الإعداد**: `Passport::tokensExpireIn()`
- **المدة المقترحة**: 15 يوم - شهر واحد

### 2. Refresh Tokens (توكنات التحديث)
- **الاستخدام**: لتحديث التوكنات المنتهية
- **الإعداد**: `Passport::refreshTokensExpireIn()`
- **المدة المقترحة**: 30 يوم - شهران

### 3. Personal Access Tokens (التوكنات الشخصية)
- **الاستخدام**: `$user->createToken('AdminToken')`
- **الإعداد**: `Passport::personalAccessTokensExpireIn()`
- **المدة المقترحة**: 3 أشهر - سنة واحدة

## ⚠️ ملاحظات مهمة

### 1. التوكنات الموجودة:
- **لا تتأثر** التغييرات بالتوكنات الموجودة مسبقاً
- **تطبق فقط** على التوكنات الجديدة

### 2. إعادة تشغيل التطبيق:
- **مطلوب** إعادة تشغيل التطبيق بعد تغيير الإعدادات
- **أو** مسح الكاش: `php artisan config:clear`

### 3. الأمان:
- **مدة أقصر** = أمان أعلى
- **مدة أطول** = راحة أكبر للمستخدم
- **توازن** بين الأمان والراحة

## 🎯 الإعدادات الموصى بها

### للتطبيقات الحساسة (مثل البنوك):
```php
Passport::tokensExpireIn(now()->addHours(1));
Passport::refreshTokensExpireIn(now()->addDays(1));
Passport::personalAccessTokensExpireIn(now()->addDays(7));
```

### للتطبيقات العادية:
```php
Passport::tokensExpireIn(now()->addDays(15));
Passport::refreshTokensExpireIn(now()->addDays(30));
Passport::personalAccessTokensExpireIn(now()->addMonths(3));
```

### للتطبيقات الموثوقة:
```php
Passport::tokensExpireIn(now()->addMonths(1));
Passport::refreshTokensExpireIn(now()->addMonths(2));
Passport::personalAccessTokensExpireIn(now()->addYear());
```

الآن يمكنك تحديد مدة صلاحية التوكنات بسهولة من AppServiceProvider! 🚀 