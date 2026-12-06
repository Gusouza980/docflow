<?php

namespace App\Contracts;

use App\Exceptions\InfectedFileException;
use Illuminate\Http\UploadedFile;

interface VirusScanner
{
    /**
     * @throws InfectedFileException when the file is infected or cannot be verified
     */
    public function assertClean(UploadedFile $file): void;
}
