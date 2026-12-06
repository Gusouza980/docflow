<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TwoFactor\TwoFactorManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Turn two-factor authentication on or off for the signed-in person.
 * Serves both areas: `guard` is "web" (escritório) or "admin" (plataforma).
 */
class TwoFactorSettingsController extends Controller
{
    public function show(Request $request, TwoFactorManager $twoFactor, string $guard = 'web'): Response
    {
        $user = $this->user($request, $guard);

        return Inertia::render($guard === 'admin' ? 'Platform/Security' : 'Settings/Security', [
            'twoFactor' => [
                'enabled' => $twoFactor->isEnabled($user),
                'pending' => $user->two_factor_secret !== null && ! $twoFactor->isEnabled($user),
                'secret' => ! $twoFactor->isEnabled($user) ? $user->two_factor_secret : null,
                'uri' => ! $twoFactor->isEnabled($user) ? $twoFactor->uri($user) : null,
                'recovery_codes' => $request->session()->get('two_factor_recovery_codes'),
                'remaining_recovery_codes' => count($twoFactor->recoveryCodes($user)),
                'required' => $this->isRequired($guard),
                'base' => $guard === 'admin' ? '/admin/security' : '/plataforma/security',
            ],
        ]);
    }

    public function start(Request $request, TwoFactorManager $twoFactor, string $guard = 'web'): RedirectResponse
    {
        $user = $this->user($request, $guard);

        if ($twoFactor->isEnabled($user)) {
            return back()->with('error', 'A verificação em duas etapas já está ativa.');
        }

        $twoFactor->begin($user);

        return back();
    }

    public function confirm(Request $request, TwoFactorManager $twoFactor, string $guard = 'web'): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:16']]);
        $codes = $twoFactor->confirm($this->user($request, $guard), $data['code']);

        if ($codes === null) {
            throw ValidationException::withMessages(['code' => 'Código inválido. Confira o horário do celular e tente de novo.']);
        }

        return back()
            ->with('two_factor_recovery_codes', $codes)
            ->with('status', 'Verificação em duas etapas ativada. Guarde os códigos de recuperação.');
    }

    public function destroy(Request $request, TwoFactorManager $twoFactor, string $guard = 'web'): RedirectResponse
    {
        $user = $this->user($request, $guard);
        $data = $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Senha incorreta.']);
        }

        if ($this->isRequired($guard)) {
            return back()->with('error', 'Esta área exige verificação em duas etapas. Não é possível desativar.');
        }

        $twoFactor->disable($user);

        return back()->with('status', 'Verificação em duas etapas desativada.');
    }

    private function user(Request $request, string $guard): User
    {
        $user = $request->user($guard);
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function isRequired(string $guard): bool
    {
        return (bool) config($guard === 'admin' ? 'docflow.two_factor.require_platform_admin' : 'docflow.two_factor.require_office_admin');
    }
}
