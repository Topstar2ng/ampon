<?php
/**
 * Standalone TOTP (RFC 6238) — no Composer required.
 * Compatible with Google Authenticator, Authy, and any TOTP app.
 */
class TOTP {
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const DIGITS    = 6;
    private const PERIOD    = 30;

    public static function generateSecret(int $length = 32): string {
        $chars  = self::ALPHABET;
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $secret;
    }

    public static function getCode(string $secret, ?int $timeSlice = null): string {
        if ($timeSlice === null) {
            $timeSlice = (int) floor(time() / self::PERIOD);
        }
        $key  = self::base32Decode($secret);
        $time = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $time, $key, true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $value  = (unpack('N', substr($hash, $offset, 4))[1]) & 0x7FFFFFFF;
        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function verify(string $secret, string $code, int $window = 1): bool {
        $current = (int) floor(time() / self::PERIOD);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::getCode($secret, $current + $i), $code)) {
                return true;
            }
        }
        return false;
    }

    // otpauth:// URI for authenticator apps. Render it as a QR code in the
    // browser — never send the secret to a third-party QR service.
    public static function uri(string $label, string $secret, string $issuer): string {
        return sprintf('otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            rawurlencode($issuer . ':' . $label), $secret, rawurlencode($issuer), self::DIGITS, self::PERIOD);
    }

    private static function base32Decode(string $secret): string {
        $secret  = strtoupper(str_replace('=', '', $secret));
        $charMap = array_flip(str_split(self::ALPHABET));
        $bits    = '';
        foreach (str_split($secret) as $char) {
            if (!array_key_exists($char, $charMap)) continue;
            $bits .= str_pad(decbin($charMap[$char]), 5, '0', STR_PAD_LEFT);
        }
        $bytes = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $bytes .= chr((int) bindec($chunk));
            }
        }
        return $bytes;
    }
}
