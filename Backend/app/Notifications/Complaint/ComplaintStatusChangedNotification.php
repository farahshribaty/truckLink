<?php

namespace App\Notifications\Complaint;

use App\Models\Complaint;
use App\Models\Factory;
use App\Models\ShippingCompany;
use App\Notifications\BaseNotification;

class ComplaintStatusChangedNotification extends BaseNotification
{
    public function __construct(Complaint $complaint)
    {
        $titleKey = 'notifications.complaint_status_changed_title';
        $titleData = [];

        $bodyKey = 'notifications.complaint_status_changed_body';

        $complainantName = $complaint->complainant_type === ShippingCompany::class
            ? $complaint->complainant?->company_name
            : ($complaint->complainant_type === Factory::class
                ? $complaint->complainant?->factory_name
                : 'Unknown');

        $defendantName = $complaint->defendant_type === ShippingCompany::class
            ? $complaint->defendant?->company_name
            : ($complaint->defendant_type === Factory::class
                ? $complaint->defendant?->factory_name
                : 'Unknown');

        $bodyData = [
            'complaint_id' => $complaint->id,
            'status' => $complaint->status->name,
            'complainant' => $complainantName,
            'defendant' => $defendantName,
        ];

        $type = 'alert';
        $link = "/complaints/{$complaint->id}";

        parent::__construct($titleKey, $titleData, $bodyKey, $bodyData, $type, $link, [
            'complaint_id' => (string)$complaint->id,
        ]);
    }
}
