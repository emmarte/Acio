<?php
declare(strict_types=1);

namespace Acio;

/** Second step of the login: 6-digit codes from an authenticator app (RFC 6238) and recovery codes. */
final class TwoFactor
{
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const int PERIOD = 30;

    public function __construct(private readonly Repository $repo)
    {
    }

    public function enabled(): bool
    {
        return $this->repo->setting('totp_secret') !== '';
    }

    public static function newSecret(): string
    {
        $secret = '';
        foreach (str_split(random_bytes(32)) as $byte) {
            $secret .= self::ALPHABET[ord($byte) & 31];
        }
        return $secret;
    }

    /** Address that authenticator apps read from the QR code. */
    public static function uri(string $secret): string
    {
        $host = substr(preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['HTTP_HOST'] ?? ''), 0, 45);
        return 'otpauth://totp/Acio:' . ($host ?: 'admin') . "?secret=$secret&issuer=Acio";
    }

    public static function code(string $secret, int $step): string
    {
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }
        $key = implode('', array_map(fn(string $byte) => chr(bindec($byte)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));
        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $number = unpack('N', $hash, ord($hash[19]) & 15)[1] & 0x7FFFFFFF;
        return str_pad((string) ($number % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /** The time step a code belongs to, or null if it is wrong. Allows for clocks 30 seconds off. */
    public static function match(string $secret, string $code, int $after = 0): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        $now = intdiv(time(), self::PERIOD);
        foreach ([$now, $now - 1, $now + 1] as $step) {
            if ($step > $after && hash_equals(self::code($secret, $step), $code)) {
                return $step;
            }
        }
        return null;
    }

    /** Turns it on and returns the recovery codes, which are only shown this once. */
    public function enable(string $secret, int $step): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = implode('-', str_split(bin2hex(random_bytes(6)), 4));
        }
        $this->repo->saveSettings([
            'totp_secret' => $secret,
            'totp_last_step' => (string) $step,
            'recovery_codes' => json_encode(array_map(self::hashCode(...), $codes)),
        ]);
        return $codes;
    }

    public function disable(): void
    {
        $this->repo->saveSettings(['totp_secret' => '', 'totp_last_step' => '', 'recovery_codes' => '[]']);
    }

    /** Checks a code when logging in. Every code, of either kind, works only once. */
    public function verify(string $code): bool
    {
        $step = self::match($this->repo->setting('totp_secret'), $code, (int) $this->repo->setting('totp_last_step'));
        if ($step !== null) {
            $this->repo->saveSettings(['totp_last_step' => (string) $step]);
            return true;
        }
        $left = $this->recoveryCodes();
        $used = self::hashCode($code);
        if (!in_array($used, $left, true)) {
            return false;
        }
        $this->repo->saveSettings(['recovery_codes' => json_encode(array_values(array_diff($left, [$used])))]);
        return true;
    }

    public function recoveryCodes(): array
    {
        return json_decode($this->repo->setting('recovery_codes', '[]'), true) ?: [];
    }

    /** Recovery codes are random and long, so a plain hash is enough. */
    private static function hashCode(string $code): string
    {
        return hash('sha256', preg_replace('/[^0-9a-f]/', '', strtolower($code)));
    }
}
