<?php

namespace Tests\Feature;

use App\Contracts\VirusScanner;
use App\Exceptions\InfectedFileException;
use App\Exceptions\PlanLimitExceededException;
use App\Models\Client;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Plan;
use App\Models\User;
use App\Support\Billing\PlanLimitChecker;
use App\Support\Files\FileVault;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FileVaultTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        $this->organization = Organization::factory()->create();
        $planId = Plan::query()->where('slug', 'profissional')->value('id');
        $this->organization->update(['plan_id' => $planId]);
        $this->organization->subscription?->update(['plan_id' => $planId]);
    }

    public function test_files_go_to_the_configured_disk_and_keep_their_disk_name(): void
    {
        Storage::fake('archive');
        config(['docflow.files.disk' => 'archive']);

        $stored = app(FileVault::class)->store($this->organization, UploadedFile::fake()->create('contrato.pdf', 10, 'application/pdf'), 'documents/1');

        $this->assertSame('archive', $stored->disk);
        $this->assertStringStartsWith("organizations/{$this->organization->id}/documents/1/", $stored->path);
        Storage::disk('archive')->assertExists($stored->path);
        $this->assertSame('contrato.pdf', $stored->originalName);
        $this->assertSame(64, strlen($stored->hash));
    }

    public function test_an_infected_file_is_refused_and_nothing_is_written(): void
    {
        Storage::fake('local');
        $this->app->instance(VirusScanner::class, new class implements VirusScanner
        {
            public function assertClean(UploadedFile $file): void
            {
                throw new InfectedFileException($file->getClientOriginalName());
            }
        });

        try {
            app(FileVault::class)->store($this->organization, UploadedFile::fake()->create('virus.pdf', 10), 'documents/1');
            $this->fail('The upload should have been refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('file', $exception->errors());
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_plan_storage_quota_applies_to_every_upload(): void
    {
        Storage::fake('local');
        $this->organization->planOverrides()->create(['limits' => ['max_storage_mb' => 1], 'reason' => 'teste', 'created_by_user_id' => User::factory()->create()->id]);

        $this->expectException(PlanLimitExceededException::class);

        app(FileVault::class)->store($this->organization, UploadedFile::fake()->create('grande.pdf', 3000), 'documents/1');
    }

    public function test_the_api_upload_path_is_scanned_too(): void
    {
        Storage::fake('local');
        $this->app->instance(VirusScanner::class, new class implements VirusScanner
        {
            public function assertClean(UploadedFile $file): void
            {
                throw new InfectedFileException($file->getClientOriginalName());
            }
        });

        $user = User::factory()->create();
        $member = OrganizationMember::factory()->create(['organization_id' => $this->organization->id, 'user_id' => $user->id, 'role' => OrganizationMember::ROLE_ADMIN, 'status' => OrganizationMember::STATUS_ACTIVE]);
        $client = Client::factory()->create(['organization_id' => $this->organization->id, 'primary_responsible_member_id' => $member->id]);

        Sanctum::actingAs($user);

        $this->withHeader('X-Organization-Id', (string) $this->organization->id)
            ->postJson('/api/v1/documents', [
                'client_id' => $client->id,
                'title' => 'Contrato',
                'file' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('document_versions', 0);
    }

    public function test_an_empty_plan_catalogue_closes_features_in_production_instead_of_opening_them(): void
    {
        $this->organization->subscription()->delete();
        $this->organization->update(['plan_id' => null]);
        Plan::query()->delete();

        $limits = app(PlanLimitChecker::class);

        $this->assertFalse(Plan::enforced());
        $this->app['env'] = 'production';
        $this->assertTrue(Plan::enforced());
        $this->assertFalse($limits->hasFeature($this->organization->fresh(), 'portal'));
    }
}
