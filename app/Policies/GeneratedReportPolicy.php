<?php

namespace App\Policies;

use App\Models\GeneratedReport;
use App\Models\User;
use App\Policies\Concerns\ResolvesMembership;

class GeneratedReportPolicy
{
    use ResolvesMembership;

    public function view(User $user, GeneratedReport $report): bool
    {
        $membership = $this->membershipIn($user, $report->organization);

        return $membership !== null && ($report->client === null || $report->client->isAccessibleBy($membership));
    }

    /**
     * Releasing publishes the report to the client portal, so it is a managerial decision.
     */
    public function release(User $user, GeneratedReport $report): bool
    {
        return $this->canManageOrganization($this->membershipIn($user, $report->organization)) && $this->view($user, $report);
    }
}
