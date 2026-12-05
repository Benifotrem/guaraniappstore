<?php
/**
 * Contraseñas de un solo uso por tiempo (TOTP, RFC 6238): SHA-1, 6 dígitos,
 * periodos de 30 s. Compatible con Google Authenticator, Authy, 1Password…
 *
 * El secreto se guarda cifrado en la base de datos (AES-256-GCM con
 * security.totp_key). verify() devuelve el periodo aceptado para impedir
 * que el mismo código se use dos veces (columna totp_last_step).
 */
final class Totp
{
    public const DIGITS = 6;
    public const PERIOD = 30;
    public const WINDOW = 1; // periodos de tolerancia antes y después (reloj desfasado)

    private const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Secreto nuevo de 160 bits en base32 (32 caracteres). */
    public static function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function code(string $secretB32, int $step): string
    {
        $key = self::base32Decode($secretB32);
        $hash = hash_hmac('sha1', pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $bin = ((ord($hash[$offset]) & 0x7F) << 24) | (ord($hash[$offset + 1]) << 16)
             | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
        return str_pad((string) ($bin % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Comprueba un código. Devuelve el periodo aceptado, o null si no es
     * válido o si ese periodo (o uno posterior) ya se usó.
     */
    public static function verify(string $secretB32, string $code, ?int $lastStep = null, ?int $now = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (!preg_match('/^\d{' . self::DIGITS . '}$/', $code)) {
            return null;
        }
        $current = intdiv($now ?? time(), self::PERIOD);
        for ($i = -self::WINDOW; $i <= self::WINDOW; $i++) {
            $step = $current + $i;
            if ($lastStep !== null && $step <= $lastStep) {
                continue;
            }
            if (hash_equals(self::code($secretB32, $step), $code)) {
                return $step;
            }
        }
        return null;
    }

    /** URI otpauth:// para añadir la cuenta en la app de autenticación. */
    public static function uri(string $secretB32, string $account, string $issuer = 'Guarani App Store'): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
            . '?secret=' . $secretB32 . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    /** Secreto en grupos de 4 para teclearlo a mano. */
    public static function formatSecret(string $secretB32): string
    {
        return trim(chunk_split($secretB32, 4, ' '));
    }

    // ------------------------------------------------------------ cifrado

    public static function encrypt(string $secretB32): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($secretB32, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, 'totp-v1');
        if ($ct === false) {
            throw new RuntimeException('No se pudo cifrar el secreto TOTP.');
        }
        return 'v1:' . base64_encode($iv . $tag . $ct);
    }

    public static function decrypt(?string $stored): ?string
    {
        if ($stored === null || !str_starts_with($stored, 'v1:')) {
            return null;
        }
        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), 'totp-v1');
        return $pt === false ? null : $pt;
    }

    private static function key(): string
    {
        return hash_hmac('sha256', 'totp-encryption-v1', Config::secret('security.totp_key'), true);
    }

    // ------------------------------------------------------------- base32

    public static function base32Encode(string $data): string
    {
        $bits = '';
        foreach (str_split($data) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::B32[bindec(str_pad($chunk, 5, '0'))];
        }
        return $out;
    }

    public static function base32Decode(string $b32): string
    {
        $b32 = strtoupper(preg_replace('/[\s=]+/', '', $b32) ?? '');
        $bits = '';
        foreach (str_split($b32) as $c) {
            $v = strpos(self::B32, $c);
            if ($v === false) {
                throw new InvalidArgumentException('Secreto base32 no válido.');
            }
            $bits .= str_pad(decbin($v), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }
        return $out;
    }
}
