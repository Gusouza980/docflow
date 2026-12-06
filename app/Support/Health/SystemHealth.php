<?php

namespace App\Support\Health;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Answers "is the background machinery alive?": the scheduler (heartbeat every minute)
 * and the queue (backlog age and failures). Exposed through `docflow:health`
 * and `GET /health/status` for an external uptime monitor.
 */
class SystemHealth
{
    public const HEARTBEAT_KEY = 'docflow:scheduler:last-beat';

    public function beat(): void
    {
        Cache::forever(self::HEARTBEAT_KEY, now()->timestamp);
    }

    /**
     * @return array{ok: bool, scheduler: array<string, mixed>, queue: array<string, mixed>, issues: list<string>}
     */
    public function snapshot(): array
    {
        $issues = [];

        $lastBeat = Cache::get(self::HEARTBEAT_KEY);
        $beatAge = $lastBeat === null ? null : now()->timestamp - (int) $lastBeat;
        $maxBeatAge = (int) config('docflow.health.scheduler_max_age_seconds');

        if ($this->monitorsBackground() && ($beatAge === null || $beatAge > $maxBeatAge)) {
            $issues[] = $beatAge === null
                ? 'O agendador nunca registrou atividade (schedule:run não está rodando).'
                : "O agendador está parado há {$beatAge}s (limite {$maxBeatAge}s).";
        }

        $queue = $this->queueStats();

        if ($queue['failed'] > (int) config('docflow.health.max_failed_jobs')) {
            $issues[] = "{$queue['failed']} jobs falharam.";
        }

        if ($queue['oldest_pending_seconds'] !== null && $queue['oldest_pending_seconds'] > (int) config('docflow.health.queue_max_age_seconds')) {
            $issues[] = "Há jobs esperando há {$queue['oldest_pending_seconds']}s: o worker da fila pode estar parado.";
        }

        return [
            'ok' => $issues === [],
            'scheduler' => ['last_beat_age_seconds' => $beatAge],
            'queue' => $queue,
            'issues' => $issues,
        ];
    }

    /**
     * @return array{pending: int, failed: int, oldest_pending_seconds: int|null}
     */
    private function queueStats(): array
    {
        $pending = 0;
        $oldest = null;

        if (config('queue.default') === 'database') {
            $pending = DB::table(config('queue.connections.database.table', 'jobs'))->count();
            $createdAt = DB::table(config('queue.connections.database.table', 'jobs'))->min('created_at');
            $oldest = $createdAt ? max(0, now()->timestamp - (int) $createdAt) : null;
        }

        return [
            'pending' => $pending,
            'failed' => DB::table('failed_jobs')->count(),
            'oldest_pending_seconds' => $oldest,
        ];
    }

    private function monitorsBackground(): bool
    {
        return in_array((string) config('app.env'), ['production', 'staging'], true) || (bool) config('docflow.health.monitor_background');
    }
}
