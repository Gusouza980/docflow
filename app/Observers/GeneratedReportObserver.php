<?php

namespace App\Observers;

use App\Models\GeneratedReport;

class GeneratedReportObserver extends NotifiesThroughRouter
{
    public function updated(GeneratedReport $report): void
    {
        if ($report->wasChanged('status') && $report->status === GeneratedReport::STATUS_RELEASED) {
            $this->router->reportReleased($report);
        }
    }
}
