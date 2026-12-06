<?php

namespace App\Observers;

use App\Models\DocumentRequest;

class DocumentRequestObserver extends NotifiesThroughRouter
{
    public function created(DocumentRequest $request): void
    {
        $this->router->documentRequestCreated($request);
    }
}
