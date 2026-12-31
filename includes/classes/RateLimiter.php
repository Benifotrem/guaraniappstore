<?php
/**
 * Límite de peticiones por ventana fija, guardado en la tabla rate_limits.
 * El identificador (IP, token, usuario) se guarda como HMAC, nunca en claro.
 */
final class RateLimiter
{
    /**
     * Registra un intento y devuelve true si sigue dentro del límite.
     *
     * @param string $scope   p. ej. 'api.check_batch'
     * @param string $subject p. ej. nombre del token o hash de la IP
     */
    public static function hit(string $scope, string $subject, int $limit, int $windowSeconds): bool
    {
        if ($limit <= 0) {
            return true;
        }
        $db = Database::getInstance();
        $bucket = hash_hmac('sha256', $scope . '|' . $subject, Config::secret('security.ip_hash_key'));
        $window = intdiv(time(), $windowSeconds) * $windowSeconds;

        $sql = $db->driver() === 'sqlite'
            ? 'INSERT INTO rate_limits (bucket, window_start, hits) VALUES (?, ?, 1)
               ON CONFLICT(bucket, window_start) DO UPDATE SET hits = hits + 1'
            : 'INSERT INTO rate_limits (bucket, window_start, hits) VALUES (?, ?, 1)
               ON DUPLICATE KEY UPDATE hits = hits + 1';
        $db->execute($sql, [$bucket, $window]);

        $hits = (int) $db->fetchColumn('SELECT hits FROM rate_limits WHERE bucket = ? AND window_start = ?', [$bucket, $window]);
        return $hits <= $limit;
    }

    /** Segundos hasta que se reinicia la ventana actual (para Retry-After). */
    public static function retryAfter(int $windowSeconds): int
    {
        return $windowSeconds - (time() % $windowSeconds);
    }

    /** Borra ventanas antiguas (lo llama la limpieza diaria). */
    public static function purge(int $olderThanSeconds = 86400): int
    {
        return Database::getInstance()->execute('DELETE FROM rate_limits WHERE window_start < ?', [time() - $olderThanSeconds]);
    }
}
