<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Support\TwoFactor\Totp;
use App\Support\TwoFactor\TwoFactorManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_totp_matches_the_rfc_6238_reference_vector(): void
    {
        $totp = new Totp;
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // ASCII "12345678901234567890"

        $this->assertSame('287082', $totp->codeAt($secret, 59));
        $this->assertSame('081804', $totp->codeAt($secret, 1111111109));
        $this->assertNotNull($totp->verify($secret, '287082', 59));
        $this->assertNull($totp->verify($secret, '000000', 59));
        $this->assertNull($totp->verify($secret, 'abcdef', 59));
    }

    private function enrolled(bool $platformAdmin = false): array
    {
        $user = User::factory()->create(['is_platform_admin' => $platformAdmin]);

        if (! $platformAdmin) {
            OrganizationMember::factory()->create([
                'organization_id' => Organization::factory()->create()->id,
                'user_id' => $user->id,
                'role' => OrganizationMember::ROLE_ADMIN,
                'status' => OrganizationMember::STATUS_ACTIVE,
            ]);
        }

        $manager = app(TwoFactorManager::class);
        $secret = $manager->begin($user);
        $codes = $manager->confirm($user, app(Totp::class)->codeAt($secret, now()->timestamp));

        return [$user->fresh(), $secret, $codes];
    }

    public function test_enrolment_needs_a_valid_code_and_hands_out_recovery_codes(): void
    {
        $user = User::factory()->create();
        $manager = app(TwoFactorManager::class);
        $secret = $manager->begin($user);

        $this->assertNull($manager->confirm($user->fresh(), '123456'));
        $this->assertFalse($manager->isEnabled($user->fresh()));

        $codes = $manager->confirm($user->fresh(), app(Totp::class)->codeAt($secret, now()->timestamp));

        $this->assertCount(8, $codes);
        $this->assertTrue($manager->isEnabled($user->fresh()));
    }

    public function test_login_with_two_factor_goes_through_a_challenge(): void
    {
        [$user, $secret] = $this->enrolled();

        $this->post('/plataforma/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/plataforma/two-factor');
        $this->assertGuest('web');

        $this->post('/plataforma/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest('web');

        // The code used to enrol is spent; the next time step is the first fresh one.
        $this->travel(30)->seconds();
        $this->post('/plataforma/two-factor', ['code' => app(Totp::class)->codeAt($secret, now()->timestamp)])
            ->assertRedirect();
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_a_code_cannot_be_replayed(): void
    {
        [$user, $secret] = $this->enrolled();

        $this->post('/plataforma/login', ['email' => $user->email, 'password' => 'password']);
        // Same time step as the confirmation code: refused.
        $this->post('/plataforma/two-factor', ['code' => app(Totp::class)->codeAt($secret, now()->timestamp)])->assertSessionHasErrors('code');
        $this->assertGuest('web');
    }

    public function test_recovery_codes_work_once(): void
    {
        [$user, , $codes] = $this->enrolled();

        $this->post('/plataforma/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/plataforma/two-factor', ['code' => $codes[0]])->assertRedirect();
        $this->assertAuthenticatedAs($user, 'web');

        auth('web')->logout();
        $this->post('/plataforma/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/plataforma/two-factor', ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest('web');
    }

    public function test_the_platform_admin_login_has_the_same_second_step(): void
    {
        [$admin, $secret] = $this->enrolled(platformAdmin: true);

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/two-factor');
        $this->assertGuest('admin');

        $this->travel(30)->seconds();
        $this->post('/admin/two-factor', ['code' => app(Totp::class)->codeAt($secret, now()->timestamp)])->assertRedirect();
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_enforcement_sends_office_admins_to_enrol_first(): void
    {
        config(['docflow.two_factor.require_office_admin' => true]);
        $user = User::factory()->create();
        OrganizationMember::factory()->create([
            'organization_id' => Organization::factory()->create()->id,
            'user_id' => $user->id,
            'role' => OrganizationMember::ROLE_ADMIN,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)->get('/plataforma/clients')->assertRedirect('/plataforma/security');
        $this->actingAs($user)->get('/plataforma/security')->assertOk();
    }

    public function test_disabling_needs_the_password_and_is_blocked_when_enforced(): void
    {
        [$user] = $this->enrolled();

        $this->actingAs($user)->delete('/plataforma/security', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertTrue(app(TwoFactorManager::class)->isEnabled($user->fresh()));

        config(['docflow.two_factor.require_office_admin' => true]);
        $this->actingAs($user)->delete('/plataforma/security', ['password' => 'password'])->assertSessionHas('error');
        $this->assertTrue(app(TwoFactorManager::class)->isEnabled($user->fresh()));

        config(['docflow.two_factor.require_office_admin' => false]);
        $this->actingAs($user)->delete('/plataforma/security', ['password' => 'password'])->assertSessionHas('status');
        $this->assertFalse(app(TwoFactorManager::class)->isEnabled($user->fresh()));
    }

    public function test_secrets_are_encrypted_and_hidden(): void
    {
        [$user, $secret] = $this->enrolled();

        $this->assertNotSame($secret, $user->getRawOriginal('two_factor_secret'));
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
    }

    public function test_production_password_policy_is_strict(): void
    {
        $this->app['env'] = 'production';
        $rule = Password::default();

        $validator = validator(['p' => 'curta1A'], ['p' => [$rule]]);
        $this->assertTrue($validator->fails());

        $validator = validator(['p' => 'semnumeroAAAAAA'], ['p' => [Password::min(10)->letters()->mixedCase()->numbers()]]);
        $this->assertTrue($validator->fails());
    }
}
