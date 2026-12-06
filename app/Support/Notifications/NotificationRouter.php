<?php

namespace App\Support\Notifications;

use App\Actions\Notifications\NotifyPortalClient;
use App\Actions\Notifications\NotifyTeamMembers;
use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\CalendarEventParticipant;
use App\Models\Client;
use App\Models\ClientPortalAccess;
use App\Models\Deadline;
use App\Models\DocumentRequest;
use App\Models\GeneratedReport;
use App\Models\InternalReminder;
use App\Models\OrganizationMember;
use App\Models\PortalClientAlert;
use App\Models\Proposal;
use App\Models\Receivable;
use App\Models\Task;
use Illuminate\Support\Facades\Auth;

/**
 * Single place that decides who hears about what.
 *
 * | Event                        | Team                              | Client (portal) |
 * |------------------------------|-----------------------------------|-----------------|
 * | task assigned                | assignee                          |                 |
 * | task completed               | creator                           |                 |
 * | deadline review requested    | admins and managers               |                 |
 * | deadline review approved     | assignee, creator                 |                 |
 * | deadline adjustment requested| assignee, creator                 |                 |
 * | calendar participant added   | that member                       |                 |
 * | meeting needing confirmation |                                   | yes             |
 * | document request created     |                                   | yes             |
 * | receivable created           |                                   | yes             |
 * | report released              |                                   | yes             |
 * | announcement published       |                                   | yes (no e-mail) |
 * | proposal accepted / rejected | lead owner, admins and managers   |                 |
 *
 * The person who caused the event is never notified about their own action.
 * Call sites are model observers, so web, API and automations all behave alike.
 */
class NotificationRouter
{
    public function __construct(
        private NotifyTeamMembers $team,
        private NotifyPortalClient $portal,
    ) {}

    public function taskAssigned(Task $task): void
    {
        $userId = $this->userIdOf($task->assigned_to_member_id);

        if ($userId === null) {
            return;
        }

        $this->team->execute($task->organization, $task, InternalReminder::TYPE_TASK_ASSIGNED, extraUserIds: [$userId], excludeUserIds: $this->actor(), onlyExtra: true);
    }

    public function taskCompleted(Task $task): void
    {
        if ($task->created_by_user_id === null) {
            return;
        }

        $this->team->execute($task->organization, $task, InternalReminder::TYPE_TASK_COMPLETED, extraUserIds: [$task->created_by_user_id], excludeUserIds: $this->actor(), onlyExtra: true);
    }

    public function deadlineReviewRequested(Deadline $deadline): void
    {
        $this->team->execute($deadline->organization, $deadline, InternalReminder::TYPE_DEADLINE_REVIEW_REQUESTED, includeManagers: true, excludeUserIds: $this->actor(), onlyExtra: false);
    }

    public function deadlineReviewed(Deadline $deadline, string $type): void
    {
        $this->team->execute($deadline->organization, $deadline, $type, extraUserIds: array_filter([$this->userIdOf($deadline->assigned_to_member_id), $deadline->created_by_user_id]), excludeUserIds: $this->actor(), onlyExtra: true);
    }

    public function calendarParticipantAdded(CalendarEventParticipant $participant): void
    {
        $member = $participant->organization_member_id ? OrganizationMember::query()->find($participant->organization_member_id) : null;

        if ($member === null) {
            return;
        }

        $event = $participant->event;

        $this->team->execute($event->organization, $event, InternalReminder::TYPE_CALENDAR_EVENT, extraUserIds: [$member->user_id], excludeUserIds: $this->actor(), onlyExtra: true);
    }

    public function meetingScheduled(CalendarEvent $event): void
    {
        if ($event->client === null || ! $event->requires_portal_confirmation) {
            return;
        }

        $this->portal->execute(
            $event->client,
            'Nova reunião para confirmar',
            "{$event->title}. Confirme sua presença pelo portal.",
            route('client-portal.meetings', absolute: true),
        );
    }

    public function documentRequestCreated(DocumentRequest $request): void
    {
        if ($request->client === null) {
            return;
        }

        $this->portal->execute(
            $request->client,
            'Novos documentos solicitados',
            "O escritório pediu documentos: {$request->title}. Envie pelo portal.",
            route('client-portal.documents.show', $request, absolute: true),
            PortalClientAlert::TYPE_DOCUMENT,
        );
    }

    public function receivableCreated(Receivable $receivable): void
    {
        // Already overdue titles are covered by the overdue reminder flow.
        if ($receivable->client === null || $receivable->status !== Receivable::STATUS_OPEN || $receivable->due_at?->isPast() && ! $receivable->due_at->isToday()) {
            return;
        }

        $this->portal->execute(
            $receivable->client,
            'Nova cobrança disponível',
            "{$receivable->description}. Veja o vencimento e pague pelo portal.",
            route('client-portal.finance', absolute: true),
            PortalClientAlert::TYPE_FINANCE,
        );
    }

    public function reportReleased(GeneratedReport $report): void
    {
        if ($report->client === null) {
            return;
        }

        $this->portal->execute(
            $report->client,
            'Relatório mensal disponível',
            'Seu relatório mensal foi liberado no portal.',
            route('client-portal.more', absolute: true),
        );
    }

    public function announcementPublished(Announcement $announcement): void
    {
        $query = ClientPortalAccess::query()
            ->where('organization_id', $announcement->organization_id)
            ->where('status', ClientPortalAccess::STATUS_ACTIVE)
            ->whereNotNull('password_set_at')
            ->when($announcement->client_id, fn ($q) => $q->where('client_id', $announcement->client_id));

        $clientIds = $query->pluck('client_id')->unique();

        foreach (Client::query()->whereIn('id', $clientIds)->get() as $client) {
            $this->portal->execute(
                $client,
                $announcement->title,
                'O escritório publicou um novo comunicado.',
                route('client-portal.more', absolute: true),
                sendMail: false,
            );
        }
    }

    public function proposalDecided(Proposal $proposal): void
    {
        $lead = $proposal->lead;
        $type = $proposal->status === Proposal::STATUS_ACCEPTED
            ? InternalReminder::TYPE_PROPOSAL_ACCEPTED
            : InternalReminder::TYPE_PROPOSAL_REJECTED;

        $this->team->execute($lead->organization, $proposal, $type, includeManagers: true, extraUserIds: array_filter([$lead->owner_user_id]), excludeUserIds: $this->actor());
    }

    /**
     * Looks the member up fresh: relations cached on the model may predate a reassignment.
     */
    private function userIdOf(?int $memberId): ?int
    {
        return $memberId === null ? null : OrganizationMember::query()->whereKey($memberId)->value('user_id');
    }

    /**
     * @return list<int>
     */
    private function actor(): array
    {
        $id = Auth::id();

        return $id === null ? [] : [(int) $id];
    }
}
