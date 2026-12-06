<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Organizations\RecordAuditLog;
use App\Actions\Platform\RecordPlatformAuditLog;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuthArea;
use App\Support\TwoFactor\TwoFactorManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Second step of the login: the password was already accepted by the login controller,
 * which parked the user id in the session instead of signing them in.
 */
class TwoFactorChallengeController extends Controller
{
    public const SESSION_USER = 'two_factor.user_id';

    public const SESSION_REMEMBER = 'two_factor.remember';

    public static function begin(Request $request, User $user, bool $remember): void
    {
        $request->session()->put([self::SESSION_USER => $user->id, self::SESSION_REMEMBER => $remember]);
    }

    public function create(Request $request, string $guard = 'web'): Response|RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_USER)) {
            return redirect()->route($guard === 'admin' ? 'admin.login' : 'login');
        }

        return Inertia::render('Auth/TwoFactorChallenge', [
            'action' => $guard === 'admin' ? '/admin/two-factor' : '/plataforma/two-factor',
        ]);
    }

    public function store(Request $request, TwoFactorManager $twoFactor, RecordAuditLog $auditLog, RecordPlatformAuditLog $platformAuditLog, string $guard = 'web'): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:32']]);
        $user = User::query()->find($request->session()->get(self::SESSION_USER));

        if ($user === null || ($guard === 'admin') !== $user->isPlatformAdmin()) {
            $request->session()->forget([self::SESSION_USER, self::SESSION_REMEMBER]);

            throw ValidationException::withMessages(['code' => 'A sessão de login expirou. Entre novamente.']);
        }

        if (! $twoFactor->passes($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Código inválido. Use o código do aplicativo ou um código de recuperação.']);
        }

        $remember = (bool) $request->session()->pull(self::SESSION_REMEMBER, false);
        $request->session()->forget(self::SESSION_USER);

        Auth::guard($guard)->login($user, $remember);
        Auth::shouldUse($guard);
        $request->session()->regenerate();

        if ($guard === 'admin') {
            $platformAuditLog->execute(action: 'platform.auth.login', platformAdmin: $user, request: $request);

            return AuthArea::intendedWithin($request, '/admin', route('admin.dashboard', absolute: false));
        }

        $auditLog->execute('web.auth.login', $user, request: $request);

        return AuthArea::intendedWithin($request, '/plataforma', route('my-day', absolute: false));
    }
}
