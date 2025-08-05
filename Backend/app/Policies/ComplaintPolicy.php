<?php

namespace App\Policies;

use App\Models\Complaint;

class ComplaintPolicy
{
    public function interact($user, Complaint $complaint): bool
    {
        $relatedEntity = $this->getRelatedEntity($user);

        if (!$relatedEntity) return false;

        return (
            ($complaint->complainant_type === get_class($relatedEntity) && $complaint->complainant_id === $relatedEntity->id) ||
            ($complaint->defendant_type === get_class($relatedEntity) && $complaint->defendant_id === $relatedEntity->id)
        );
    }

    protected function getRelatedEntity($user)
    {
        return match (get_class($user)) {
            \App\Models\FactoryUser::class => $user->factory,
            \App\Models\ShippingCompanyUser::class => $user->shippingCompany,
            default => null,
        };
    }

    public function updateStatus($user, Complaint $complaint): bool
    {
        $relatedEntity = $this->getRelatedEntity($user);

        return (
            $complaint->complainant_type === get_class($relatedEntity) &&
            $complaint->complainant_id === $relatedEntity->id
        );
    }

}
