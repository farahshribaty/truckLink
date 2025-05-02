<?php

namespace App\Exceptions\Factory;

/**
 * File upload error exception
 */
class FileUploadException extends FactoryException
{
    public function __construct($message = 'messages.file_upload_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Commercial record upload error exception
 */
class CommercialRecordUploadException extends FileUploadException
{
    public function __construct($message = 'messages.commercial_record_upload_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * Invalid file exception
 */
class InvalidFileException extends FileUploadException
{
    public function __construct($message = 'messages.invalid_file', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * File limit exceeded exception
 */
class FileLimitExceededException extends FileUploadException
{
    public function __construct($message = 'messages.file_limit_exceeded', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}

/**
 * File not found exception
 */
class FileNotFoundException extends FactoryException
{
    public function __construct($message = 'messages.file_not_found', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage, 404);
    }
}

/**
 * File download error exception
 */
class FileDownloadException extends FactoryException
{
    public function __construct($message = 'messages.file_download_failed', $data = null, $devMessage = null)
    {
        parent::__construct($message, $data, $devMessage);
    }
}