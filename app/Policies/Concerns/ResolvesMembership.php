<?php

namespace App\Policies\Concerns;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

trait ResolvesMembership
{
    /**
     * Membership of the user in the record's organization (null when none or inactive).
     */
    protected function membershipIn(User $user, ?Organization $organization): ?OrganizationMember
    {
        return $organization === null ? null : $user->activeMembershipFor($organization);
    }

    /**
     * Membership in the organization the request is scoped to (class-level abilities).
     */
    protected function currentMembership(User $user): ?OrganizationMember
    {
        return $user->activeMembership();
    }

    protected function canManageOrganization(?OrganizationMember $membership): bool
    {
        return $membership !== null && ($membership->isAdmin() || $membership->isManager());
    }

    protected function canAccessFinance(?OrganizationMember $membership): bool
    {
        return $membership !== null && in_array($membership->role, [
            OrganizationMember::ROLE_ADMIN,
            OrganizationMember::ROLE_MANAGER,
            OrganizationMember::ROLE_FINANCE,
        ], true);
    }

    protected function canWrite(?OrganizationMember $membership): bool
    {
        return $membership !== null && $membership->role !== OrganizationMember::ROLE_READONLY;
    }
}
