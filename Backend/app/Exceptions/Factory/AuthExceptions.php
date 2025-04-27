<?php

namespace App\Exceptions\Factory;

/**
 * Authentication failure exception
 */
class AuthenticationException extends FactoryException
{
    public function __construct($message = 'messages.authentication_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 401);
    }
}

/**
 * Insufficient authorization exception
 */
class NotAuthorizedException extends FactoryException
{
    public function __construct($message = 'messages.not_authorized', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 403);
    }
}

/**
 * Validation error exception
 */
class ValidationException extends FactoryException
{
    public function __construct($message = 'messages.validation_error', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 422);
    }
}

/**
 * Login failure exception
 */
class LoginFailedException extends AuthenticationException
{
    public function __construct($message = 'messages.login_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Logout failure exception
 */
class LogoutFailedException extends FactoryException
{
    public function __construct($message = 'messages.logout_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Password reset failure exception
 */
class PasswordResetFailedException extends FactoryException
{
    public function __construct($message = 'messages.password_reset_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Password change failure exception
 */
class PasswordChangeFailedException extends FactoryException
{
    public function __construct($message = 'messages.password_change_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}