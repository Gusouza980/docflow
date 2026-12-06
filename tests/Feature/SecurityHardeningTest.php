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
use Laravel\Sanctum\Sanctum;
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
     * @return array{0: ClientPortalAccess, 1: Organization}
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

        $access = ClientPortalAccess::factory()->create([
            'organization_id' => $organization->id,
            'client_id' => $client->id,
            'email' => 'cliente@example.com',
            'password_set_at' => $onboarded ? now() : null,
            'onboarding_completed_at' => $onboarded ? now() : null,
            'password' => $onboarded ? 'secret-pass-123' : null,
        ]);

        return [$access, $organization];
    }

    private function portalToken(): string
    {
        return $this->postJson('/api/v1/portal/auth/login', ['email' => 'cliente@example.com', 'password' => 'secret-pass-123'])
            ->assertOk()
            ->json('data.token');
    }

    public function test_portal_api_issues_an_expiring_token_after_a_password_login(): void
    {
        $this->portalAccess();

        $response = $this->postJson('/api/v1/portal/auth/login', ['email' => 'cliente@example.com', 'password' => 'secret-pass-123'])->assertOk();

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertNotNull($response->json('data.expires_at'));

        $this->getJson('/api/v1/portal/me', ['Authorization' => 'Bearer '.$response->json('data.token')])->assertOk();
    }

    public function test_portal_api_rejects_wrong_passwords_and_unfinished_onboarding(): void
    {
        $this->portalAccess();
        $this->postJson('/api/v1/portal/auth/login', ['email' => 'cliente@example.com', 'password' => 'wrong'])->assertUnprocessable();

        $this->portalAccess(onboarded: false);
        $this->postJson('/api/v1/portal/auth/login', ['email' => 'cliente@example.com', 'password' => ''])->assertUnprocessable();
    }

    public function test_the_invite_token_no_longer_opens_the_portal_api(): void
    {
        ['plain' => $plain, 'hash' => $hash] = ClientPortalAccess::makeToken();
        [$access] = $this->portalAccess();
        $access->update(['token_hash' => $hash]);

        $this->getJson('/api/v1/portal/me', ['X-Portal-Token' => $plain])->assertUnauthorized();
        $this->getJson('/api/v1/portal/me', ['Authorization' => 'Bearer '.$plain])->assertUnauthorized();
    }

    public function test_portal_api_login_is_refused_on_a_plan_without_the_portal_feature(): void
    {
        $this->portalAccess('essencial');

        $this->postJson('/api/v1/portal/auth/login', ['email' => 'cliente@example.com', 'password' => 'secret-pass-123'])->assertForbidden();
    }

    public function test_an_issued_token_stops_working_when_the_organization_is_suspended(): void
    {
        [, $organization] = $this->portalAccess();
        $token = $this->portalToken();

        $organization->update(['status' => Organization::STATUS_SUSPENDED]);

        $this->getJson('/api/v1/portal/me', ['Authorization' => "Bearer {$token}"])->assertForbidden();
    }

    public function test_a_revoked_access_loses_api_access_immediately(): void
    {
        [$access] = $this->portalAccess();
        $token = $this->portalToken();

        $access->revoke();

        $this->getJson('/api/v1/portal/me', ['Authorization' => "Bearer {$token}"])->assertForbidden();
    }

    public function test_portal_tokens_cannot_reach_the_internal_api_and_vice_versa(): void
    {
        $this->portalAccess();
        $token = $this->portalToken();

        $this->getJson('/api/v1/organizations', ['Authorization' => "Bearer {$token}"])->assertForbidden();

        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);
        $this->getJson('/api/v1/portal/me')->assertUnauthorized();
    }

    public function test_portal_api_logout_revokes_the_token(): void
    {
        $this->portalAccess();
        $token = $this->portalToken();

        $this->deleteJson('/api/v1/portal/auth/logout', [], ['Authorization' => "Bearer {$token}"])->assertNoContent();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/portal/me', ['Authorization' => "Bearer {$token}"])->assertUnauthorized();
    }

    public function test_portal_api_is_rate_limited_per_token(): void
    {
        $this->portalAccess();
        $token = $this->portalToken();

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/portal/me', ['Authorization' => "Bearer {$token}"])->assertOk();
        }

        $this->getJson('/api/v1/portal/me', ['Authorization' => "Bearer {$token}"])->assertStatus(429);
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
            ->post(route('admin.organizations.impersonate', $organization), ['reason' => 'Chamado de suporte 123'])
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
            ->post(route('admin.organizations.impersonate', $organization), ['reason' => 'Chamado de suporte 123'])
            ->assertRedirect(route('dashboard'));

        $this->put(route('organizations.payment-gateway.update', $organization), ['api_key' => 'x'])->assertForbidden();
        $this->patch(route('organizations.update', $organization), ['name' => 'Novo'])->assertForbidden();
        $this->patch(route('organization-members.suspend', $other))->assertForbidden();
        $this->patch(route('organization-members.reactivate', $other))->assertForbidden();

        $this->assertNotNull($member->id);
    }
}
