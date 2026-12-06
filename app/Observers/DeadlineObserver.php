<?php

namespace App\Observers;

use App\Models\Deadline;
use App\Models\InternalReminder;

class DeadlineObserver extends NotifiesThroughRouter
{
    public function updated(Deadline $deadline): void
    {
        if (! $deadline->wasChanged('status')) {
            return;
        }

        match ($deadline->status) {
            Deadline::STATUS_REVIEW_REQUESTED => $this->router->deadlineReviewRequested($deadline),
            Deadline::STATUS_REVIEW_APPROVED => $this->router->deadlineReviewed($deadline, InternalReminder::TYPE_DEADLINE_REVIEW_APPROVED),
            Deadline::STATUS_ADJUSTMENT_REQUESTED => $this->router->deadlineReviewed($deadline, InternalReminder::TYPE_DEADLINE_ADJUSTMENT_REQUESTED),
            default => null,
        };
    }
}
