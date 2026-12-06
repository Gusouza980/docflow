<?php

namespace App\Observers;

use App\Models\Receivable;

class ReceivableObserver extends NotifiesThroughRouter
{
    public function created(Receivable $receivable): void
    {
        $this->router->receivableCreated($receivable);
    }
}
