<?php

namespace App\Policies;

use App\Models\Receivable;
use App\Models\User;
use App\Policies\Concerns\ResolvesMembership;

/**
 * Money belongs to admins, managers and the finance role. They see every
 * receivable of the organization on purpose: totals must add up, so finance
 * is not filtered by per-client access.
 */
class ReceivablePolicy
{
    use ResolvesMembership;

    public function viewAny(User $user): bool
    {
        return $this->canAccessFinance($this->currentMembership($user));
    }

    public function view(User $user, Receivable $receivable): bool
    {
        return $this->canAccessFinance($this->membershipIn($user, $receivable->organization));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Receivable $receivable): bool
    {
        return $this->view($user, $receivable);
    }
}
