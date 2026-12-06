<?php

namespace App\Http\Middleware;

use App\Actions\Platform\StopImpersonation;
use App\Support\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While a platform admin is "viewing as the owner" the session is read-only and
 * time-boxed. Only the routes listed in docflow.impersonation.allowed_writes may change state.
 */
class RestrictImpersonation
{
    public function __construct(
        private Impersonation $impersonation,
        private StopImpersonation $stopImpersonation,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->impersonation->isActive($request)) {
            return $next($request);
        }

        if ($this->impersonation->isExpired($request)) {
            return $this->stopImpersonation
                ->execute($request)
                ->with('error', 'A sessão de suporte expirou e foi encerrada. Inicie outra se precisar continuar.');
        }

        $routeName = $request->route()?->getName();

        if (! $request->isMethodSafe() && ! in_array($routeName, config('docflow.impersonation.allowed_writes', []), true)) {
            abort(Response::HTTP_FORBIDDEN, 'Durante a impersonação o acesso é somente leitura.');
        }

        return $next($request);
    }
}
