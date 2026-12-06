<?php

namespace App\Http\Middleware;

use App\Support\Portal\PortalAccessGuard;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalAuthenticated
{
    public function __construct(private PortalAccessGuard $guard) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! auth('portal')->check()) {
            return redirect()->route('portal.login');
        }

        $access = auth('portal')->user();
        $reason = $this->guard->denialReason($access);

        if ($reason === PortalAccessGuard::ONBOARDING_PENDING) {
            return redirect()->route('client-portal.onboarding');
        }

        if ($reason !== null) {
            auth('portal')->logout();

            return redirect()
                ->route('portal.login')
                ->with('error', $this->guard->message($access, $reason));
        }

        return $next($request);
    }
}
