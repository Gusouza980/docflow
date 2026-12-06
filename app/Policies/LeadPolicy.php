<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;
use App\Policies\Concerns\ResolvesMembership;

/**
 * CRM: everyone but finance and read-only may look; admins, managers and
 * professionals may change. The plan feature `crm` is checked separately.
 */
class LeadPolicy
{
    use ResolvesMembership;

    public function viewAny(User $user): bool
    {
        return (bool) $this->currentMembership($user)?->canViewCrm();
    }

    public function view(User $user, Lead $lead): bool
    {
        return (bool) $this->membershipIn($user, $lead->organization)?->canViewCrm();
    }

    public function create(User $user): bool
    {
        return (bool) $this->currentMembership($user)?->canManageCrm();
    }

    public function update(User $user, Lead $lead): bool
    {
        return (bool) $this->membershipIn($user, $lead->organization)?->canManageCrm();
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $this->update($user, $lead) && ! $lead->isConverted();
    }
}
