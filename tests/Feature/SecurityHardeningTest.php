<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientPortalAccess;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    /**
     * @return array{0: string, 1: ClientPortalAccess, 2: Organization}
     */
    private function portalAccess(string $planSlug = 'profissional', bool $onboarded = true): array
    {
        $organization = Organization::factory()->create();
        $plan = Plan::query()->where('slug', $planSlug)->firstOrFail();

        Subscription::query()->updateOrCreate(
            ['organization_id' => $organization->id],
            [
                'plan_id' => $plan->id,
                'status' => Subscription::STATUS_ACTIVE,
                'billing_provider' => 'manual',
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
            ],
        );

        $client = Client::factory()->create(['organization_id' => $organization->id]);
        ['plain' => $token, 'hash' => $hash] = ClientPortalAccess::makeToken();

        $access = ClientPortalAccess::factory()->create([
            'organization_id' => $organization->id,
            'client_id' => $client->id,
            'token_hash' => $hash,
            'password_set_at' => $onboarded ? now() : null,
            'password' => $onboarded ? 'secret-pass-123' : null,
        ]);

        return [$token, $access, $organization];
    }

    public function test_portal_api_serves_an_onboarded_access_on_a_plan_with_portal(): void
    {
        [$token] = $this->portalAccess();

        $this->getJson('/api/v1/portal/me', ['X-Portal-Token' => $token])->assertOk();
    }

    public function test_portal_api_rejects_access_that_did_not_finish_onboarding(): void
    {
        [$token] = $this->portalAccess(onboarded: false);

        $this->getJson('/api/v1/portal/me', ['X-Portal-Token' => $token])->assertForbidden();
    }

    public function test_portal_api_rejects_organization_on_plan_without_portal_feature(): void
    {
        [$token] = $this->portalAccess('essencial');

        $this->getJson('/api/v1/portal/me', ['X-Portal-Token' => $token])->assertForbidden();
    }

    public function test_portal_api_rejects_suspended_organization(): void
    {
        [$token, , $organization] = $this->portalAccess();
        $organization->update(['status' => Organization::STATUS_SUSPENDED]);

        $this->getJson('/api/v1/portal/me', ['X-Portal-Token' => $token])->assertForbidden();
    }

    public function test_portal_api_rejects_unknown_token(): void
    {
        $this->getJson('/api/v1/portal/me', ['X-Portal-Token' => 'nope'])->assertUnauthorized();
    }

    public function test_portal_api_is_rate_limited_per_token(): void
    {
        [$token] = $this->portalAccess();

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/portal/me', ['X-Portal-Token' => $token])->assertOk();
        }

        $this->getJson('/api/v1/portal/me', ['X-Portal-Token' => $token])->assertStatus(429);
    }

    public function test_sanctum_tokens_expire_by_default(): void
    {
        $this->assertSame(720, config('sanctum.expiration'));
    }

    public function test_login_throttle_is_keyed_by_email_not_only_ip(): void
    {
        RateLimiter::clear('login');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'alice@example.com', 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'alice@example.com', 'password' => 'wrong'])
            ->assertStatus(429);

        $this->postJson('/api/v1/auth/login', ['email' => 'bob@example.com', 'password' => 'wrong'])
            ->assertUnprocessable();
    }

    public function test_manual_billing_webhook_is_refused_when_driver_is_not_manual(): void
    {
        config([
            'docflow.billing.driver' => 'asaas',
            'docflow.billing.webhook_secret' => 'secret',
        ]);

        $this->postJson('/webhooks/billing/manual', ['event_id' => 'evt-1'], ['X-Billing-Webhook-Secret' => 'secret'])
            ->assertUnauthorized();
    }

    public function test_billing_webhook_is_throttled(): void
    {
        config(['docflow.billing.driver' => 'asaas', 'docflow.billing.webhook_secret' => 'secret']);

        for ($i = 0; $i < 60; $i++) {
            $this->postJson('/webhooks/billing/manual', ['event_id' => "evt-{$i}"])->assertUnauthorized();
        }

        $this->postJson('/webhooks/billing/manual', ['event_id' => 'evt-x'])->assertStatus(429);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    public static function impersonationBlockedRoutes(): array
    {
        return [
            'cancelar assinatura' => ['post', '/plataforma/organizations/billing/cancel', []],
            'trocar plano' => ['post', '/plataforma/organizations/billing/change-plan', []],
            'convidar membro' => ['post', '/plataforma/organization-invitations', []],
            'exportar relatório' => ['post', '/plataforma/reports/export', []],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('impersonationBlockedRoutes')]
    public function test_sensitive_routes_are_forbidden_while_impersonating(string $method, string $uri, array $payload): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $owner = User::factory()->create(['is_platform_admin' => false]);
        $organization = Organization::factory()->create();
        OrganizationMember::factory()->create([
            'organization_id' => $organization->id,
            'user_id' => $owner->id,
            'role' => OrganizationMember::ROLE_ADMIN,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.organizations.impersonate', $organization))
            ->assertRedirect(route('dashboard'));

        $this->{$method}($uri, $payload)->assertForbidden();
    }

    public function test_gateway_update_and_organization_update_are_forbidden_while_impersonating(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $owner = User::factory()->create(['is_platform_admin' => false]);
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->create([
            'organization_id' => $organization->id,
            'user_id' => $owner->id,
            'role' => OrganizationMember::ROLE_ADMIN,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);
        $other = OrganizationMember::factory()->create([
            'organization_id' => $organization->id,
            'role' => OrganizationMember::ROLE_ASSISTANT,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.organizations.impersonate', $organization))
            ->assertRedirect(route('dashboard'));

        $this->put(route('organizations.payment-gateway.update', $organization), ['api_key' => 'x'])->assertForbidden();
        $this->patch(route('organizations.update', $organization), ['name' => 'Novo'])->assertForbidden();
        $this->patch(route('organization-members.suspend', $other))->assertForbidden();
        $this->patch(route('organization-members.reactivate', $other))->assertForbidden();

        $this->assertNotNull($member->id);
    }
}
