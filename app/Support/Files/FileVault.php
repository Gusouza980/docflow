<?php

namespace App\Support\Files;

use App\Contracts\VirusScanner;
use App\Exceptions\InfectedFileException;
use App\Models\Organization;
use App\Models\Plan;
use App\Support\Billing\PlanLimitChecker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The only way uploads reach storage: plan quota, virus scan, then the
 * configured disk (`docflow.files.disk`, "local" by default, "s3" in production).
 * Each stored record keeps its own disk name, so changing the default never
 * orphans older files.
 */
class FileVault
{
    public function __construct(
        private PlanLimitChecker $planLimitChecker,
        private VirusScanner $scanner,
    ) {}

    /**
     * @param  string  $directory  relative to the organization, e.g. "documents/12"
     */
    public function store(Organization $organization, UploadedFile $file, string $directory): StoredFile
    {
        if (Plan::enforced()) {
            $this->planLimitChecker->assertStorageWithinLimit($organization, (int) $file->getSize());
        }

        try {
            $this->scanner->assertClean($file);
        } catch (InfectedFileException $exception) {
            throw ValidationException::withMessages(['file' => [$exception->getMessage()]]);
        }

        $disk = (string) config('docflow.files.disk', 'local');
        $extension = $file->extension() ?: $file->getClientOriginalExtension();
        $storedName = Str::uuid()->toString().($extension ? ".{$extension}" : '');
        $directory = "organizations/{$organization->id}/".trim($directory, '/');

        $path = Storage::disk($disk)->putFileAs($directory, $file, $storedName);

        return new StoredFile(
            disk: $disk,
            path: (string) $path,
            storedName: $storedName,
            originalName: $file->getClientOriginalName(),
            mimeType: $file->getMimeType() ?: 'application/octet-stream',
            size: (int) $file->getSize(),
            hash: hash_file('sha256', $file->getRealPath()),
        );
    }
}
