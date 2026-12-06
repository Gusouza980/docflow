<?php

namespace App\Policies;

use App\Models\AutomationRule;
use App\Models\User;
use App\Policies\Concerns\ResolvesMembership;

/**
 * Automations act on behalf of the whole office: administrators and managers only.
 * The plan feature `automations` is checked separately.
 */
class AutomationRulePolicy
{
    use ResolvesMembership;

    public function viewAny(User $user): bool
    {
        return $this->canManageOrganization($this->currentMembership($user));
    }

    public function view(User $user, AutomationRule $rule): bool
    {
        return $this->canManageOrganization($this->membershipIn($user, $rule->organization));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, AutomationRule $rule): bool
    {
        return $this->view($user, $rule);
    }

    public function delete(User $user, AutomationRule $rule): bool
    {
        return $this->view($user, $rule);
    }
}
