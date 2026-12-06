<?php

namespace Tests\Feature;

use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Deadline;
use App\Models\DocumentRequest;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Plan;
use App\Models\Receivable;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AutomationTriggersTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Organization $organization;

    private Client $client;

    private OrganizationMember $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);

        $this->organization = Organization::factory()->create();
        $planId = Plan::query()->where('slug', 'profissional')->value('id');
        $this->organization->update(['plan_id' => $planId]);
        $this->organization->subscription?->update(['plan_id' => $planId]);

        $this->member = OrganizationMember::factory()->create([
            'organization_id' => $this->organization->id,
            'user_id' => User::factory()->create()->id,
            'role' => OrganizationMember::ROLE_ADMIN,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);
        $this->client = Client::factory()->create(['organization_id' => $this->organization->id, 'primary_responsible_member_id' => $this->member->id]);
    }

    private function notifyRule(string $trigger, array $conditions = []): AutomationRule
    {
        return AutomationRule::factory()->create([
            'organization_id' => $this->organization->id,
            'trigger' => $trigger,
            'conditions' => $conditions,
            'actions' => [['type' => AutomationRule::ACTION_NOTIFY_ORGANIZATION_MEMBERS, 'params' => ['roles' => ['admin'], 'message' => 'Aviso']]],
            'is_active' => true,
        ]);
    }

    public function test_time_based_triggers_run_for_overdue_tasks_approaching_deadlines_and_overdue_requests(): void
    {
        $this->notifyRule(AutomationRule::TRIGGER_TASK_OVERDUE);
        $this->notifyRule(AutomationRule::TRIGGER_DEADLINE_APPROACHING, ['within_days' => 3]);
        $this->notifyRule(AutomationRule::TRIGGER_DOCUMENT_REQUEST_OVERDUE);

        $scope = ['organization_id' => $this->organization->id, 'client_id' => $this->client->id];
        Task::factory()->create([...$scope, 'assigned_to_member_id' => $this->member->id, 'status' => Task::STATUS_PENDING, 'due_at' => now()->subDays(2)->toDateString()]);
        Deadline::factory()->create([...$scope, 'status' => Deadline::STATUS_PENDING, 'due_at' => now()->addDays(2)->toDateString()]);
        Deadline::factory()->create([...$scope, 'status' => Deadline::STATUS_PENDING, 'due_at' => now()->addDays(10)->toDateString()]);
        DocumentRequest::factory()->create([...$scope, 'status' => DocumentRequest::STATUS_PENDING, 'due_at' => now()->subDay()->toDateString()]);

        $this->artisan('automations:dispatch-due')->assertSuccessful();

        foreach ([AutomationRule::TRIGGER_TASK_OVERDUE, AutomationRule::TRIGGER_DEADLINE_APPROACHING, AutomationRule::TRIGGER_DOCUMENT_REQUEST_OVERDUE] as $trigger) {
            $this->assertSame(1, AutomationLog::query()->where('trigger', $trigger)->where('status', AutomationLog::STATUS_SUCCEEDED)->count(), $trigger);
        }
    }

    public function test_a_new_receivable_fires_its_trigger_only_when_a_rule_exists(): void
    {
        Receivable::factory()->create(['organization_id' => $this->organization->id, 'client_id' => $this->client->id]);
        $this->assertSame(0, AutomationLog::query()->count());

        $this->notifyRule(AutomationRule::TRIGGER_RECEIVABLE_CREATED);
        Receivable::factory()->create(['organization_id' => $this->organization->id, 'client_id' => $this->client->id]);

        $this->assertSame(1, AutomationLog::query()->where('trigger', AutomationRule::TRIGGER_RECEIVABLE_CREATED)->count());
    }

    public function test_activating_a_contract_creates_the_template_tasks(): void
    {
        $template = TaskTemplate::factory()->create(['organization_id' => $this->organization->id, 'is_active' => true]);
        $template->items()->create(['organization_id' => $this->organization->id, 'title' => 'Kick-off', 'due_in_days' => 2, 'sort_order' => 0, 'priority' => 'normal']);

        AutomationRule::factory()->create([
            'organization_id' => $this->organization->id,
            'trigger' => AutomationRule::TRIGGER_CONTRACT_ACTIVATED,
            'conditions' => [],
            'actions' => [['type' => AutomationRule::ACTION_CREATE_TASKS_FROM_TEMPLATE, 'params' => ['task_template_id' => $template->id]]],
            'is_active' => true,
        ]);

        $contract = Contract::factory()->create(['organization_id' => $this->organization->id, 'client_id' => $this->client->id, 'status' => Contract::STATUS_DRAFT]);
        $contract->update(['status' => Contract::STATUS_ACTIVE]);

        $this->assertDatabaseHas('tasks', ['organization_id' => $this->organization->id, 'client_id' => $this->client->id, 'title' => 'Kick-off']);
    }
}
