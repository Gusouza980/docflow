<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\CalendarEventParticipant;
use App\Models\Client;
use App\Models\DocumentRequest;
use App\Models\DocumentRequestItem;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MyDayAgendaTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_my_day_lists_todays_meetings_and_files_waiting_for_review(): void
    {
        $organization = Organization::factory()->create();
        $user = User::factory()->create();
        $member = OrganizationMember::factory()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => OrganizationMember::ROLE_ADMIN,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);
        $client = Client::factory()->create(['organization_id' => $organization->id, 'primary_responsible_member_id' => $member->id]);

        $today = CalendarEvent::factory()->create([
            'organization_id' => $organization->id,
            'client_id' => $client->id,
            'title' => 'Reunião de fechamento',
            'status' => CalendarEvent::STATUS_SCHEDULED,
            'starts_at' => now()->setTime(23, 0),
        ]);
        CalendarEventParticipant::factory()->create(['organization_id' => $organization->id, 'calendar_event_id' => $today->id, 'organization_member_id' => $member->id]);

        $cancelled = CalendarEvent::factory()->create([
            'organization_id' => $organization->id,
            'title' => 'Cancelada',
            'status' => CalendarEvent::STATUS_CANCELLED,
            'starts_at' => now()->setTime(23, 0),
        ]);
        CalendarEventParticipant::factory()->create(['organization_id' => $organization->id, 'calendar_event_id' => $cancelled->id, 'organization_member_id' => $member->id]);

        $request = DocumentRequest::factory()->create(['organization_id' => $organization->id, 'client_id' => $client->id]);
        DocumentRequestItem::factory()->create([
            'organization_id' => $organization->id,
            'document_request_id' => $request->id,
            'title' => 'Balancete enviado',
            'status' => DocumentRequestItem::STATUS_RECEIVED,
        ]);

        $this->actingAs($user)
            ->withSession(['active_organization_id' => $organization->id])
            ->get('/plataforma/my-day')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.meetings', 1)
                ->where('counts.documents', 1)
                ->where('sections.0.key', 'meetings')
                ->where('sections.0.items.0.title', fn (string $title): bool => str_contains($title, 'Reunião de fechamento')));
    }
}
