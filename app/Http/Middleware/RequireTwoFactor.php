<?php

namespace App\Http\Middleware;

use App\Models\OrganizationMember;
use App\Models\User;
use App\Support\AuthArea;
use App\Support\TwoFactor\TwoFactorManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When enforcement is turned on (docflow.two_factor.*), people with powerful accounts
 * must enrol before using anything but their security page.
 */
class RequireTwoFactor
{
    private const ALLOWED_ROUTES = ['security.show', 'security.start', 'security.confirm', 'security.destroy', 'admin.security.show', 'admin.security.start', 'admin.security.confirm', 'admin.security.destroy', 'logout', 'admin.logout', 'impersonation.stop'];

    public function __construct(private TwoFactorManager $twoFactor) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isAdminArea = AuthArea::isAdmin($request);
        $user = $request->user($isAdminArea ? 'admin' : 'web');

        if (! $user instanceof User || in_array($request->route()?->getName(), self::ALLOWED_ROUTES, true)) {
            return $next($request);
        }

        $required = $isAdminArea
            ? config('docflow.two_factor.require_platform_admin')
            : (config('docflow.two_factor.require_office_admin') && $this->isOfficeAdmin($user));

        if ($required && ! $this->twoFactor->isEnabled($user)) {
            return redirect()
                ->route($isAdminArea ? 'admin.security.show' : 'security.show')
                ->with('error', 'Ative a verificação em duas etapas para continuar.');
        }

        return $next($request);
    }

    private function isOfficeAdmin(User $user): bool
    {
        return OrganizationMember::query()
            ->where('user_id', $user->id)
            ->where('status', OrganizationMember::STATUS_ACTIVE)
            ->where('role', OrganizationMember::ROLE_ADMIN)
            ->exists();
    }
}
