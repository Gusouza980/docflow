<?php

namespace App\Observers;

use App\Models\Task;

class TaskObserver extends NotifiesThroughRouter
{
    public function created(Task $task): void
    {
        if ($task->assigned_to_member_id !== null) {
            $this->router->taskAssigned($task);
        }
    }

    public function updated(Task $task): void
    {
        if ($task->wasChanged('assigned_to_member_id') && $task->assigned_to_member_id !== null) {
            $this->router->taskAssigned($task);
        }

        if ($task->wasChanged('status') && $task->status === Task::STATUS_COMPLETED) {
            $this->router->taskCompleted($task);
        }
    }
}
