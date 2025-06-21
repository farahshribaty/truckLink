# دليل تعديل مدة صلاحية التوكنات

## 📍 المكان الافتراضي الموجود

### في ملف `vendor/laravel/framework/src/Illuminate/Auth/AuthServiceProvider.php`:
```php
public function boot(): void
{
    Passport::tokensExpireIn(now()->addDays(15));
    Passport::refreshTokensExpireIn(now()->addDays(30));
    Passport::personalAccessTokensExpireIn(now()->addMonths(6)); // 6 أشهر افتراضياً
}
```

### ⚠️ ملاحظة مهمة:
- هذا الملف موجود في `vendor/` وهو **ملف النظام**
- **لا يجب تعديله مباشرة** لأنه سيتحذف عند تحديث Laravel
- الإعدادات الافتراضية: **6 أشهر** للتوكنات الشخصية

## 🔧 الحل المطبق في المشروع

### 1. إنشاء AuthServiceProvider مخصص:
**الملف**: `app/Providers/AuthServiceProvider.php`

```php
public function boot(): void
{
    // إعدادات مدة صلاحية التوكنات
    Passport::tokensExpireIn(now()->addDays(15)); // 15 يوم للتوكنات العادية
    Passport::refreshTokensExpireIn(now()->addDays(30)); // 30 يوم للتوكنات المحدثة
    Passport::personalAccessTokensExpireIn(now()->addMonths(3)); // 3 أشهر للتوكنات الشخصية
}
```

### 2. تسجيل AuthServiceProvider:
**الملف**: `bootstrap/providers.php`

```php
return [
    App\Providers\AppServiceProvider::class,
    App\Providers\AuthServiceProvider::class, // تم إضافته
    // App\Providers\TelescopeServiceProvider::class,
];
```

## 📊 الإعدادات الحالية في المشروع

### قبل التعديل (الافتراضي):
- **Personal Access Tokens**: 6 أشهر (180 يوم)
- **Access Tokens**: 15 يوم
- **Refresh Tokens**: 30 يوم

### بعد التعديل (المطبق):
- **Personal Access Tokens**: **3 أشهر (90 يوم)** ⬇️
- **Access Tokens**: 15 يوم
- **Refresh Tokens**: 30 يوم

## 🔍 كيفية التحقق من تاريخ انتهاء التوكن

### 1. من قاعدة البيانات:
```sql
-- جدول oauth_access_tokens
SELECT 
    id,
    user_id,
    name,
    created_at,
    expires_at,
    revoked,
    DATEDIFF(expires_at, NOW()) as days_remaining
FROM oauth_access_tokens 
WHERE revoked = 0 
ORDER BY expires_at DESC;
```

### 2. من الكود:
```php
// الحصول على معلومات التوكن
$token = $user->tokens()->where('name', 'AdminToken')->first();
$expiresAt = $token->expires_at;
$isExpired = $token->expires_at->isPast();
```

## ⚙️ كيفية تعديل مدة صلاحية التوكن

### الخيار 1: تعديل مباشر في AuthServiceProvider.php
```php
// في app/Providers/AuthServiceProvider.php
Passport::personalAccessTokensExpireIn(now()->addYear()); // سنة كاملة
```

### الخيار 2: استخدام متغيرات البيئة
```php
// في AuthServiceProvider.php
Passport::personalAccessTokensExpireIn(now()->addDays(
    env('PASSPORT_PERSONAL_ACCESS_TOKENS_EXPIRE_IN', 90)
));
```

```env
# في ملف .env
PASSPORT_PERSONAL_ACCESS_TOKENS_EXPIRE_IN=365
```

## ⚠️ ملاحظات مهمة

### 1. التوكنات الموجودة:
- **لا تتأثر** التغييرات بالتوكنات الموجودة مسبقاً
- **تطبق فقط** على التوكنات الجديدة

### 2. إعادة تشغيل التطبيق:
- **مطلوب** إعادة تشغيل التطبيق بعد تغيير الإعدادات
- **أو** مسح الكاش: `php artisan config:clear`

### 3. تنظيف التوكنات المنتهية:
```bash
# حذف التوكنات المنتهية
php artisan passport:purge --expired

# حذف التوكنات الملغية
php artisan passport:purge --revoked
```

## 🎯 مثال عملي

### لتغيير مدة صلاحية التوكنات إلى سنة:
```php
// في app/Providers/AuthServiceProvider.php
Passport::personalAccessTokensExpireIn(now()->addYear()); // سنة كاملة
```

### أو استخدام متغيرات البيئة:
```php
// في AuthServiceProvider.php
Passport::personalAccessTokensExpireIn(now()->addDays(
    env('PASSPORT_PERSONAL_ACCESS_TOKENS_EXPIRE_IN', 90)
));
```

```env
# في ملف .env
PASSPORT_PERSONAL_ACCESS_TOKENS_EXPIRE_IN=365
```

## 📋 ملخص التغييرات

1. ✅ **إنشاء AuthServiceProvider مخصص** في `app/Providers/AuthServiceProvider.php`
2. ✅ **تسجيل AuthServiceProvider** في `bootstrap/providers.php`
3. ✅ **تعديل مدة صلاحية التوكنات** من 6 أشهر إلى 3 أشهر
4. ✅ **إزالة الإعدادات المكررة** من AppServiceProvider

الآن يمكنك تعديل مدة صلاحية التوكنات بسهولة من AuthServiceProvider المخصص! 🚀 