<?php

namespace App\Services;

use App\Models\User;

class TwoFactorService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const RECOVERY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private QrCodeRenderer $qr) {}

    public function generateSecret(int $length = 32): string
    {
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, strlen(self::BASE32_ALPHABET) - 1)];
        }

        return $secret;
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $first = '';
            $second = '';

            for ($j = 0; $j < 5; $j++) {
                $first .= self::RECOVERY_ALPHABET[random_int(0, strlen(self::RECOVERY_ALPHABET) - 1)];
                $second .= self::RECOVERY_ALPHABET[random_int(0, strlen(self::RECOVERY_ALPHABET) - 1)];
            }

            $codes[] = $first.'-'.$second;
        }

        return $codes;
    }

    public function issuer(): string
    {
        $name = trim((string) site_setting('site_name', config('app.name', 'Herakos')));

        return $name !== '' ? $name : 'Herakos';
    }

    public function otpauthUrl(User $user, string $secret): string
    {
        $issuer = $this->issuer();
        $label = rawurlencode($issuer.':'.$user->email);

        return 'otpauth://totp/'.$label.'?secret='.$secret
            .'&issuer='.rawurlencode($issuer)
            .'&algorithm=SHA1&digits=6&period=30';
    }

    public function qrDataUri(User $user, string $secret): string
    {
        return $this->qr->dataUri($this->otpauthUrl($user, $secret), 260);
    }

    public function codeAtStep(string $secret, int $step): string
    {
        $key = $this->base32Decode($secret);
        $counter = pack('N*', 0).pack('N*', $step);
        $hash = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        ) % 1_000_000;

        return str_pad((string) $value, 6, '0', STR_PAD_LEFT);
    }

    public function currentCode(string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return $this->codeAtStep($secret, intdiv($timestamp, 30));
    }

    public function verifyTotp(string $secret, string $code, ?int &$matchedStep = null, int $window = 1, ?int $timestamp = null): bool
    {
        $code = preg_replace('/\s+/', '', trim($code)) ?? '';
        $matchedStep = null;

        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $currentStep = intdiv($timestamp ?? time(), 30);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $step = $currentStep + $offset;

            if ($step < 0) {
                continue;
            }

            if (hash_equals($this->codeAtStep($secret, $step), $code)) {
                $matchedStep = $step;

                return true;
            }
        }

        return false;
    }

    public function confirmSetup(User $user, string $code): bool
    {
        $secret = $user->two_factor_secret;

        if (! filled($secret) || $user->two_factor_confirmed_at !== null) {
            return false;
        }

        $step = null;

        if (! $this->verifyTotp($secret, $code, $step)) {
            return false;
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => null,
        ])->save();

        return true;
    }

    /**
     * Verifikasi kode saat login/aksi sensitif: kode TOTP 6 digit atau kode pemulihan sekali pakai.
     */
    public function verifyLoginCode(User $user, string $code): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }

        $code = trim($code);
        $secret = (string) $user->two_factor_secret;

        if (preg_match('/^\d{6}$/', $code)) {
            $step = null;

            if (! $this->verifyTotp($secret, $code, $step)) {
                return false;
            }

            if ($user->two_factor_last_step !== null && $step <= (int) $user->two_factor_last_step) {
                return false;
            }

            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }

        return $this->consumeRecoveryCode($user, $code);
    }

    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $normalized = $this->normalizeRecoveryCode($code);

        if ($normalized === '') {
            return false;
        }

        $codes = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];
        $matchedIndex = null;

        foreach ($codes as $index => $candidate) {
            if (hash_equals($this->normalizeRecoveryCode((string) $candidate), $normalized)) {
                $matchedIndex = $index;
                break;
            }
        }

        if ($matchedIndex === null) {
            return false;
        }

        unset($codes[$matchedIndex]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }

    public function normalizeRecoveryCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');
        $buffer = 0;
        $bitsLeft = 0;
        $binary = '';

        foreach (str_split($secret) as $char) {
            $value = strpos(self::BASE32_ALPHABET, $char);

            if ($value === false) {
                continue;
            }

            $buffer = ($buffer << 5) | $value;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $binary .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $binary;
    }
}
