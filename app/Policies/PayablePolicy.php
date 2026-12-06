<?php

namespace App\Policies;

use App\Models\Payable;
use App\Models\User;
use App\Policies\Concerns\ResolvesMembership;

class PayablePolicy
{
    use ResolvesMembership;

    public function viewAny(User $user): bool
    {
        return $this->canAccessFinance($this->currentMembership($user));
    }

    public function view(User $user, Payable $payable): bool
    {
        return $this->canAccessFinance($this->membershipIn($user, $payable->organization));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Payable $payable): bool
    {
        return $this->view($user, $payable);
    }
}
