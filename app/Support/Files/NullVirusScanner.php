<?php

namespace App\Support\Files;

use App\Contracts\VirusScanner;
use Illuminate\Http\UploadedFile;

/** Used when no scanner is configured (local and test environments). */
class NullVirusScanner implements VirusScanner
{
    public function assertClean(UploadedFile $file): void {}
}
