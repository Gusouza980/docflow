<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\CalendarEventParticipant;
use App\Models\Client;
use App\Models\ClientPortalAccess;
use App\Models\Deadline;
use App\Models\DocumentRequest;
use App\Models\GeneratedReport;
use App\Models\InternalReminder;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\PortalClientAlert;
use App\Models\Proposal;
use App\Models\Receivable;
use App\Models\Task;
use App\Models\User;
use App\Notifications\PortalClientAlertNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationRoutingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Organization $organization;

    private OrganizationMember $admin;

    private OrganizationMember $assistant;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = Organization::factory()->create();
        $this->admin = $this->member(OrganizationMember::ROLE_ADMIN);
        $this->assistant = $this->member(OrganizationMember::ROLE_ASSISTANT);
        $this->client = Client::factory()->create([
            'organization_id' => $this->organization->id,
            'primary_responsible_member_id' => $this->admin->id,
        ]);
    }

    private function member(string $role): OrganizationMember
    {
        return OrganizationMember::factory()->create([
            'organization_id' => $this->organization->id,
            'user_id' => User::factory()->create()->id,
            'role' => $role,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);
    }

    private function portalAccess(): ClientPortalAccess
    {
        return ClientPortalAccess::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'password' => 'secret-pass-123',
            'password_set_at' => now(),
            'onboarding_completed_at' => now(),
        ]);
    }

    private function assertReminder(OrganizationMember $member, string $type): void
    {
        $this->assertDatabaseHas('internal_reminders', [
            'organization_id' => $this->organization->id,
            'user_id' => $member->user_id,
            'type' => $type,
        ]);
    }

    public function test_assigning_a_task_notifies_only_the_assignee(): void
    {
        Task::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'assigned_to_member_id' => $this->assistant->id,
            'created_by_user_id' => $this->admin->user_id,
        ]);

        $this->assertReminder($this->assistant, InternalReminder::TYPE_TASK_ASSIGNED);
        $this->assertDatabaseMissing('internal_reminders', ['user_id' => $this->admin->user_id, 'type' => InternalReminder::TYPE_TASK_ASSIGNED]);
    }

    public function test_the_person_who_assigns_is_not_notified_about_their_own_action(): void
    {
        $this->actingAs($this->assistant->user);

        Task::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'assigned_to_member_id' => $this->assistant->id,
        ]);

        $this->assertDatabaseMissing('internal_reminders', ['user_id' => $this->assistant->user_id, 'type' => InternalReminder::TYPE_TASK_ASSIGNED]);
    }

    public function test_reassigning_and_completing_a_task_notifies_the_right_people(): void
    {
        $task = Task::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'assigned_to_member_id' => $this->admin->id,
            'created_by_user_id' => $this->admin->user_id,
        ]);

        $task->update(['assigned_to_member_id' => $this->assistant->id]);
        $this->assertReminder($this->assistant, InternalReminder::TYPE_TASK_ASSIGNED);

        $this->actingAs($this->assistant->user);
        $task->update(['status' => Task::STATUS_COMPLETED]);
        $this->assertReminder($this->admin, InternalReminder::TYPE_TASK_COMPLETED);
    }

    public function test_deadline_review_flow_notifies_managers_then_the_assignee(): void
    {
        $deadline = Deadline::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'assigned_to_member_id' => $this->assistant->id,
            'created_by_user_id' => $this->assistant->user_id,
        ]);

        $this->actingAs($this->assistant->user);
        $deadline->update(['status' => Deadline::STATUS_REVIEW_REQUESTED]);
        $this->assertReminder($this->admin, InternalReminder::TYPE_DEADLINE_REVIEW_REQUESTED);

        $this->actingAs($this->admin->user);
        $deadline->update(['status' => Deadline::STATUS_REVIEW_APPROVED]);
        $this->assertReminder($this->assistant, InternalReminder::TYPE_DEADLINE_REVIEW_APPROVED);
    }

    public function test_adding_an_internal_participant_notifies_them(): void
    {
        $event = CalendarEvent::factory()->create(['organization_id' => $this->organization->id, 'client_id' => $this->client->id]);

        CalendarEventParticipant::factory()->create([
            'organization_id' => $this->organization->id,
            'calendar_event_id' => $event->id,
            'organization_member_id' => $this->assistant->id,
        ]);

        $this->assertReminder($this->assistant, InternalReminder::TYPE_CALENDAR_EVENT);
    }

    public function test_a_meeting_that_needs_confirmation_alerts_the_client_in_the_portal(): void
    {
        Notification::fake();
        $access = $this->portalAccess();

        CalendarEvent::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'requires_portal_confirmation' => true,
        ]);

        $this->assertDatabaseHas('portal_client_alerts', ['client_portal_access_id' => $access->id, 'title' => 'Nova reunião para confirmar']);
        Notification::assertSentTo($access, PortalClientAlertNotification::class);
    }

    public function test_a_new_document_request_alerts_the_client(): void
    {
        $access = $this->portalAccess();

        DocumentRequest::factory()->create(['organization_id' => $this->organization->id, 'client_id' => $this->client->id]);

        $this->assertDatabaseHas('portal_client_alerts', [
            'client_portal_access_id' => $access->id,
            'type' => PortalClientAlert::TYPE_DOCUMENT,
            'title' => 'Novos documentos solicitados',
        ]);
    }

    public function test_a_new_receivable_alerts_the_client_unless_it_is_already_overdue(): void
    {
        $access = $this->portalAccess();

        Receivable::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'status' => Receivable::STATUS_OPEN,
            'due_at' => now()->addDays(10)->toDateString(),
        ]);
        Receivable::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'status' => Receivable::STATUS_OPEN,
            'due_at' => now()->subDays(10)->toDateString(),
        ]);

        $this->assertSame(1, PortalClientAlert::query()->where('client_portal_access_id', $access->id)->where('title', 'Nova cobrança disponível')->count());
    }

    public function test_releasing_a_report_alerts_the_client_once(): void
    {
        $access = $this->portalAccess();
        $report = GeneratedReport::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'status' => GeneratedReport::STATUS_REVIEWED,
        ]);

        $report->update(['status' => GeneratedReport::STATUS_RELEASED]);
        $report->update(['title' => 'Outro título']);

        $this->assertSame(1, PortalClientAlert::query()->where('client_portal_access_id', $access->id)->where('title', 'Relatório mensal disponível')->count());
    }

    public function test_publishing_an_announcement_alerts_portal_clients_without_sending_e_mail(): void
    {
        Notification::fake();
        $access = $this->portalAccess();

        Announcement::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => null,
            'title' => 'Recesso de fim de ano',
            'status' => Announcement::STATUS_PUBLISHED,
        ]);

        $this->assertDatabaseHas('portal_client_alerts', ['client_portal_access_id' => $access->id, 'title' => 'Recesso de fim de ano']);
        Notification::assertNothingSent();
    }

    public function test_a_decided_proposal_notifies_the_lead_owner_and_managers(): void
    {
        $lead = Lead::factory()->create(['organization_id' => $this->organization->id, 'owner_user_id' => $this->assistant->user_id]);
        $proposal = Proposal::factory()->create(['lead_id' => $lead->id, 'status' => Proposal::STATUS_SENT]);

        $proposal->update(['status' => Proposal::STATUS_ACCEPTED]);

        $this->assertReminder($this->assistant, InternalReminder::TYPE_PROPOSAL_ACCEPTED);
        $this->assertReminder($this->admin, InternalReminder::TYPE_PROPOSAL_ACCEPTED);
    }
}
