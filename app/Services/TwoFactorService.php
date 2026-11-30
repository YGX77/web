<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Time-based one-time passwords (RFC 6238) compatible with Google Authenticator,
 * Microsoft Authenticator, Authy, 1Password...
 */
class TwoFactorService
{
    public function __construct(private Google2FA $google2fa) {}

    /** Starts (or restarts) enrolment: new secret, not yet confirmed. */
    public function begin(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => encrypt($this->google2fa->generateSecretKey(32)),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_timestep' => null,
        ])->save();
    }

    public function secret(User $user): ?string
    {
        return $user->two_factor_secret ? decrypt($user->two_factor_secret) : null;
    }

    public function otpauthUrl(User $user): string
    {
        return $this->google2fa->getQRCodeUrl(setting('site_name', config('app.name')), $user->email, $this->secret($user));
    }

    public function qrSvg(User $user): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd));

        return $writer->writeString($this->otpauthUrl($user));
    }

    /** Verifies a 6-digit code (±1 step clock drift) and refuses re-use of the same code. */
    public function verifyCode(User $user, string $code): bool
    {
        $secret = $this->secret($user);
        $code = preg_replace('/\s+/', '', $code);
        if (! $secret || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        $timestep = $this->google2fa->verifyKeyNewer($secret, $code, (int) $user->two_factor_last_timestep, 1);
        if ($timestep === false) {
            return false;
        }
        $user->forceFill(['two_factor_last_timestep' => (int) $timestep])->save();

        return true;
    }

    /** Confirms enrolment and returns fresh plain-text recovery codes (shown once). */
    public function confirm(User $user): array
    {
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return $this->regenerateRecoveryCodes($user);
    }

    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = collect(range(1, 8))->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill(['two_factor_recovery_codes' => encrypt(json_encode(array_map(fn ($c) => hash('sha256', $c), $codes)))])->save();

        return $codes;
    }

    /** One-time use of a recovery code. */
    public function useRecoveryCode(User $user, string $code): bool
    {
        if (! $user->two_factor_recovery_codes) {
            return false;
        }
        $hashes = json_decode(decrypt($user->two_factor_recovery_codes), true) ?: [];
        $hash = hash('sha256', Str::upper(trim($code)));
        if (! in_array($hash, $hashes, true)) {
            return false;
        }
        $user->forceFill(['two_factor_recovery_codes' => encrypt(json_encode(array_values(array_diff($hashes, [$hash]))))])->save();

        return true;
    }

    public function recoveryCodesLeft(User $user): int
    {
        return $user->two_factor_recovery_codes ? count(json_decode(decrypt($user->two_factor_recovery_codes), true) ?: []) : 0;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_timestep' => null,
        ])->save();
    }
}
