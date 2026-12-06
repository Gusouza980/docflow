<?php

namespace App\Observers;

use App\Models\CalendarEvent;

class CalendarEventObserver extends NotifiesThroughRouter
{
    public function created(CalendarEvent $event): void
    {
        $this->router->meetingScheduled($event);
    }
}
