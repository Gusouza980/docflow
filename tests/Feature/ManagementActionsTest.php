<?php

namespace Tests\Feature;

use App\Models\AutomationRule;
use App\Models\CalendarEvent;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Deadline;
use App\Models\Document;
use App\Models\Lead;
use App\Models\OnboardingTemplate;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Payable;
use App\Models\Plan;
use App\Models\Proposal;
use App\Models\ReceivableRecurrence;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Everything that can be created can also be corrected, cancelled or removed.
 */
class ManagementActionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Organization $organization;

    private User $admin;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);

        $this->organization = Organization::factory()->create();
        $planId = Plan::query()->where('slug', 'escritorio')->value('id');
        $this->organization->update(['plan_id' => $planId]);
        $this->organization->subscription?->update(['plan_id' => $planId]);

        $this->admin = User::factory()->create();
        $member = OrganizationMember::factory()->create([
            'organization_id' => $this->organization->id,
            'user_id' => $this->admin->id,
            'role' => OrganizationMember::ROLE_ADMIN,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);

        $this->client = Client::factory()->create([
            'organization_id' => $this->organization->id,
            'primary_responsible_member_id' => $member->id,
            'access_policy' => Client::ACCESS_ALL_MEMBERS,
        ]);
        $this->client->responsibles()->attach($member->id, ['is_primary' => true]);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin)->withSession(['active_organization_id' => $this->organization->id]);
    }

    /**
     * @return array<string, int>
     */
    private function scope(): array
    {
        return ['organization_id' => $this->organization->id];
    }

    public function test_a_deadline_can_be_cancelled_but_not_after_completion(): void
    {
        $open = Deadline::factory()->create([...$this->scope(), 'client_id' => $this->client->id, 'status' => Deadline::STATUS_PENDING]);
        $done = Deadline::factory()->create([...$this->scope(), 'client_id' => $this->client->id, 'status' => Deadline::STATUS_COMPLETED]);

        $this->asAdmin()->patch("/plataforma/deadlines/{$open->id}/cancel")->assertRedirect()->assertSessionHas('status');
        $this->asAdmin()->patch("/plataforma/deadlines/{$done->id}/cancel")->assertRedirect()->assertSessionHas('error');

        $this->assertSame(Deadline::STATUS_CANCELLED, $open->fresh()->status);
        $this->assertSame(Deadline::STATUS_COMPLETED, $done->fresh()->status);
    }

    public function test_a_calendar_event_can_be_cancelled(): void
    {
        $event = CalendarEvent::factory()->create([...$this->scope(), 'client_id' => $this->client->id, 'status' => CalendarEvent::STATUS_SCHEDULED]);

        $this->asAdmin()->patch("/plataforma/calendar-events/{$event->id}/cancel")->assertRedirect()->assertSessionHas('status');

        $this->assertSame(CalendarEvent::STATUS_CANCELLED, $event->fresh()->status);
    }

    public function test_only_untouched_payables_can_be_cancelled(): void
    {
        $open = Payable::factory()->create([...$this->scope(), 'status' => Payable::STATUS_OPEN, 'paid_amount_cents' => 0]);
        $partial = Payable::factory()->create([...$this->scope(), 'status' => Payable::STATUS_PARTIAL, 'paid_amount_cents' => 500]);

        $this->asAdmin()->patch("/plataforma/finance/payables/{$open->id}/cancel")->assertSessionHas('status');
        $this->asAdmin()->patch("/plataforma/finance/payables/{$partial->id}/cancel")->assertSessionHas('error');

        $this->assertSame(Payable::STATUS_CANCELLED, $open->fresh()->status);
        $this->assertSame(Payable::STATUS_PARTIAL, $partial->fresh()->status);
    }

    public function test_a_recurrence_can_be_paused_and_resumed(): void
    {
        $recurrence = ReceivableRecurrence::factory()->create([...$this->scope(), 'client_id' => $this->client->id, 'is_active' => true]);

        $this->asAdmin()->patch("/plataforma/finance/recurrences/{$recurrence->id}/toggle")->assertSessionHas('status');
        $this->assertFalse($recurrence->fresh()->is_active);

        $this->asAdmin()->patch("/plataforma/finance/recurrences/{$recurrence->id}/toggle");
        $this->assertTrue($recurrence->fresh()->is_active);
    }

    public function test_a_contract_can_be_edited_and_keeps_its_recurrence_in_sync(): void
    {
        $contract = Contract::factory()->create([...$this->scope(), 'client_id' => $this->client->id, 'status' => Contract::STATUS_ACTIVE, 'amount_cents' => 100_00]);
        $recurrence = ReceivableRecurrence::factory()->create([...$this->scope(), 'client_id' => $this->client->id, 'contract_id' => $contract->id, 'amount_cents' => 100_00]);

        $this->asAdmin()->patch("/plataforma/contracts/{$contract->id}", ['amount_cents' => '250,00', 'scope_included' => 'Folha e fiscal'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(250_00, $contract->fresh()->amount_cents);
        $this->assertSame(250_00, $recurrence->fresh()->amount_cents);
    }

    public function test_a_cancelled_contract_cannot_be_edited(): void
    {
        $contract = Contract::factory()->create([...$this->scope(), 'client_id' => $this->client->id, 'status' => Contract::STATUS_CANCELED]);

        $this->asAdmin()->patch("/plataforma/contracts/{$contract->id}", ['amount_cents' => '10,00'])->assertSessionHas('error');
    }

    public function test_a_lead_can_be_edited_and_deleted_until_it_is_converted(): void
    {
        $lead = Lead::factory()->create([...$this->scope(), 'name' => 'Antigo']);
        $converted = Lead::factory()->create([...$this->scope(), 'converted_at' => now(), 'client_id' => $this->client->id]);

        $this->asAdmin()->patch("/plataforma/leads/{$lead->id}", ['name' => 'Novo nome', 'email' => 'lead@example.com'])->assertSessionHas('status');
        $this->assertSame('Novo nome', $lead->fresh()->name);

        $this->asAdmin()->delete("/plataforma/leads/{$converted->id}")->assertSessionHas('error');
        $this->assertNotNull($converted->fresh());

        $this->asAdmin()->delete("/plataforma/leads/{$lead->id}")->assertRedirect('/plataforma/leads');
        $this->assertNull(Lead::query()->find($lead->id));
    }

    public function test_only_open_proposals_can_be_edited(): void
    {
        $lead = Lead::factory()->create($this->scope());
        $draft = Proposal::factory()->create(['lead_id' => $lead->id, 'status' => Proposal::STATUS_DRAFT]);
        $accepted = Proposal::factory()->create(['lead_id' => $lead->id, 'status' => Proposal::STATUS_ACCEPTED]);

        $this->asAdmin()->patch("/plataforma/leads/{$lead->id}/proposals/{$draft->id}", ['title' => 'Proposta revisada', 'amount_cents' => '900,00'])->assertSessionHas('status');
        $this->asAdmin()->patch("/plataforma/leads/{$lead->id}/proposals/{$accepted->id}", ['title' => 'Tentativa'])->assertSessionHas('error');

        $this->assertSame('Proposta revisada', $draft->fresh()->title);
        $this->assertSame(90_000, $draft->fresh()->amount_cents);
    }

    public function test_an_automation_can_be_renamed_and_deleted(): void
    {
        $rule = AutomationRule::factory()->create([...$this->scope(), 'name' => 'Antiga']);

        $this->asAdmin()->patch("/plataforma/automations/{$rule->id}", ['name' => 'Renomeada'])->assertSessionHas('status');
        $this->assertSame('Renomeada', $rule->fresh()->name);

        $this->asAdmin()->delete("/plataforma/automations/{$rule->id}")->assertRedirect('/plataforma/automations');
        $this->assertNull(AutomationRule::query()->find($rule->id));
    }

    public function test_an_onboarding_template_can_be_rewritten_and_deleted(): void
    {
        $template = OnboardingTemplate::factory()->create($this->scope());
        $template->items()->create(['title' => 'Item antigo', 'due_in_days' => 1, 'sort_order' => 0]);

        $this->asAdmin()->patch("/plataforma/onboarding-templates/{$template->id}", [
            'name' => 'Novo fluxo',
            'items' => [['title' => 'Primeiro', 'due_in_days' => 0], ['title' => 'Segundo', 'due_in_days' => 3]],
        ])->assertRedirect('/plataforma/onboarding-templates');

        $this->assertSame(['Primeiro', 'Segundo'], $template->fresh()->items()->orderBy('sort_order')->pluck('title')->all());

        $this->asAdmin()->delete("/plataforma/onboarding-templates/{$template->id}")->assertRedirect();
        $this->assertNull(OnboardingTemplate::query()->find($template->id));
    }

    public function test_a_document_can_be_removed(): void
    {
        $document = Document::factory()->create([...$this->scope(), 'client_id' => $this->client->id]);

        $this->asAdmin()->delete("/plataforma/documents/{$document->id}")->assertRedirect('/plataforma/documents');

        $this->assertSoftDeleted($document);
    }

    public function test_other_organizations_records_are_not_reachable(): void
    {
        $other = Organization::factory()->create();
        $deadline = Deadline::factory()->create(['organization_id' => $other->id]);
        $lead = Lead::factory()->create(['organization_id' => $other->id]);

        $this->asAdmin()->patch("/plataforma/deadlines/{$deadline->id}/cancel")->assertNotFound();
        $this->asAdmin()->delete("/plataforma/leads/{$lead->id}")->assertNotFound();
    }
}
