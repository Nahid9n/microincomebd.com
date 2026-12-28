<?php

namespace App\Services\Auth;

/** RFC 6238 time-based one-time passwords (SHA-1, 6 digits, 30 seconds). */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    public function code(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), $this->decode($secret), true);
        $offset = ord($hash[19]) & 0x0F;
        $value = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($value % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /** Returns the matching time step (so it can be marked used), or null. */
    public function verify(string $secret, string $code, ?int $time = null, int $window = 1): ?int
    {
        $current = intdiv($time ?? time(), 30);
        for ($step = $current - $window; $step <= $current + $window; $step++) {
            if (hash_equals($this->code($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    public function uri(string $secret, string $email, string $issuer): string
    {
        return 'otpauth://totp/'.rawurlencode("$issuer:$email")."?secret=$secret&issuer=".rawurlencode($issuer);
    }

    private function decode(string $secret): string
    {
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $bytes .= chr(bindec($byte));
            }
        }

        return $bytes;
    }
}
