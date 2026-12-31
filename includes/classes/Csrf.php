<?php
/**
 * Protección CSRF.
 *
 *  - Formularios públicos (contacto, baja): token SIN ESTADO firmado con
 *    HMAC y con marca de tiempo. Así la web pública no necesita cookies.
 *    Opcionalmente se vincula a un valor (p. ej. el token de baja).
 *  - Panel: token ligado a la sesión.
 */
final class Csrf
{
    public static function issue(string $form, string $bind = ''): string
    {
        $ts = (string) time();
        return $ts . '.' . self::sign($form, $bind, $ts);
    }

    /**
     * @param int $minAge segundos mínimos desde que se emitió (anti-bots); 0 = sin mínimo
     */
    public static function verify(string $form, ?string $token, string $bind = '', int $maxAge = 7200, int $minAge = 0): bool
    {
        if (!is_string($token) || !preg_match('/^(\d{10})\.([a-f0-9]{64})$/', $token, $m)) {
            return false;
        }
        $age = time() - (int) $m[1];
        if ($age < $minAge || $age > $maxAge) {
            return false;
        }
        return hash_equals(self::sign($form, $bind, $m[1]), $m[2]);
    }

    public static function sessionToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verifySession(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }

    private static function sign(string $form, string $bind, string $ts): string
    {
        $key = hash_hmac('sha256', 'csrf-v1', Config::secret('security.unsubscribe_token_key'));
        return hash_hmac('sha256', $form . '|' . $bind . '|' . $ts, $key);
    }
}
