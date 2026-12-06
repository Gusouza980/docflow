<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Deadline;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Plan;
use App\Models\Receivable;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A client marked "restricted" must not show up anywhere for members who are neither
 * managers, responsible for it, nor explicitly granted access — in any listing, search,
 * dashboard or API. One secret marker string is planted on every related record.
 */
class RestrictedClientLeakTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const SECRET = 'SEGREDOLTDA';

    private Organization $organization;

    private User $outsider;

    private User $manager;

    private User $responsible;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);

        $this->organization = Organization::factory()->create();
        $planId = Plan::query()->where('slug', 'escritorio')->value('id');
        $this->organization->update(['plan_id' => $planId]);
        $this->organization->subscription?->update(['plan_id' => $planId]);

        $managerMember = $this->member(OrganizationMember::ROLE_MANAGER);
        $responsibleMember = $this->member(OrganizationMember::ROLE_PROFESSIONAL);
        $outsiderMember = $this->member(OrganizationMember::ROLE_PROFESSIONAL);

        $this->manager = $managerMember->user;
        $this->responsible = $responsibleMember->user;
        $this->outsider = $outsiderMember->user;

        $client = Client::factory()->create([
            'organization_id' => $this->organization->id,
            'display_name' => self::SECRET.' Cliente',
            'primary_responsible_member_id' => $responsibleMember->id,
            'access_policy' => Client::ACCESS_RESTRICTED,
        ]);
        $client->responsibles()->attach($responsibleMember->id, ['is_primary' => true]);

        $scope = ['organization_id' => $this->organization->id, 'client_id' => $client->id];

        Task::factory()->create([...$scope, 'title' => self::SECRET.' tarefa', 'assigned_to_member_id' => $responsibleMember->id]);
        Deadline::factory()->create([...$scope, 'title' => self::SECRET.' prazo', 'assigned_to_member_id' => $responsibleMember->id]);
        CalendarEvent::factory()->create([...$scope, 'title' => self::SECRET.' evento']);
        Document::factory()->create([...$scope, 'title' => self::SECRET.' documento']);
        DocumentRequest::factory()->create([...$scope, 'title' => self::SECRET.' solicitacao']);
        Receivable::factory()->create([...$scope, 'description' => self::SECRET.' cobranca']);
        Contract::factory()->create([...$scope, 'code' => self::SECRET.'-CTR']);
        Ticket::factory()->create([...$scope, 'title' => self::SECRET.' chamado']);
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

    /**
     * @return array<string, array{0: string}>
     */
    public static function webPages(): array
    {
        return [
            'clientes' => ['/plataforma/clients'],
            'tarefas' => ['/plataforma/tasks'],
            'prazos' => ['/plataforma/deadlines'],
            'agenda' => ['/plataforma/calendar'],
            'documentos' => ['/plataforma/documents'],
            'solicitações' => ['/plataforma/document-requests'],
            'contratos' => ['/plataforma/contracts'],
            'envio em lote' => ['/plataforma/messages/batch'],
            'meu dia' => ['/plataforma/my-day'],
            'dashboard' => ['/plataforma/dashboard'],
            'relatórios' => ['/plataforma/reports'],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function apiEndpoints(): array
    {
        return [
            'clientes' => ['/api/v1/clients'],
            'tarefas' => ['/api/v1/tasks'],
            'prazos' => ['/api/v1/deadlines'],
            'agenda' => ['/api/v1/calendar-events'],
            'documentos' => ['/api/v1/documents'],
            'solicitações' => ['/api/v1/document-requests'],
            'dashboard' => ['/api/v1/dashboard'],
            'relatório geral' => ['/api/v1/reports/overview'],
        ];
    }

    #[DataProvider('webPages')]
    public function test_outsiders_never_see_a_restricted_client_on_web_pages(string $uri): void
    {
        $content = $this->actingAs($this->outsider)
            ->withSession(['active_organization_id' => $this->organization->id])
            ->get($uri)
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString(self::SECRET, $content, "{$uri} leaked the restricted client");
    }

    #[DataProvider('apiEndpoints')]
    public function test_outsiders_never_see_a_restricted_client_through_the_api(string $uri): void
    {
        Sanctum::actingAs($this->outsider);

        $content = $this->withHeader('X-Organization-Id', (string) $this->organization->id)
            ->getJson($uri)
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString(self::SECRET, $content, "{$uri} leaked the restricted client");
    }

    public function test_global_search_hides_restricted_records_from_outsiders(): void
    {
        $this->actingAs($this->outsider)
            ->withSession(['active_organization_id' => $this->organization->id])
            ->get('/plataforma/search?q='.self::SECRET)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('clients', [])->where('tasks', []));

        $this->actingAs($this->responsible)
            ->withSession(['active_organization_id' => $this->organization->id])
            ->get('/plataforma/search?q='.self::SECRET)
            ->assertInertia(fn (AssertableInertia $page) => $page->has('clients', 1)->has('tasks', 1));
    }

    public function test_managers_and_responsibles_do_see_it(): void
    {
        foreach ([$this->manager, $this->responsible] as $user) {
            $content = $this->actingAs($user)
                ->withSession(['active_organization_id' => $this->organization->id])
                ->get('/plataforma/clients')
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString(self::SECRET, $content);
        }
    }

    public function test_outsiders_cannot_open_restricted_records_directly(): void
    {
        $client = Client::query()->where('display_name', 'like', self::SECRET.'%')->firstOrFail();
        $task = Task::query()->where('client_id', $client->id)->firstOrFail();
        $document = Document::query()->where('client_id', $client->id)->firstOrFail();
        $request = DocumentRequest::query()->where('client_id', $client->id)->firstOrFail();
        $contract = Contract::query()->where('client_id', $client->id)->firstOrFail();

        foreach (["/plataforma/clients/{$client->id}", "/plataforma/tasks/{$task->id}", "/plataforma/documents/{$document->id}", "/plataforma/document-requests/{$request->id}", "/plataforma/contracts/{$contract->id}"] as $uri) {
            $this->actingAs($this->outsider)
                ->withSession(['active_organization_id' => $this->organization->id])
                ->get($uri)
                ->assertForbidden();
        }
    }
}
