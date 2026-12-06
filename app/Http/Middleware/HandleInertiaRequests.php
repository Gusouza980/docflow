<?php

namespace App\Http\Middleware;

use App\Models\AutomationRule;
use App\Models\InternalReminder;
use App\Models\Lead;
use App\Models\OrganizationMember;
use App\Models\Plan;
use App\Models\Receivable;
use App\Models\User;
use App\Support\AuthArea;
use App\Support\Billing\OrganizationAccessibility;
use App\Support\Billing\PlanLimitChecker;
use App\Support\BuildsClientPortalDashboard;
use App\Support\Impersonation;
use App\Support\Labels;
use App\Support\WebOrganizationContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $isAdminArea = AuthArea::isAdmin($request);
        $user = $isAdminArea ? $request->user('admin') : $request->user('web');
        $webUser = $user instanceof User ? $user : null;
        $membership = ($webUser && ! $isAdminArea) ? app(WebOrganizationContext::class)->membership($request) : null;
        $impersonation = app(Impersonation::class)->share(
            $request,
            $isAdminArea ? null : $webUser,
            $membership?->organization,
        );

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $webUser ? [
                    'id' => $webUser->id,
                    'name' => $webUser->name,
                    'email' => $webUser->email,
                    'is_platform_admin' => $webUser->isPlatformAdmin(),
                ] : null,
                'impersonation' => $impersonation,
                'membership' => $membership ? [
                    'id' => $membership->id,
                    'role' => $membership->role,
                    'organization' => [
                        'id' => $membership->organization->id,
                        'name' => $membership->organization->name,
                    ],
                ] : null,
                'permissions' => $this->permissions($webUser, $membership),
                'plan_summary' => function () use ($webUser, $membership) {
                    if (! $webUser || ! $membership?->isAdmin() || ! Plan::query()->exists()) {
                        return null;
                    }

                    return app(PlanLimitChecker::class)->usageSummary($membership->organization);
                },
                'subscription_summary' => function () use ($membership) {
                    if (! $membership) {
                        return null;
                    }

                    return app(OrganizationAccessibility::class)->summaryFor($membership->organization);
                },
                'notifications' => [
                    'unread_count' => ($webUser && $membership)
                        ? InternalReminder::query()
                            ->where('organization_id', $membership->organization_id)
                            ->where('user_id', $webUser->id)
                            ->whereNull('read_at')
                            ->count()
                        : 0,
                ],
            ],
            'labels' => fn () => Labels::all(),
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
                'portal_url' => fn () => $request->session()->get('portal_url'),
                'whatsapp_url' => fn () => $request->session()->get('whatsapp_url'),
                'reset_url' => fn () => $request->session()->get('reset_url'),
            ],
            'portalAuth' => [
                'access' => auth('portal')->user() ? [
                    'name' => auth('portal')->user()->name,
                    'email' => auth('portal')->user()->email,
                    'client' => auth('portal')->user()->client?->display_name,
                ] : null,
            ],
            'portal' => function () {
                $access = auth('portal')->user();

                if (! $access) {
                    return null;
                }

                $access->loadMissing(['organization', 'client']);
                $dashboard = app(BuildsClientPortalDashboard::class);

                return [
                    'client' => [
                        'id' => $access->client->id,
                        'name' => $access->client->display_name,
                        'organization' => [
                            'id' => $access->organization->id,
                            'name' => $access->organization->name,
                        ],
                        'contact' => ['name' => $access->name, 'email' => $access->email],
                    ],
                    'nav' => $dashboard->navigationCounts($access),
                    'notifications' => [
                        'unread_count' => $dashboard->unreadAlertsCount($access),
                    ],
                ];
            },
        ];
    }

    /**
     * UI hints only: every flag asks the same policies the controllers enforce.
     *
     * @return array<string, bool>
     */
    private function permissions(?User $user, ?OrganizationMember $membership): array
    {
        if ($user === null || $membership === null) {
            return array_fill_keys([
                'can_manage_organization', 'can_write', 'can_access_crm', 'can_access_automations', 'can_access_finance', 'can_access_audit',
            ], false);
        }

        $gate = Gate::forUser($user);
        $limits = app(PlanLimitChecker::class);
        $plansExist = Plan::query()->exists();
        $feature = fn (string $name): bool => ! $plansExist || $limits->hasFeature($membership->organization, $name);

        return [
            'can_manage_organization' => $membership->isAdmin() || $membership->isManager(),
            'can_write' => $membership->role !== OrganizationMember::ROLE_READONLY,
            'can_access_crm' => $gate->allows('viewAny', Lead::class) && $plansExist && $feature('crm'),
            'can_access_automations' => $gate->allows('viewAny', AutomationRule::class) && $plansExist && $feature('automations'),
            'can_access_finance' => $gate->allows('viewAny', Receivable::class),
            'can_access_audit' => ($membership->isAdmin() || $membership->isManager()) && $feature('audit'),
        ];
    }
}
