<?php

namespace App\Support\TwoFactor;

use App\Models\User;
use Illuminate\Support\Str;

class TwoFactorManager
{
    public function __construct(private Totp $totp) {}

    public function isEnabled(User $user): bool
    {
        return $user->two_factor_confirmed_at !== null && $user->two_factor_secret !== null;
    }

    /**
     * Starts (or restarts) enrolment: a fresh secret that is not active until confirmed.
     */
    public function begin(User $user): string
    {
        $secret = $this->totp->generateSecret();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        return $secret;
    }

    public function uri(User $user): ?string
    {
        return $user->two_factor_secret ? $this->totp->uri($user->two_factor_secret, $user->email) : null;
    }

    /**
     * Confirms enrolment with a first valid code and returns the one-time recovery codes.
     *
     * @return list<string>|null null when the code is wrong
     */
    public function confirm(User $user, string $code): ?array
    {
        if ($user->two_factor_secret === null || $this->isEnabled($user)) {
            return null;
        }

        $step = $this->totp->verify($user->two_factor_secret, $code);

        if ($step === null) {
            return null;
        }

        $codes = collect(range(1, 8))->map(fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)))->all();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
            'two_factor_recovery_codes' => json_encode($codes),
        ])->save();

        return $codes;
    }

    /**
     * Accepts an authenticator code (once per time step) or a recovery code (once ever).
     */
    public function passes(User $user, string $code): bool
    {
        if (! $this->isEnabled($user)) {
            return false;
        }

        $step = $this->totp->verify($user->two_factor_secret, $code);

        if ($step !== null) {
            if ($user->two_factor_last_step !== null && $step <= $user->two_factor_last_step) {
                return false; // replay of a code that was already used
            }

            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }

        return $this->consumeRecoveryCode($user, $code);
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    /**
     * @return list<string>
     */
    public function recoveryCodes(User $user): array
    {
        return json_decode((string) $user->two_factor_recovery_codes, true) ?: [];
    }

    private function consumeRecoveryCode(User $user, string $code): bool
    {
        $code = Str::lower(trim($code));
        $codes = $this->recoveryCodes($user);

        foreach ($codes as $index => $stored) {
            if (hash_equals($stored, $code)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => json_encode(array_values($codes))])->save();

                return true;
            }
        }

        return false;
    }
}
