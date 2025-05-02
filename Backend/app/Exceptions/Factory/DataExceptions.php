<?php

namespace App\Exceptions\Factory;

/**
 * Record not found exception
 */
class RecordNotFoundException extends FactoryException
{
    public function __construct($message = 'messages.record_not_found', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 404);
    }
}

/**
 * Profile update error exception
 */
class ProfileUpdateException extends FactoryException
{
    public function __construct($message = 'messages.profile_update_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Employee operations error exception
 */
class EmployeeOperationException extends FactoryException
{
    public function __construct($message = 'messages.employee_operation_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Employee creation error exception
 */
class EmployeeCreationException extends EmployeeOperationException
{
    public function __construct($message = 'messages.employee_creation_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Employee update error exception
 */
class EmployeeUpdateException extends EmployeeOperationException
{
    public function __construct($message = 'messages.employee_update_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Employee deletion error exception
 */
class EmployeeDeletionException extends EmployeeOperationException
{
    public function __construct($message = 'messages.employee_deletion_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Address operations error exception
 */
class AddressOperationException extends FactoryException
{
    public function __construct($message = 'messages.address_operation_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Address creation error exception
 */
class AddressCreationException extends AddressOperationException
{
    public function __construct($message = 'messages.address_add_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Address update error exception
 */
class AddressUpdateException extends AddressOperationException
{
    public function __construct($message = 'messages.address_update_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Address deletion error exception
 */
class AddressDeletionException extends AddressOperationException
{
    public function __construct($message = 'messages.address_deletion_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}