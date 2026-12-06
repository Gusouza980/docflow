<?php

namespace App\Http\Controllers\Web\Admin\Auth;

use App\Actions\Platform\RecordPlatformAuditLog;
use App\Actions\Platform\StopImpersonation;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Auth\TwoFactorChallengeController;
use App\Http\Requests\Web\Auth\LoginRequest;
use App\Models\User;
use App\Support\AuthArea;
use App\Support\Impersonation;
use App\Support\TwoFactor\TwoFactorManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Admin/Auth/Login');
    }

    public function store(LoginRequest $request, RecordPlatformAuditLog $auditLog, TwoFactorManager $twoFactor): RedirectResponse
    {
        $data = $request->validated();
        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! $user->isPlatformAdmin() || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        if ($twoFactor->isEnabled($user)) {
            TwoFactorChallengeController::begin($request, $user, (bool) ($data['remember'] ?? false));

            return redirect()->route('admin.two-factor.challenge');
        }

        Auth::guard('admin')->login($user, (bool) ($data['remember'] ?? false));
        Auth::shouldUse('admin');
        $request->session()->regenerate();

        $auditLog->execute(
            action: 'platform.auth.login',
            platformAdmin: $user,
            request: $request,
        );

        return AuthArea::intendedWithin($request, '/admin', route('admin.dashboard', absolute: false));
    }

    public function destroy(Request $request, RecordPlatformAuditLog $auditLog, Impersonation $impersonation, StopImpersonation $stopImpersonation): RedirectResponse
    {
        if ($impersonation->isActive($request)) {
            $stopImpersonation->execute($request);
        }

        $admin = $request->user('admin');

        if ($admin) {
            $auditLog->execute(
                action: 'platform.auth.logout',
                platformAdmin: $admin,
                request: $request,
            );
        }

        Auth::guard('admin')->logout();
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
