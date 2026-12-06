<?php

namespace App\Observers;

use App\Automations\AutomationRunner;
use App\Models\AutomationRule;
use App\Models\Receivable;
use App\Support\Notifications\NotificationRouter;

class ReceivableObserver extends NotifiesThroughRouter
{
    public function __construct(NotificationRouter $router, private AutomationRunner $automations)
    {
        parent::__construct($router);
    }

    public function created(Receivable $receivable): void
    {
        $this->router->receivableCreated($receivable);

        $this->automations->dispatchIfSubscribed(
            $receivable->organization,
            AutomationRule::TRIGGER_RECEIVABLE_CREATED,
            $receivable,
            ['client_id' => $receivable->client_id],
        );
    }
}
