<?php

namespace App\Observers;

use App\Automations\AutomationRunner;
use App\Models\AutomationRule;
use App\Models\Contract;

class ContractObserver
{
    public function __construct(private AutomationRunner $automations) {}

    public function updated(Contract $contract): void
    {
        if ($contract->wasChanged('status') && $contract->status === Contract::STATUS_ACTIVE) {
            $this->automations->dispatchIfSubscribed(
                $contract->organization,
                AutomationRule::TRIGGER_CONTRACT_ACTIVATED,
                $contract,
                ['client_id' => $contract->client_id],
                $contract->starts_at?->toDateString(),
            );
        }
    }
}
