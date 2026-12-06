<?php

namespace App\Policies;

use App\Models\MessageBatch;
use App\Models\User;
use App\Policies\Concerns\ResolvesMembership;

class MessageBatchPolicy
{
    use ResolvesMembership;

    public function viewAny(User $user): bool
    {
        return $this->currentMembership($user) !== null;
    }

    public function view(User $user, MessageBatch $batch): bool
    {
        return $this->membershipIn($user, $batch->organization) !== null;
    }

    public function create(User $user): bool
    {
        return $this->canWrite($this->currentMembership($user));
    }
}
