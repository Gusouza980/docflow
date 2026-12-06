<?php

namespace Tests\Feature;

use App\Console\Commands\DocflowHealthCommand;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DocflowHealthCommandTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_health_passes_in_local_environment(): void
    {
        config([
            'app.env' => 'local',
            'mail.default' => 'smtp',
            'queue.default' => 'database',
            'mail.from.address' => 'noreply@docflow.test',
        ]);

        $this->artisan('docflow:health')->assertSuccessful();
    }

    public function test_health_fails_when_production_uses_log_mailer(): void
    {
        config([
            'app.env' => 'production',
            'mail.default' => 'log',
            'queue.default' => 'database',
            'mail.from.address' => 'noreply@docflow.test',
        ]);

        $this->artisan('docflow:health')->assertFailed();
    }

    public function test_health_fails_when_production_uses_sync_queue(): void
    {
        config([
            'app.env' => 'production',
            'mail.default' => 'smtp',
            'queue.default' => 'sync',
            'mail.from.address' => 'noreply@docflow.test',
        ]);

        $this->artisan('docflow:health')->assertFailed();
    }

    public function test_production_reports_unsafe_defaults(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => true,
            'session.secure' => false,
            'docflow.trusted_proxies' => null,
            'docflow.files.disk' => 'local',
            'docflow.files.clamav.enabled' => false,
            'docflow.two_factor.require_platform_admin' => false,
            'mail.default' => 'smtp',
            'queue.default' => 'database',
        ]);

        $issues = (new DocflowHealthCommand)->collectIssues();
        $text = implode("\n", $issues);

        foreach (['APP_DEBUG', 'SESSION_SECURE_COOKIE', 'TRUSTED_PROXIES', 'DOCFLOW_FILES_DISK', 'CLAMAV_ENABLED', 'DOCFLOW_REQUIRE_2FA_PLATFORM_ADMIN'] as $setting) {
            $this->assertStringContainsString($setting, $text);
        }
    }
}
