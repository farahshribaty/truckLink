<?php

namespace App\Exceptions\Admin;

use App\Exceptions\AppException;

/**
 * خطأ في تسجيل الدخول
 */
class LoginFailedException extends AppException
{
    public function __construct($message = 'messages.login_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 401);
    }
}

/**
 * خطأ في تسجيل الخروج
 */
class LogoutFailedException extends AppException
{
    public function __construct($message = 'messages.logout_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في إنشاء مدير
 */
class AdminCreationFailedException extends AppException
{
    public function __construct($message = 'messages.super_admin_creation_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في تحديث الملف الشخصي
 */
class ProfileUpdateFailedException extends AppException
{
    public function __construct($message = 'messages.profile_update_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في تغيير كلمة المرور
 */
class PasswordChangeFailedException extends AppException
{
    public function __construct($message = 'messages.password_change_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في إعادة تعيين كلمة المرور
 */
class PasswordResetFailedException extends AppException
{
    public function __construct($message = 'messages.password_reset_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في طلب إعادة تعيين كلمة المرور
 */
class PasswordResetRequestFailedException extends AppException
{
    public function __construct($message = 'messages.password_reset_request_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في جلب المسؤولين
 */
class AdminsFetchFailedException extends AppException
{
    public function __construct($message = 'messages.admins_fetch_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في تغيير حالة المسؤول
 */
class AdminStatusToggleFailedException extends AppException
{
    public function __construct($message = 'messages.admin_status_toggle_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في حذف المسؤول
 */
class AdminDeletionFailedException extends AppException
{
    public function __construct($message = 'messages.admin_deletion_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في جلب الملف الشخصي
 */
class ProfileFetchFailedException extends AppException
{
    public function __construct($message = 'messages.profile_fetch_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 400);
    }
}

/**
 * خطأ في التحقق من المصادقة
 */
class AuthenticationCheckFailedException extends AppException
{
    public function __construct($message = 'messages.authentication_check_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 401);
    }
}