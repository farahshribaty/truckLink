<?php

namespace App\Exceptions\Factory;

/**
 * Verification process error exception
 */
class VerificationException extends FactoryException
{
    public function __construct($message = 'messages.verification_process_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Verification request failure exception
 */
class VerificationRequestFailedException extends VerificationException
{
    public function __construct($message = 'messages.verification_request_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Verification rejected exception
 */
class VerificationRejectedException extends VerificationException
{
    public function __construct($message = 'messages.verification_rejected', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Verification status fetch failure exception
 */
class VerificationStatusFetchException extends VerificationException
{
    public function __construct($message = 'messages.verification_status_fetch_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Factory not activated exception
 */
class FactoryNotActivatedException extends FactoryException
{
    public function __construct($message = 'messages.factory_not_activated', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 403);
    }
}

/**
 * Factory not verified exception
 */
class FactoryNotVerifiedException extends FactoryException
{
    public function __construct($message = 'messages.factory_not_verified', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 403);
    }
}

/**
 * Factory blocked exception
 */
class FactoryBlockedException extends FactoryException
{
    public function __construct($message = 'messages.factory_blocked', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 403);
    }
}