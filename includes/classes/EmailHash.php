<?php
/**
 * Huella del email para la lista de exclusión.
 * email_hash = HMAC-SHA256(email normalizado, pepper secreto), en hex.
 * Normalización: sin espacios y en minúsculas (nada más: los alias "+"
 * y los puntos se respetan, porque pueden ser buzones distintos).
 */
final class EmailHash
{
    public static function normalize(string $email): string
    {
        return mb_strtolower(preg_replace('/\s+/u', '', $email) ?? '', 'UTF-8');
    }

    public static function isValid(string $email): bool
    {
        $n = self::normalize($email);
        return $n !== '' && strlen($n) <= 254 && filter_var($n, FILTER_VALIDATE_EMAIL) !== false && !str_contains($n, '|');
    }

    public static function of(string $email): string
    {
        return hash_hmac('sha256', self::normalize($email), Config::secret('security.email_hash_pepper'));
    }

    public static function isHash(string $value): bool
    {
        return (bool) preg_match('/^[a-f0-9]{64}$/', $value);
    }
}
