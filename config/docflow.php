<?php

return [

    'finance' => [
        'overdue_portal_reminder_cooldown_days' => (int) env('DOCFLOW_FINANCE_REMINDER_COOLDOWN_DAYS', 7),
        'delinquent_after_days' => (int) env('DOCFLOW_FINANCE_DELINQUENT_DAYS', 30),
    ],

    /*
    | Impersonation is for support: read-only, time-boxed and always with a reason.
    | `allowed_writes` lists the only route names that may change data meanwhile.
    */
    'impersonation' => [
        'max_minutes' => (int) env('DOCFLOW_IMPERSONATION_MAX_MINUTES', 30),
        'allowed_writes' => ['impersonation.stop', 'logout'],
    ],

    'portal_api' => [
        // Lifetime of the bearer token a client receives from POST /api/v1/portal/auth/login.
        'token_minutes' => (int) env('DOCFLOW_PORTAL_API_TOKEN_MINUTES', 480),
    ],

    'files' => [
        // Disk for new uploads. Use "s3" in production (needs league/flysystem-aws-s3-v3).
        'disk' => env('DOCFLOW_FILES_DISK', 'local'),
        'clamav' => [
            'enabled' => (bool) env('CLAMAV_ENABLED', false),
            'host' => env('CLAMAV_HOST', 'clamav'),
            'port' => (int) env('CLAMAV_PORT', 3310),
            'timeout' => (int) env('CLAMAV_TIMEOUT', 10),
            // true = accept uploads when the scanner is down. Keep false in production.
            'fail_open' => (bool) env('CLAMAV_FAIL_OPEN', false),
        ],
    ],

    'two_factor' => [
        // Force enrolment (otherwise it is optional). Turn both on in production.
        'require_platform_admin' => (bool) env('DOCFLOW_REQUIRE_2FA_PLATFORM_ADMIN', false),
        'require_office_admin' => (bool) env('DOCFLOW_REQUIRE_2FA_OFFICE_ADMIN', false),
    ],

    'health' => [
        // Shared secret for GET /health/status (header X-Health-Token). Empty disables the endpoint.
        'token' => env('DOCFLOW_HEALTH_TOKEN'),
        'monitor_background' => (bool) env('DOCFLOW_HEALTH_MONITOR_BACKGROUND', false),
        'scheduler_max_age_seconds' => (int) env('DOCFLOW_HEALTH_SCHEDULER_MAX_AGE', 180),
        'queue_max_age_seconds' => (int) env('DOCFLOW_HEALTH_QUEUE_MAX_AGE', 600),
        'max_failed_jobs' => (int) env('DOCFLOW_HEALTH_MAX_FAILED_JOBS', 0),
    ],

    // Mirrors TRUSTED_PROXIES (read directly in bootstrap/app.php) so docflow:health can audit it.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'default_plan_slug' => env('DOCFLOW_DEFAULT_PLAN_SLUG', 'essencial'),

    'subscription' => [
        'default_trial_days' => (int) env('DOCFLOW_SUBSCRIPTION_TRIAL_DAYS', 14),
        'grace_days' => (int) env('DOCFLOW_SUBSCRIPTION_GRACE_DAYS', 7),
    ],

    'billing' => [
        'driver' => env('DOCFLOW_BILLING_DRIVER', 'manual'),
        'invoice_due_days' => (int) env('DOCFLOW_BILLING_INVOICE_DUE_DAYS', 7),
        // Sandbox: https://api-sandbox.asaas.com — Production: https://api.asaas.com
        'asaas_base_url' => env('ASAAS_BASE_URL', 'https://api-sandbox.asaas.com'),
        'asaas_api_key' => env('ASAAS_API_KEY'),
        'asaas_webhook_secret' => env('ASAAS_WEBHOOK_SECRET'),
        'asaas_billing_type' => env('ASAAS_BILLING_TYPE', 'UNDEFINED'),
        'webhook_secret' => env('DOCFLOW_BILLING_WEBHOOK_SECRET'),
    ],

    'plan_limits' => [
        'max_members' => ['label' => 'Membros da equipe', 'unit' => 'membros'],
        'max_clients' => ['label' => 'Clientes', 'unit' => 'clientes'],
        'max_storage_mb' => ['label' => 'Armazenamento', 'unit' => 'MB'],
        'max_portal_accesses' => ['label' => 'Acessos ao portal', 'unit' => 'acessos'],
    ],

    'plan_features' => [
        'portal' => 'Portal do cliente',
        'finance_advanced' => 'Financeiro avançado',
        'reports_scheduling' => 'Agendamento de relatórios',
        'audit' => 'Auditoria de ações',
        'automations' => 'Automações',
        'crm' => 'CRM e onboarding',
    ],

    /*
    | Minutes a person would typically spend doing the same work by hand.
    | Used only as a labeled estimate — never presented as measured time.
    */
    'automation_roi' => [
        'minutes_saved_per_action' => [
            'create_tasks_from_template' => 8,
            'create_document_request' => 6,
            'notify_organization_members' => 3,
            'send_message_template' => 4,
            'default' => 5,
        ],
    ],

];
