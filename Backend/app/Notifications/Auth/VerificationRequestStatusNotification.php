<?php

namespace App\Notifications\Auth;

use App\Enums\RequestStatus;
use App\Notifications\BaseNotification;

class VerificationRequestStatusNotification extends BaseNotification
{
    public function __construct($entity, string $entityType, RequestStatus $status, ?string $notes = null)
    {
        $titleKey = 'notifications.verification_request_status_title';
        $titleData = [];

        $bodyKey = 'notifications.verification_request_status_body';

        $entityName = match($entityType) {
            'company' => $entity->company_name ?? __('notifications.unknown'),
            'factory' => $entity->factory_name ?? __('notifications.unknown'),
            default => __('notifications.unknown'),
        };  

        $statusLabel = match($status) {
            RequestStatus::Accepted => 'notifications.status_accepted',
            RequestStatus::Rejected => 'notifications.status_rejected',
            RequestStatus::Pending  => 'notifications.status_pending',
        };        

        $bodyData = [
            'request_id'   => $entity->id,
            'entity_name'  => $entityName,
            'status'       => $statusLabel,
            'notes'        => $notes,
        ];

        $type = 'system';
        $link = $entityType === 'company'
            ? "/verification-requests/{$entity->id}"
            : "/factories/{$entity->id}";

        parent::__construct($titleKey,$titleData,$bodyKey,$bodyData,$type,$link,
            ['request_id' => (string)$entity->id]
        );
    }
}
