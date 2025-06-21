# إصلاح مشكلة تداخل التوكنات بين الـ Guards

## المشكلة
كانت هناك مشكلة في إدارة التوكنات بين الـ guards المختلفة (admin، factory، shipping). المشكلة كانت أن كل guard يقوم بإلغاء توكنات الـ guard الآخر عند إنشاء توكن جديد.

### الأعراض
- عند تسجيل دخول الـ admin، يتم إلغاء توكن الـ factory
- عند تسجيل دخول الـ factory، يتم إلغاء توكن الـ admin
- رسالة خطأ: `"Unauthorized - Invalid or expired token"`

## السبب الجذري
المشكلة كانت في الكود التالي:
```php
// في AdminAuthService.php
$user->tokens()->delete(); // كان يلغي جميع التوكنات

// في FactoryAuthService.php  
$user->tokens()->delete(); // كان يلغي جميع التوكنات

// في ShippingCompany AuthService.php
$user->tokens()->delete(); // كان يلغي جميع التوكنات
```

جميع الـ guards تستخدم نفس الجدول `oauth_access_tokens` ونفس الـ user ID، مما يؤدي إلى تداخل التوكنات.

## الحل المطبق

### 1. تعديل AdminAuthService.php
```php
// قبل التعديل
$user->tokens()->delete();

// بعد التعديل
$user->tokens()->where('name', 'AdminToken')->delete();
```

### 2. تعديل FactoryAuthService.php
```php
// قبل التعديل
$user->tokens()->delete();

// بعد التعديل
$user->tokens()->where('name', 'FactoryUserToken')->delete();
```

### 3. تعديل ShippingCompany AuthService.php
```php
// قبل التعديل
$user->tokens()->delete();

// بعد التعديل
$user->tokens()->where('name', 'shipping')->delete();
```

### 4. تعديل PasswordResetService.php
```php
// قبل التعديل
$user->tokens()->delete();

// بعد التعديل
if ($model === 'user') {
    $user->tokens()->where('name', 'AdminToken')->delete();
} elseif ($model === 'factory') {
    $user->tokens()->where('name', 'FactoryUserToken')->delete();
} elseif ($model === 'shipping') {
    $user->tokens()->where('name', 'shipping')->delete();
}
```

## أسماء التوكنات المستخدمة
- **Admin**: `AdminToken`
- **Factory**: `FactoryUserToken`
- **Shipping**: `shipping`

## النتيجة
- كل guard يحتفظ بتوكناته الخاصة
- لا يتم إلغاء توكنات الـ guards الأخرى
- يمكن للمستخدمين تسجيل الدخول من أجهزة مختلفة باستخدام guards مختلفة
- تحسين الأمان من خلال فصل التوكنات حسب نوع المستخدم

## الملفات المعدلة
1. `app/Services/Admin/AdminAuthService.php`
2. `app/Services/Factory/FactoryAuthService.php`
3. `app/Services/ShippingCompany/AuthService.php`
4. `app/Services/Factory/PasswordResetService.php`
5. `app/Http/Controllers/ShippingCompany/AuthController.php`

## اختبار الحل
1. تسجيل دخول admin
2. تسجيل دخول factory من جهاز آخر
3. التأكد من أن كلا التوكنين يعملان بشكل صحيح
4. تسجيل دخول shipping من جهاز ثالث
5. التأكد من أن جميع التوكنات تعمل بشكل مستقل 