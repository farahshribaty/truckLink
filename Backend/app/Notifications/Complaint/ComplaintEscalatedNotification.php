<?php

namespace App\Notifications\Complaint;

use App\Models\Complaint;
use App\Models\Factory;
use App\Models\ShippingCompany;
use App\Notifications\BaseNotification;

class ComplaintEscalatedNotification extends BaseNotification
{
    public function __construct(Complaint $complaint)
    {
        $titleKey = 'notifications.complaint_escalated_title';
        $titleData = [];

        $bodyKey = 'notifications.complaint_escalated_body';
        $complainantName = null;

        if ($complaint->complainant_type === ShippingCompany::class) {
            $complainantName = $complaint->complainant?->company_name;
        } elseif ($complaint->complainant_type === Factory::class) {
            $complainantName = $complaint->complainant?->factory_name;
        }

        $bodyData = [
            'complaint_id' => $complaint->id,
            'submitted_by' => $complainantName ?? 'Unknown',
        ];

        $type = 'alert';
        $link = "/complaints/{$complaint->id}";

        parent::__construct($titleKey, $titleData, $bodyKey, $bodyData, $type, $link, [
            'complaint_id' => (string)$complaint->id,
        ]);
    }
}
