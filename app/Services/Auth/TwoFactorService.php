<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TwoFactorService
{
    public function __construct(private Totp $totp) {}

    public function prepare(User $user): string
    {
        if (! $user->two_factor_secret) {
            $user->forceFill(['two_factor_secret' => $this->totp->generateSecret()])->save();
        }

        return $user->two_factor_secret;
    }

    /** @return list<string>|null plain recovery codes, shown once */
    public function confirm(User $user, string $code): ?array
    {
        if (! $this->verifyCode($user, $code)) {
            return null;
        }

        $codes = array_map(fn () => Str::lower(Str::random(10)), range(1, 8));
        $user->forceFill([
            'two_factor_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes),
            'two_factor_confirmed_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();

        return $codes;
    }

    /** A code works once only. */
    public function verifyCode(User $user, string $code): bool
    {
        $step = $user->two_factor_secret ? $this->totp->verify($user->two_factor_secret, $code) : null;

        return $step !== null && Cache::add("totp:{$user->id}:{$step}", true, 120);
    }

    public function useRecoveryCode(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code) {
            $locked = User::whereKey($user->id)->lockForUpdate()->first();
            $hashes = $locked->two_factor_recovery_codes ?? [];

            foreach ($hashes as $i => $hash) {
                if (Hash::check($code, $hash)) {
                    unset($hashes[$i]);
                    $locked->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();

                    return true;
                }
            }

            return false;
        });
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }
}
