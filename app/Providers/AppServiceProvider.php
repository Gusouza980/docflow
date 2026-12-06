<?php

namespace App\Providers;

use App\Billing\Asaas\AsaasClient;
use App\Billing\AsaasBillingGateway;
use App\Billing\ManualBillingGateway;
use App\Contracts\Billing\BillingGateway;
use App\Contracts\Mail\TransactionalMailer;
use App\Contracts\VirusScanner;
use App\Mail\LaravelTransactionalMailer;
use App\Mail\LogTransactionalMailer;
use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\CalendarEventParticipant;
use App\Models\Contract;
use App\Models\Deadline;
use App\Models\DocumentRequest;
use App\Models\GeneratedReport;
use App\Models\Proposal;
use App\Models\Receivable;
use App\Models\Task;
use App\Models\User;
use App\Observers\AnnouncementObserver;
use App\Observers\CalendarEventObserver;
use App\Observers\CalendarEventParticipantObserver;
use App\Observers\ContractObserver;
use App\Observers\DeadlineObserver;
use App\Observers\DocumentRequestObserver;
use App\Observers\GeneratedReportObserver;
use App\Observers\ProposalObserver;
use App\Observers\ReceivableObserver;
use App\Observers\TaskObserver;
use App\Support\Files\ClamAvScanner;
use App\Support\Files\NullVirusScanner;
use App\Support\OrganizationContext;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(OrganizationContext::class);

        $this->app->singleton(VirusScanner::class, function (): VirusScanner {
            $config = config('docflow.files.clamav');

            return $config['enabled']
                ? new ClamAvScanner($config['host'], $config['port'], $config['timeout'], $config['fail_open'])
                : new NullVirusScanner;
        });

        $this->app->singleton(AsaasClient::class);

        $this->app->singleton(BillingGateway::class, function ($app): BillingGateway {
            return match (config('docflow.billing.driver', 'manual')) {
                'asaas' => $app->make(AsaasBillingGateway::class),
                default => new ManualBillingGateway,
            };
        });

        $this->app->singleton(TransactionalMailer::class, function (): TransactionalMailer {
            if (config('mail.default') === 'log') {
                return new LogTransactionalMailer;
            }

            return new LaravelTransactionalMailer;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Surface N+1 queries while developing, without ever breaking a request.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
            Log::warning('Lazy loading detected (N+1)', ['model' => $model::class, 'relation' => $relation]);
        });

        Task::observe(TaskObserver::class);
        Deadline::observe(DeadlineObserver::class);
        CalendarEvent::observe(CalendarEventObserver::class);
        CalendarEventParticipant::observe(CalendarEventParticipantObserver::class);
        DocumentRequest::observe(DocumentRequestObserver::class);
        Receivable::observe(ReceivableObserver::class);
        Contract::observe(ContractObserver::class);
        GeneratedReport::observe(GeneratedReportObserver::class);
        Announcement::observe(AnnouncementObserver::class);
        Proposal::observe(ProposalObserver::class);

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Strong passwords where it matters; local and test keep the Laravel minimum.
        Password::defaults(fn () => app()->isProduction()
            ? Password::min(10)->letters()->mixedCase()->numbers()->uncompromised()
            : Password::min(8));

        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(5)->by('login:'.$request->ip().'|'.$email),
                Limit::perMinute(30)->by('login-ip:'.$request->ip()),
                // Slows distributed guessing against a single account, from any address.
                Limit::perHour(20)->by('login-account:'.$email),
            ];
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('portal-api', function (Request $request) {
            $token = (string) ($request->bearerToken() ?: $request->header('X-Portal-Token'));

            return Limit::perMinute(60)->by('portal-api:'.($token !== '' ? hash('sha256', $token) : $request->ip()));
        });

        RateLimiter::for('portal-write', function (Request $request) {
            $access = $request->user('portal');

            return Limit::perMinute(20)->by('portal-write:'.($access?->getAuthIdentifier() ?: $request->ip()));
        });

        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            if ($notifiable instanceof User && $notifiable->isPlatformAdmin()) {
                return url(route('admin.password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]));
            }

            $email = $notifiable instanceof User
                ? $notifiable->getEmailForPasswordReset()
                : (string) $notifiable->email;

            return url(route('password.reset', [
                'token' => $token,
                'email' => $email,
            ]));
        });
    }
}
