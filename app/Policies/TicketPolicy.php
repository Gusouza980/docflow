<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use App\Policies\Concerns\ResolvesMembership;

class TicketPolicy
{
    use ResolvesMembership;

    public function viewAny(User $user): bool
    {
        return $this->currentMembership($user) !== null;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        $membership = $this->membershipIn($user, $ticket->organization);

        return $membership !== null && ($ticket->client === null || $ticket->client->isAccessibleBy($membership));
    }

    public function create(User $user): bool
    {
        return $this->canWrite($this->currentMembership($user));
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $this->canWrite($this->membershipIn($user, $ticket->organization)) && $this->view($user, $ticket);
    }
}
