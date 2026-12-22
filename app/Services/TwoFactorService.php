<?php

declare(strict_types=1);

namespace App\Services;

use App\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public function __construct(
        private readonly Google2FA $google2fa,
        private readonly SettingsService $settings,
    ) {
    }

    public function isEnabled(User $user): bool
    {
        return (bool) $user->two_factor_secret && $user->two_factor_confirmed_at !== null;
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function storePendingSecret(User $user, string $secret): void
    {
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();
    }

    public function pendingSecret(User $user): ?string
    {
        if (! $user->two_factor_secret) {
            return null;
        }

        try {
            return Crypt::decryptString($user->two_factor_secret);
        } catch (\Throwable) {
            return null;
        }
    }

    public function confirm(User $user, string $code): bool
    {
        $secret = $this->pendingSecret($user);
        if ($secret === null || ! $this->verifyCode($secret, $code)) {
            return false;
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return true;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();
    }

    public function verifyCode(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        return $code !== '' && $this->google2fa->verifyKey($secret, $code);
    }

    public function verifyForUser(User $user, string $code): bool
    {
        $secret = $this->pendingSecret($user);
        if ($secret !== null && $this->verifyCode($secret, $code)) {
            return true;
        }

        return $this->consumeRecoveryCode($user, $code);
    }

    public function otpauthUrl(User $user, string $secret): string
    {
        return $this->google2fa->getQRCodeUrl(
            (string) $this->settings->get('general.site_name', config('app.name')),
            (string) ($user->email ?: $user->username),
            $secret,
        );
    }

    /**
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(Str::random(10));
        }

        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_map(
                static fn (string $code): string => Hash::make($code),
                $codes,
            ))),
        ])->save();

        return $codes;
    }

    public function consumeRecoveryCode(User $user, string $code): bool
    {
        if (! (bool) $this->settings->get('security.2fa_backup', true) || ! $user->two_factor_recovery_codes) {
            return false;
        }

        try {
            $hashes = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true);
        } catch (\Throwable) {
            return false;
        }
        if (! is_array($hashes)) {
            return false;
        }

        $normalized = strtoupper(trim($code));
        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && Hash::check($normalized, $hash)) {
                unset($hashes[$index]);
                $user->forceFill([
                    'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_values($hashes))),
                ])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * Обязательна ли 2FA для роли пользователя по настройкам безопасности.
     */
    public function requiredForRole(User $user): bool
    {
        $mode = (string) $this->settings->get('security.2fa_roles', 'staff');

        return match ($mode) {
            'all' => true,
            'admins' => $user->hasRole('admin'),
            'staff' => $user->hasAnyRole(['admin', 'moderator']),
            default => false,
        };
    }
}
