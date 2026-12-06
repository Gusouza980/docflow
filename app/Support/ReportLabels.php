<?php

namespace App\Support;

class ReportLabels
{
    /**
     * @var array<string, string>
     */
    private const SEVERITIES = [
        'danger' => 'Alta',
        'warning' => 'Média',
        'info' => 'Informativa',
    ];

    /**
     * @var array<string, string>
     */
    private const REPORT_TYPES = [
        'overview' => 'Visão geral operacional',
        'productivity' => 'Produtividade da equipe',
        'documents' => 'Documentos e solicitações',
        'finance' => 'Relatório financeiro',
        'client_monthly' => 'Relatório mensal do cliente',
    ];

    public static function reportType(string $type): string
    {
        return self::REPORT_TYPES[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    public static function status(?string $status): string
    {
        if ($status === null || $status === '') {
            return '—';
        }

        return Labels::label('status', $status);
    }

    public static function severity(?string $severity): string
    {
        if ($severity === null || $severity === '') {
            return '—';
        }

        return self::SEVERITIES[$severity] ?? ucfirst($severity);
    }

    public static function money(?int $cents): string
    {
        if ($cents === null) {
            return '—';
        }

        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    public static function number(int|float|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        return number_format((float) $value, 0, ',', '.');
    }

    public static function text(?string $value, string $fallback = '—'): string
    {
        if ($value === null || trim($value) === '') {
            return $fallback;
        }

        return $value;
    }

    public static function period(?string $start, ?string $end): string
    {
        $startLabel = DisplayFormat::date($start) ?? '—';
        $endLabel = DisplayFormat::date($end) ?? '—';

        return "{$startLabel} a {$endLabel}";
    }
}
