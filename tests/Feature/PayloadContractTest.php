<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\Client;
use App\Models\ClientPortalAccess;
use App\Models\Contract;
use App\Models\Deadline;
use App\Models\DocumentRequest;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Plan;
use App\Models\Receivable;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Labels;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pages must hand the frontend presentable data: dates in a format
 * <DisplayDate> understands, and enum-like values it can translate
 * (either a sibling `*_label` or a value known to App\Support\Labels).
 */
class PayloadContractTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENUM_KEYS = ['status', 'priority', 'channel', 'role', 'risk_level', 'direction', 'source'];

    private User $user;

    private Organization $organization;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);

        $this->organization = Organization::factory()->create();
        $planId = Plan::query()->where('slug', 'escritorio')->value('id');
        $this->organization->update(['plan_id' => $planId]);
        $this->organization->subscription?->update(['plan_id' => $planId]);

        $this->user = User::factory()->create();
        $member = OrganizationMember::factory()->create([
            'organization_id' => $this->organization->id,
            'user_id' => $this->user->id,
            'role' => OrganizationMember::ROLE_ADMIN,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);

        $this->client = Client::factory()->create([
            'organization_id' => $this->organization->id,
            'primary_responsible_member_id' => $member->id,
            'access_policy' => Client::ACCESS_ALL_MEMBERS,
        ]);
        $this->client->responsibles()->attach($member->id, ['is_primary' => true]);

        $common = ['organization_id' => $this->organization->id, 'client_id' => $this->client->id];

        Task::factory()->create([...$common, 'assigned_to_member_id' => $member->id, 'due_at' => now()->addDays(3)->toDateString()]);
        Deadline::factory()->create([...$common, 'assigned_to_member_id' => $member->id]);
        CalendarEvent::factory()->create($common);
        Receivable::factory()->create([...$common, 'due_at' => now()->subDays(2)->toDateString(), 'status' => Receivable::STATUS_OPEN]);
        Contract::factory()->create($common);
        DocumentRequest::factory()->create($common);
        Ticket::factory()->create($common);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function internalPages(): array
    {
        return [
            'meu dia' => ['/plataforma/my-day'],
            'dashboard' => ['/plataforma/dashboard'],
            'clientes' => ['/plataforma/clients'],
            'tarefas' => ['/plataforma/tasks'],
            'prazos' => ['/plataforma/deadlines'],
            'agenda' => ['/plataforma/calendar'],
            'solicitações' => ['/plataforma/document-requests'],
            'financeiro' => ['/plataforma/finance'],
            'contratos' => ['/plataforma/contracts'],
            'portal' => ['/plataforma/portal'],
            'equipe' => ['/plataforma/team'],
            'auditoria' => ['/plataforma/audit'],
        ];
    }

    #[DataProvider('internalPages')]
    public function test_internal_pages_hand_presentable_data_to_the_frontend(string $uri): void
    {
        $props = $this->actingAs($this->user)
            ->withSession(['active_organization_id' => $this->organization->id])
            ->get($uri)
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame([], $this->violations($props, $uri), "Payload of {$uri} is not presentable.");
    }

    public function test_client_page_hands_presentable_data_to_the_frontend(): void
    {
        $props = $this->actingAs($this->user)
            ->withSession(['active_organization_id' => $this->organization->id])
            ->get("/plataforma/clients/{$this->client->id}")
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame([], $this->violations($props, 'clients.show'));
    }

    public function test_client_portal_pages_hand_presentable_data_to_the_frontend(): void
    {
        $access = ClientPortalAccess::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'password' => 'secret-pass-123',
            'password_set_at' => now(),
            'onboarding_completed_at' => now(),
        ]);

        foreach (['/client-portal', '/client-portal/finance', '/client-portal/documents', '/client-portal/tickets', '/client-portal/meetings'] as $uri) {
            $response = $this->actingAs($access, 'portal')->get($uri);

            if ($response->status() !== 200) {
                continue;
            }

            $this->assertSame([], $this->violations($response->viewData('page')['props'], $uri), "Portal payload of {$uri} is not presentable.");
        }
    }

    public function test_the_checker_catches_raw_values(): void
    {
        $violations = $this->violations(['rows' => [['due_at' => '05-12-2026', 'priority' => 'urgentissimo']]], 'fake');

        $this->assertCount(2, $violations);
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function violations(array $props, string $where): array
    {
        unset($props['labels'], $props['auth'], $props['flash'], $props['errors']);

        $found = [];
        $this->walk($props, '', $where, $found);

        return $found;
    }

    /**
     * @param  array<string|int, mixed>  $node
     * @param  list<string>  $found
     */
    private function walk(array $node, string $path, string $where, array &$found): void
    {
        foreach ($node as $key => $value) {
            $here = $path === '' ? (string) $key : "{$path}.{$key}";

            if (is_array($value)) {
                $this->walk($value, $here, $where, $found);

                continue;
            }

            if (! is_string($value) || $value === '' || ! is_string($key)) {
                continue;
            }

            if (preg_match('/(_at|_date|_end|_start)$/', $key) && ! preg_match('#^(\d{4}-\d{2}-\d{2}|\d{2}/\d{2}/\d{4})#', $value)) {
                $found[] = "{$where}: {$here} = '{$value}' is not an ISO or dd/mm/aaaa date";
            }

            if (in_array($key, self::ENUM_KEYS, true) && ! array_key_exists("{$key}_label", $node) && ! $this->known($value)) {
                $found[] = "{$where}: {$here} = '{$value}' has no label";
            }
        }
    }

    private function known(string $value): bool
    {
        foreach (Labels::groups() as $group) {
            if (Labels::has($group, $value)) {
                return true;
            }
        }

        return false;
    }
}
