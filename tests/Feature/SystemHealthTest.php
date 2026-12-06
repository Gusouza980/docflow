<?php

namespace Tests\Feature;

use App\Support\Health\SystemHealth;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SystemHealthTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['docflow.health.monitor_background' => true, 'docflow.health.token' => 'secret-token']);
        Cache::forget(SystemHealth::HEARTBEAT_KEY);
    }

    public function test_a_fresh_heartbeat_is_healthy_and_a_stale_one_is_not(): void
    {
        $health = app(SystemHealth::class);

        $this->assertFalse($health->snapshot()['ok'], 'no heartbeat yet');

        $this->artisan('docflow:heartbeat')->assertSuccessful();
        $this->assertTrue($health->snapshot()['ok']);

        $this->travel(10)->minutes();
        $snapshot = $health->snapshot();

        $this->assertFalse($snapshot['ok']);
        $this->assertStringContainsString('parado', $snapshot['issues'][0]);
    }

    public function test_failed_jobs_and_a_stuck_queue_are_reported(): void
    {
        $this->artisan('docflow:heartbeat');
        config(['queue.default' => 'database']);

        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subHour()->timestamp, 'created_at' => now()->subHour()->timestamp]);
        DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()]);

        $snapshot = app(SystemHealth::class)->snapshot();

        $this->assertFalse($snapshot['ok']);
        $this->assertCount(2, $snapshot['issues']);
        $this->assertSame(1, $snapshot['queue']['failed']);
    }

    public function test_the_status_endpoint_needs_the_token_and_reflects_health(): void
    {
        $this->getJson('/health/status')->assertNotFound();
        $this->getJson('/health/status', ['X-Health-Token' => 'wrong'])->assertNotFound();

        $this->getJson('/health/status', ['X-Health-Token' => 'secret-token'])->assertStatus(503);

        $this->artisan('docflow:heartbeat');
        $this->getJson('/health/status', ['X-Health-Token' => 'secret-token'])->assertOk()->assertJsonPath('ok', true);
    }

    public function test_the_endpoint_is_off_without_a_configured_token(): void
    {
        config(['docflow.health.token' => null]);

        $this->getJson('/health/status')->assertNotFound();
    }

    public function test_the_heartbeat_is_scheduled_every_minute(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('docflow:heartbeat')->assertSuccessful();
    }
}
