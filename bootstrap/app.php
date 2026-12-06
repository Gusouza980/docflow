<?php

use App\Exceptions\PlanFeatureUnavailableException;
use App\Exceptions\PlanLimitExceededException;
use App\Http\Middleware\DenyWhenImpersonating;
use App\Http\Middleware\EnsureOrganizationAccessible;
use App\Http\Middleware\EnsureOrganizationIsActive;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsurePortalApiAccess;
use App\Http\Middleware\EnsurePortalAuthenticated;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectAdminAwayFromTenant;
use App\Http\Middleware\RedirectIfAdminAuthenticated;
use App\Http\Middleware\RedirectIfPortalAuthenticated;
use App\Http\Middleware\RejectPlatformAdminFromTenantApi;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\RestrictImpersonation;
use App\Support\AuthArea;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: env('TRUSTED_PROXIES') ? array_map('trim', explode(',', (string) env('TRUSTED_PROXIES'))) : '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if (AuthArea::isAdmin($request)) {
                return route('admin.login');
            }

            if ($request->is('portal/*') || $request->is('client-portal') || $request->is('client-portal/*')) {
                return route('portal.login');
            }

            return route('login');
        });

        $middleware->redirectUsersTo(function (Request $request): string {
            if (AuthArea::isAdmin($request)) {
                return route('admin.dashboard');
            }

            return route('dashboard');
        });

        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);
        $middleware->throttleApi();

        $middleware->alias([
            'active.organization' => EnsureOrganizationIsActive::class,
            'org.accessible' => EnsureOrganizationAccessible::class,
            'portal.auth' => EnsurePortalAuthenticated::class,
            'portal.api' => EnsurePortalApiAccess::class,
            'portal.guest' => RedirectIfPortalAuthenticated::class,
            'platform.admin' => EnsurePlatformAdmin::class,
            'admin.guest' => RedirectIfAdminAuthenticated::class,
            'redirect.admin.away' => RedirectAdminAwayFromTenant::class,
            'deny.impersonation' => DenyWhenImpersonating::class,
            'impersonation.restrict' => RestrictImpersonation::class,
            'two-factor.required' => RequireTwoFactor::class,
            'reject.platform.admin.api' => RejectPlatformAdminFromTenantApi::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/billing/*',
            'webhooks/tenant/asaas/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PlanLimitExceededException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'code' => 'plan_limit_exceeded',
                    'metric' => $exception->metric,
                    'limit' => $exception->limit,
                    'current' => $exception->current,
                ], 422);
            }

            return back()->with('error', $exception->getMessage());
        });

        $exceptions->render(function (PlanFeatureUnavailableException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'code' => 'plan_feature_unavailable',
                    'feature' => $exception->feature,
                ], 403);
            }

            return redirect()
                ->route('organizations.plan.show')
                ->with('error', $exception->getMessage());
        });
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('docflow:heartbeat')
            ->everyMinute();

        $schedule->command('finance:generate-recurring-receivables')
            ->dailyAt('06:00')
            ->withoutOverlapping();

        $schedule->command('reports:run-schedules')
            ->dailyAt('07:00')
            ->withoutOverlapping();

        $schedule->command('finance:notify-overdue-receivables')
            ->dailyAt('08:00')
            ->withoutOverlapping();

        $schedule->command('finance:mark-delinquent-clients')
            ->dailyAt('08:30')
            ->withoutOverlapping();

        $schedule->command('subscriptions:expire-trials')
            ->dailyAt('06:00')
            ->withoutOverlapping();

        $schedule->command('subscriptions:apply-grace-expiry')
            ->dailyAt('06:15')
            ->withoutOverlapping();

        $schedule->command('billing:generate-invoices')
            ->dailyAt('06:30')
            ->withoutOverlapping();

        $schedule->command('billing:mark-overdue-invoices')
            ->dailyAt('06:45')
            ->withoutOverlapping();

        $schedule->command('billing:notify-trial-ending')
            ->dailyAt('09:00')
            ->withoutOverlapping();

        $schedule->command('automations:dispatch-due')
            ->dailyAt('07:30')
            ->withoutOverlapping();

        $schedule->command('documents:generate-monthly-packages')
            ->dailyAt('07:45')
            ->withoutOverlapping();
    })->create();
