<?php

namespace App\Console\Commands\Automations;

use App\Automations\AutomationRunner;
use App\Models\AutomationRule;
use App\Models\Contract;
use App\Models\Deadline;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\Organization;
use App\Models\Receivable;
use App\Models\Task;
use App\Support\Billing\PlanLimitChecker;
use App\Support\SchedulerRunLogger;
use Illuminate\Console\Command;

class DispatchDueAutomationsCommand extends Command
{
    protected $signature = 'automations:dispatch-due';

    protected $description = 'Dispara automações temporais (documentos, contratos e cobranças).';

    public function handle(AutomationRunner $runner, PlanLimitChecker $planLimitChecker, SchedulerRunLogger $schedulerRunLogger): int
    {
        $meta = $schedulerRunLogger->run($this->signature, function () use ($runner, $planLimitChecker): array {
            return ['organizations' => $this->dispatchDue($runner, $planLimitChecker)];
        });

        $this->info(sprintf('Automações temporais despachadas para %d organizações.', $meta['organizations'] ?? 0));

        return self::SUCCESS;
    }

    private function dispatchDue(AutomationRunner $runner, PlanLimitChecker $planLimitChecker): int
    {
        $processed = 0;
        $organizationIds = AutomationRule::query()
            ->where('is_active', true)
            ->whereIn('trigger', [
                AutomationRule::TRIGGER_DOCUMENT_EXPIRING,
                AutomationRule::TRIGGER_CONTRACT_EXPIRING,
                AutomationRule::TRIGGER_RECEIVABLE_OVERDUE,
                AutomationRule::TRIGGER_TASK_OVERDUE,
                AutomationRule::TRIGGER_DEADLINE_APPROACHING,
                AutomationRule::TRIGGER_DOCUMENT_REQUEST_OVERDUE,
            ])
            ->distinct()
            ->pluck('organization_id');

        foreach ($organizationIds as $organizationId) {
            $organization = Organization::query()->find($organizationId);

            if ($organization === null || ! $planLimitChecker->hasFeature($organization, 'automations')) {
                continue;
            }

            $processed++;

            Document::query()
                ->where('organization_id', $organization->id)
                ->whereNotNull('expires_at')
                ->whereNotIn('status', [
                    Document::STATUS_REJECTED,
                    Document::STATUS_EXPIRED,
                    Document::STATUS_REPLACED,
                ])
                ->whereBetween('expires_at', [now()->toDateString(), now()->addDays(7)->toDateString()])
                ->limit(200)
                ->each(function (Document $document) use ($runner, $organization): void {
                    $runner->dispatch(
                        organization: $organization,
                        trigger: AutomationRule::TRIGGER_DOCUMENT_EXPIRING,
                        subject: $document,
                        context: [
                            'within_days' => now()->startOfDay()->diffInDays($document->expires_at),
                            'client_id' => $document->client_id,
                        ],
                        dedupeSuffix: $document->expires_at?->toDateString(),
                    );
                });

            Contract::query()
                ->where('organization_id', $organization->id)
                ->expiringWithinDays(30)
                ->limit(200)
                ->each(function (Contract $contract) use ($runner, $organization): void {
                    $runner->dispatch(
                        organization: $organization,
                        trigger: AutomationRule::TRIGGER_CONTRACT_EXPIRING,
                        subject: $contract,
                        context: [
                            'within_days' => now()->startOfDay()->diffInDays($contract->ends_at),
                            'client_id' => $contract->client_id,
                        ],
                        dedupeSuffix: $contract->ends_at?->toDateString(),
                    );
                });

            Receivable::query()
                ->where('organization_id', $organization->id)
                ->whereDate('due_at', '<', now()->toDateString())
                ->whereIn('status', [Receivable::STATUS_OPEN, Receivable::STATUS_PARTIAL])
                ->orderBy('due_at')
                ->orderBy('id')
                ->limit(200)
                ->each(function (Receivable $receivable) use ($runner, $organization): void {
                    $runner->dispatch(
                        organization: $organization,
                        trigger: AutomationRule::TRIGGER_RECEIVABLE_OVERDUE,
                        subject: $receivable,
                        context: ['client_id' => $receivable->client_id],
                        dedupeSuffix: $receivable->due_at?->toDateString(),
                    );
                });

            Task::query()
                ->where('organization_id', $organization->id)
                ->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED])
                ->whereDate('due_at', '<', now()->toDateString())
                ->orderBy('due_at')
                ->limit(200)
                ->each(function (Task $task) use ($runner, $organization): void {
                    $runner->dispatch(
                        organization: $organization,
                        trigger: AutomationRule::TRIGGER_TASK_OVERDUE,
                        subject: $task,
                        context: ['client_id' => $task->client_id],
                        dedupeSuffix: $task->due_at?->toDateString(),
                    );
                });

            Deadline::query()
                ->where('organization_id', $organization->id)
                ->whereNotIn('status', [Deadline::STATUS_COMPLETED, Deadline::STATUS_CANCELLED])
                ->whereBetween('due_at', [now()->toDateString(), now()->addDays(14)->toDateString()])
                ->limit(200)
                ->each(function (Deadline $deadline) use ($runner, $organization): void {
                    $runner->dispatch(
                        organization: $organization,
                        trigger: AutomationRule::TRIGGER_DEADLINE_APPROACHING,
                        subject: $deadline,
                        context: [
                            'within_days' => now()->startOfDay()->diffInDays($deadline->due_at),
                            'client_id' => $deadline->client_id,
                        ],
                        dedupeSuffix: $deadline->due_at?->toDateString(),
                    );
                });

            DocumentRequest::query()
                ->where('organization_id', $organization->id)
                ->where('status', DocumentRequest::STATUS_PENDING)
                ->whereDate('due_at', '<', now()->toDateString())
                ->limit(200)
                ->each(function (DocumentRequest $request) use ($runner, $organization): void {
                    $runner->dispatch(
                        organization: $organization,
                        trigger: AutomationRule::TRIGGER_DOCUMENT_REQUEST_OVERDUE,
                        subject: $request,
                        context: ['client_id' => $request->client_id],
                        dedupeSuffix: $request->due_at?->toDateString(),
                    );
                });
        }

        return $processed;
    }
}
