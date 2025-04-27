<?php

namespace App\Exceptions\Admin;

/**
 * Exception thrown when verification request fetching fails.
 */
class VerificationRequestsFetchException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.fetch_verification_requests_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when factories fetching fails.
 */
class FactoriesFetchException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.factories_fetch_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when factory details fetching fails.
 */
class FactoryDetailsFetchException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.factory_details_fetch_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when factory verification process fails.
 */
class FactoryVerificationException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.verification_process_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when user blocking fails.
 */
class UserBlockException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.user_block_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when user unblocking fails.
 */
class UserUnblockException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.user_unblock_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when rejection history fetching fails.
 */
class RejectionHistoryFetchException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.rejection_history_fetch_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when factory export fails.
 */
class FactoryExportException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.factories_export_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when factory statistics fetching fails.
 */
class FactoryStatisticsFetchException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.factory_statistics_fetch_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when commercial records fetching fails.
 */
class CommercialRecordsFetchException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.commercial_records_fetch_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when document view fails.
 */
class DocumentViewException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.document_view_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when document download fails.
 */
class DocumentDownloadException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.document_download_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when notifications fetching fails.
 */
class NotificationsFetchException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.notifications_fetch_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when notification sending fails.
 */
class NotificationSendException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.notification_send_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when factory employees fetching fails.
 */
class FactoryEmployeesFetchException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.factory_employees_fetch_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when factory addresses fetching fails.
 */
class FactoryAddressesFetchException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.factory_addresses_fetch_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when factory status update fails.
 */
class FactoryStatusUpdateException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.factory_status_update_failed', $data, $devMessage, 400);
    }
}

/**
 * Exception thrown when file is not found.
 */
class FileNotFoundException extends FactoryException
{
    public function __construct($data = null, $devMessage = null)
    {
        parent::__construct('messages.file_not_found', $data, $devMessage, 404);
    }
}