<?php

namespace Tests\Feature;

use App\Models\AutomationRule;
use App\Models\Client;
use App\Models\GeneratedReport;
use App\Models\Lead;
use App\Models\MessageBatch;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Payable;
use App\Models\Receivable;
use App\Models\Ticket;
use App\Models\User;
use App\Support\OrganizationContext;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Who may do what, per role, for the entities that used to rely on inline checks.
 */
class PolicyMatrixTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Organization $organization;

    /** @var array<string, User> */
    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = Organization::factory()->create();

        foreach ([
            OrganizationMember::ROLE_ADMIN,
            OrganizationMember::ROLE_MANAGER,
            OrganizationMember::ROLE_PROFESSIONAL,
            OrganizationMember::ROLE_ASSISTANT,
            OrganizationMember::ROLE_FINANCE,
            OrganizationMember::ROLE_READONLY,
        ] as $role) {
            $member = OrganizationMember::factory()->create([
                'organization_id' => $this->organization->id,
                'user_id' => User::factory()->create()->id,
                'role' => $role,
                'status' => OrganizationMember::STATUS_ACTIVE,
            ]);
            $this->users[$role] = $member->user;
        }
    }

    private function allows(string $role, string $ability, mixed $subject): bool
    {
        $member = $this->users[$role]->activeMembershipFor($this->organization);
        app(OrganizationContext::class)->set($this->organization, $member);

        return Gate::forUser($this->users[$role])->allows($ability, $subject);
    }

    /**
     * @param  list<string>  $allowed
     */
    private function assertOnly(array $allowed, string $ability, mixed $subject): void
    {
        foreach (array_keys($this->users) as $role) {
            $this->assertSame(in_array($role, $allowed, true), $this->allows($role, $ability, $subject), "{$role} → {$ability}");
        }
    }

    public function test_leads(): void
    {
        $lead = Lead::factory()->create(['organization_id' => $this->organization->id]);

        $this->assertOnly(['admin', 'manager', 'professional', 'assistant'], 'viewAny', Lead::class);
        $this->assertOnly(['admin', 'manager', 'professional'], 'create', Lead::class);
        $this->assertOnly(['admin', 'manager', 'professional'], 'update', $lead);
        $this->assertOnly(['admin', 'manager', 'professional'], 'delete', $lead);

        $lead->update(['converted_at' => now()]);
        $this->assertOnly([], 'delete', $lead->fresh());
    }

    public function test_money_is_for_finance_managers_and_admins(): void
    {
        $receivable = Receivable::factory()->create(['organization_id' => $this->organization->id]);
        $payable = Payable::factory()->create(['organization_id' => $this->organization->id]);

        foreach ([[Receivable::class, $receivable], [Payable::class, $payable]] as [$class, $record]) {
            $this->assertOnly(['admin', 'manager', 'finance'], 'viewAny', $class);
            $this->assertOnly(['admin', 'manager', 'finance'], 'update', $record);
        }
    }

    public function test_tickets_follow_client_access_and_read_only_cannot_write(): void
    {
        $restricted = Client::factory()->create(['organization_id' => $this->organization->id, 'access_policy' => Client::ACCESS_RESTRICTED]);
        $ticket = Ticket::factory()->create(['organization_id' => $this->organization->id, 'client_id' => $restricted->id]);

        $this->assertOnly(['admin', 'manager'], 'view', $ticket);
        $this->assertOnly(['admin', 'manager'], 'update', $ticket);

        $open = Client::factory()->create(['organization_id' => $this->organization->id, 'access_policy' => Client::ACCESS_ALL_MEMBERS]);
        $openTicket = Ticket::factory()->create(['organization_id' => $this->organization->id, 'client_id' => $open->id]);

        $this->assertOnly(['admin', 'manager', 'professional', 'assistant', 'finance', 'readonly'], 'view', $openTicket);
        $this->assertOnly(['admin', 'manager', 'professional', 'assistant', 'finance'], 'update', $openTicket);
    }

    public function test_only_managers_release_reports_to_the_portal(): void
    {
        $client = Client::factory()->create(['organization_id' => $this->organization->id, 'access_policy' => Client::ACCESS_ALL_MEMBERS]);
        $report = GeneratedReport::factory()->create(['organization_id' => $this->organization->id, 'client_id' => $client->id]);

        $this->assertOnly(['admin', 'manager', 'professional', 'assistant', 'finance', 'readonly'], 'view', $report);
        $this->assertOnly(['admin', 'manager'], 'release', $report);
    }

    public function test_automations_are_for_admins_and_managers(): void
    {
        $rule = AutomationRule::factory()->create(['organization_id' => $this->organization->id]);

        $this->assertOnly(['admin', 'manager'], 'viewAny', AutomationRule::class);
        $this->assertOnly(['admin', 'manager'], 'update', $rule);
        $this->assertOnly(['admin', 'manager'], 'delete', $rule);
    }

    public function test_message_batches_need_write_access(): void
    {
        $batch = MessageBatch::factory()->create(['organization_id' => $this->organization->id]);

        $this->assertOnly(['admin', 'manager', 'professional', 'assistant', 'finance', 'readonly'], 'view', $batch);
        $this->assertOnly(['admin', 'manager', 'professional', 'assistant', 'finance'], 'create', MessageBatch::class);
    }

    public function test_a_report_cannot_be_released_by_a_professional_over_http(): void
    {
        $client = Client::factory()->create(['organization_id' => $this->organization->id, 'access_policy' => Client::ACCESS_ALL_MEMBERS]);
        $report = GeneratedReport::factory()->create(['organization_id' => $this->organization->id, 'client_id' => $client->id, 'status' => GeneratedReport::STATUS_REVIEWED]);

        $this->actingAs($this->users['professional'])
            ->withSession(['active_organization_id' => $this->organization->id])
            ->patch("/plataforma/reports/{$report->id}/release")
            ->assertForbidden();

        $this->assertSame(GeneratedReport::STATUS_REVIEWED, $report->fresh()->status);
    }
}
