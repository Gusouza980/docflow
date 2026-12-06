<?php

namespace App\Console\Commands;

use App\Support\Health\SystemHealth;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class DocflowHealthCommand extends Command
{
    protected $signature = 'docflow:health';

    protected $description = 'Valida fila, e-mail, agendador e jobs falhos (staging/produção)';

    public function handle(): int
    {
        $issues = $this->collectIssues();

        if ($issues === []) {
            $this->components->info('Docflow: configuração de fila e e-mail OK.');

            return self::SUCCESS;
        }

        foreach ($issues as $issue) {
            $this->components->error($issue);
        }

        return self::FAILURE;
    }

    /**
     * @return array<int, string>
     */
    public function collectIssues(): array
    {
        $issues = [];
        $environment = (string) config('app.env');
        $isProductionLike = in_array($environment, ['production', 'staging'], true);

        if ($isProductionLike && config('mail.default') === 'log') {
            $issues[] = 'MAIL_MAILER não pode ser "log" em produção/staging.';
        }

        if ($isProductionLike && config('queue.default') === 'sync') {
            $issues[] = 'QUEUE_CONNECTION não pode ser "sync" em produção/staging.';
        }

        if (blank(config('mail.from.address'))) {
            $issues[] = 'MAIL_FROM_ADDRESS não está configurado.';
        }

        $queueConnection = (string) config('queue.default');

        try {
            if ($queueConnection === 'database') {
                DB::connection(config('queue.connections.database.connection'))->table('jobs')->limit(1)->count();
            } else {
                Queue::connection($queueConnection);
            }
        } catch (\Throwable $exception) {
            $issues[] = 'Falha ao validar fila ('.$queueConnection.'): '.$exception->getMessage();
        }

        if ($environment === 'production') {
            $issues = [...$issues, ...$this->productionHardeningIssues()];
        }

        foreach (app(SystemHealth::class)->snapshot()['issues'] as $issue) {
            $issues[] = $issue;
        }

        return $issues;
    }

    /**
     * Settings that are fine locally but unsafe in production.
     *
     * @return list<string>
     */
    private function productionHardeningIssues(): array
    {
        $issues = [];

        if (config('app.debug')) {
            $issues[] = 'APP_DEBUG está ligado em produção.';
        }

        if (config('session.secure') !== true) {
            $issues[] = 'SESSION_SECURE_COOKIE deve ser true em produção.';
        }

        if (blank(config('docflow.trusted_proxies'))) {
            $issues[] = 'TRUSTED_PROXIES não está definido: qualquer proxy é considerado confiável.';
        }

        if (config('docflow.files.disk') === 'local') {
            $issues[] = 'DOCFLOW_FILES_DISK=local: os arquivos ficam no disco da instância. Use s3.';
        }

        if (! config('docflow.files.clamav.enabled')) {
            $issues[] = 'CLAMAV_ENABLED está desligado: uploads não passam por antivírus.';
        }

        if (! config('docflow.two_factor.require_platform_admin')) {
            $issues[] = 'DOCFLOW_REQUIRE_2FA_PLATFORM_ADMIN deve estar ligado em produção.';
        }

        return $issues;
    }
}
