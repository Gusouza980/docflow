<?php

namespace App\Observers;

use App\Models\CalendarEventParticipant;

class CalendarEventParticipantObserver extends NotifiesThroughRouter
{
    public function created(CalendarEventParticipant $participant): void
    {
        $this->router->calendarParticipantAdded($participant);
    }
}
