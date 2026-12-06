<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientPortalAccess;
use App\Models\Contract;
use App\Models\GeneratedReport;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Plan;
use App\Models\PortalClientAlert;
use App\Models\Proposal;
use App\Models\Receivable;
use App\Models\ReceivableRecurrence;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The whole commercial loop, through the web endpoints a person would use:
 * lead → client → proposal → contract → recurring charge → payment → monthly report.
 * Each hand-off must reach the next module without anyone re-typing anything.
 */
class CommercialJourneyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_lead_becomes_a_paying_client_with_a_report_in_the_portal(): void
    {
        Carbon::setTestNow('2026-09-10 10:00:00');
        $this->seed(PlanSeeder::class);

        $organization = Organization::factory()->create();
        $planId = Plan::query()->where('slug', 'escritorio')->value('id');
        $organization->update(['plan_id' => $planId]);
        $organization->subscription?->update(['plan_id' => $planId]);

        $user = User::factory()->create();
        OrganizationMember::factory()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => OrganizationMember::ROLE_ADMIN,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);

        $as = fn () => $this->actingAs($user)->withSession(['active_organization_id' => $organization->id]);

        // 1. A lead arrives and is edited as the conversation goes on.
        $as()->post('/plataforma/leads', ['name' => 'Padaria Estrela', 'origin' => 'referral'])->assertRedirect();
        $lead = Lead::query()->where('name', 'Padaria Estrela')->firstOrFail();
        $as()->patch("/plataforma/leads/{$lead->id}", ['name' => 'Padaria Estrela Ltda', 'email' => 'contato@estrela.test'])->assertSessionHas('status');

        // 2. It converts into a client, keeping the history.
        $as()->post("/plataforma/leads/{$lead->id}/convert")->assertRedirect();
        $lead->refresh();
        $client = Client::query()->findOrFail($lead->client_id);
        $this->assertSame('Padaria Estrela Ltda', $client->display_name);

        // 3. A proposal is drafted, revised and accepted, which drafts the contract.
        $as()->post("/plataforma/leads/{$lead->id}/proposals", ['title' => 'Contabilidade mensal', 'amount_cents' => '1.500,00', 'status' => 'sent'])->assertRedirect();
        $proposal = Proposal::query()->where('lead_id', $lead->id)->firstOrFail();
        $as()->patch("/plataforma/leads/{$lead->id}/proposals/{$proposal->id}", ['title' => 'Contabilidade mensal (revisada)', 'amount_cents' => '1.800,00'])->assertSessionHas('status');
        $as()->patch("/plataforma/leads/{$lead->id}/proposals/{$proposal->id}/status", ['status' => Proposal::STATUS_ACCEPTED, 'create_contract' => true])->assertRedirect();

        $contract = Contract::query()->findOrFail($proposal->fresh()->contract_id);
        $this->assertSame(Contract::STATUS_DRAFT, $contract->status);
        $this->assertSame(180_000, $contract->amount_cents);

        // 4. The contract is adjusted, activated, and starts billing on its own.
        $as()->patch("/plataforma/contracts/{$contract->id}", ['amount_cents' => '1.900,00'])->assertSessionHas('status');
        $as()->post("/plataforma/contracts/{$contract->id}/activate")->assertRedirect();

        $recurrence = ReceivableRecurrence::query()->where('contract_id', $contract->id)->firstOrFail();
        $this->assertSame(190_000, $recurrence->amount_cents);

        Carbon::setTestNow('2026-10-10 06:00:00');
        $this->artisan('finance:generate-recurring-receivables')->assertSuccessful();

        $receivable = Receivable::query()->where('client_id', $client->id)->firstOrFail();
        $this->assertSame(190_000, $receivable->amount_cents);

        // 5. The client, already in the portal, is told about the charge and pays it.
        $access = ClientPortalAccess::factory()->create([
            'organization_id' => $organization->id,
            'client_id' => $client->id,
            'password' => 'secret-pass-123',
            'password_set_at' => now(),
            'onboarding_completed_at' => now(),
        ]);

        $as()->post("/plataforma/finance/receivables/{$receivable->id}/payments", ['amount_cents' => '1.900,00', 'paid_at' => now()->toDateString()])->assertRedirect();
        $this->assertSame(Receivable::STATUS_PAID, $receivable->fresh()->status);

        // 6. The month closes with a report that reaches the portal.
        $as()->post('/plataforma/reports/monthly', [
            'client_id' => $client->id,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
        ])->assertRedirect();

        $report = GeneratedReport::query()->where('client_id', $client->id)->firstOrFail();
        $as()->patch("/plataforma/reports/{$report->id}/release")->assertRedirect();

        $this->assertDatabaseHas('portal_client_alerts', [
            'client_portal_access_id' => $access->id,
            'title' => 'Relatório mensal disponível',
        ]);
        $this->assertSame(1, PortalClientAlert::query()->where('client_portal_access_id', $access->id)->where('title', 'Relatório mensal disponível')->count());

        Carbon::setTestNow();
    }
}
