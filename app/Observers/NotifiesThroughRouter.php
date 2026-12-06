<?php

namespace App\Observers;

use App\Support\Notifications\NotificationRouter;

/**
 * Observers only translate "what changed" into a router call; who gets
 * notified lives in {@see NotificationRouter}.
 */
abstract class NotifiesThroughRouter
{
    public function __construct(protected NotificationRouter $router) {}
}
