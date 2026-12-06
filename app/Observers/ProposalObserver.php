<?php

namespace App\Observers;

use App\Models\Proposal;

class ProposalObserver extends NotifiesThroughRouter
{
    public function updated(Proposal $proposal): void
    {
        if ($proposal->wasChanged('status') && in_array($proposal->status, [Proposal::STATUS_ACCEPTED, Proposal::STATUS_REJECTED], true)) {
            $this->router->proposalDecided($proposal);
        }
    }
}
