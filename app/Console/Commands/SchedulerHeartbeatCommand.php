<?php

namespace App\Console\Commands;

use App\Support\Health\SystemHealth;
use Illuminate\Console\Command;

class SchedulerHeartbeatCommand extends Command
{
    protected $signature = 'docflow:heartbeat';

    protected $description = 'Marca que o agendador está rodando (lido por docflow:health e /health/status)';

    public function handle(SystemHealth $health): int
    {
        $health->beat();

        return self::SUCCESS;
    }
}
