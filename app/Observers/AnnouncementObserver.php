<?php

namespace App\Observers;

use App\Models\Announcement;

class AnnouncementObserver extends NotifiesThroughRouter
{
    public function created(Announcement $announcement): void
    {
        if ($announcement->status === Announcement::STATUS_PUBLISHED) {
            $this->router->announcementPublished($announcement);
        }
    }

    public function updated(Announcement $announcement): void
    {
        if ($announcement->wasChanged('status') && $announcement->status === Announcement::STATUS_PUBLISHED) {
            $this->router->announcementPublished($announcement);
        }
    }
}
