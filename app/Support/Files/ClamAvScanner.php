<?php

namespace App\Support\Files;

use App\Contracts\VirusScanner;
use App\Exceptions\InfectedFileException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Streams the upload to a clamd daemon with the INSTREAM command.
 * When the daemon is unreachable the upload is refused (fail closed) unless
 * `docflow.files.clamav.fail_open` is set.
 */
class ClamAvScanner implements VirusScanner
{
    private const CHUNK = 8192;

    public function __construct(
        private string $host,
        private int $port,
        private int $timeoutSeconds,
        private bool $failOpen = false,
    ) {}

    public function assertClean(UploadedFile $file): void
    {
        $socket = @fsockopen($this->host, $this->port, $errorCode, $errorMessage, $this->timeoutSeconds);

        if ($socket === false) {
            Log::warning('ClamAV unreachable', ['host' => $this->host, 'error' => $errorMessage]);

            if ($this->failOpen) {
                return;
            }

            throw new InfectedFileException($file->getClientOriginalName(), 'Não foi possível verificar o arquivo agora. Tente novamente em instantes.');
        }

        stream_set_timeout($socket, $this->timeoutSeconds);
        fwrite($socket, "zINSTREAM\0");

        $handle = fopen($file->getRealPath(), 'rb');

        while (! feof($handle)) {
            $chunk = fread($handle, self::CHUNK);

            if ($chunk === false || $chunk === '') {
                break;
            }

            fwrite($socket, pack('N', strlen($chunk)).$chunk);
        }

        fclose($handle);
        fwrite($socket, pack('N', 0));

        $response = trim((string) stream_get_contents($socket));
        fclose($socket);

        if (! str_ends_with($response, 'OK')) {
            Log::warning('ClamAV rejected an upload', ['file' => $file->getClientOriginalName(), 'response' => $response]);

            throw new InfectedFileException($file->getClientOriginalName());
        }
    }
}
