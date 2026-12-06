<?php

namespace App\Http\Middleware;

use App\Models\ClientPortalAccess;
use App\Support\Portal\PortalAccessGuard;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Portal API requests carry a Sanctum token issued by POST /api/v1/portal/auth/login.
 * Only tokens with the `portal` ability that belong to an access that is still
 * allowed to use the portal (plan, organization status, onboarding) get through.
 */
class EnsurePortalApiAccess
{
    public function __construct(private PortalAccessGuard $guard) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response|JsonResponse
    {
        $access = $request->user();

        if (! $access instanceof ClientPortalAccess || ! $access->tokenCan('portal')) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        $reason = $this->guard->denialReason($access);

        if ($reason !== null) {
            return response()->json(['message' => $this->guard->message($access, $reason)], Response::HTTP_FORBIDDEN);
        }

        if ($access->last_used_at === null || $access->last_used_at->lt(now()->subMinutes(5))) {
            $access->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
