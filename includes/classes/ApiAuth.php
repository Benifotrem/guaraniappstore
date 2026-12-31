<?php
/**
 * Autenticación de la API del worker de campañas.
 *  - Token Bearer (Authorization: Bearer <token>) definido en config.php → api.tokens
 *  - Lista opcional de IPs permitidas (api.allowed_ips)
 *  - Límite de peticiones por token y por endpoint (api.rate_limits)
 * Los fallos se registran sin cuerpo ni cabeceras (solo la IP seudonimizada).
 */
final class ApiAuth
{
    /** Devuelve el nombre del cliente autenticado o responde 401/403/429 y termina. */
    public static function require(string $scope): string
    {
        $allowed = (array) Config::get('api.allowed_ips', []);
        if ($allowed && !in_array(Http::clientIp(), $allowed, true)) {
            Logger::warning('api.ip_denied', ['scope' => $scope, 'ip' => substr(Http::clientIpHash(), 0, 12)]);
            Http::json(['ok' => false, 'error' => 'forbidden'], 403);
        }

        $client = self::clientFromToken(self::bearer());
        if ($client === null) {
            // Límite también para intentos fallidos, por IP
            RateLimiter::hit('api.auth_fail', Http::clientIpHash(), 30, 60);
            Logger::warning('api.auth_failed', ['scope' => $scope, 'ip' => substr(Http::clientIpHash(), 0, 12)]);
            Http::json(['ok' => false, 'error' => 'unauthorized'], 401, ['WWW-Authenticate: Bearer']);
        }

        $limit = (int) Config::get('api.rate_limits.' . $scope, 60);
        if (!RateLimiter::hit('api.' . $scope, $client, $limit, 60)) {
            Http::json(['ok' => false, 'error' => 'rate_limited'], 429, ['Retry-After: ' . RateLimiter::retryAfter(60)]);
        }
        return $client;
    }

    public static function clientFromToken(?string $token): ?string
    {
        if ($token === null || strlen($token) < 32) {
            return null;
        }
        foreach ((array) Config::get('api.tokens', []) as $name => $valid) {
            $valid = (string) $valid;
            if (strlen($valid) >= 32 && !str_starts_with($valid, 'CAMBIAR') && hash_equals($valid, $token)) {
                return (string) $name;
            }
        }
        return null;
    }

    private static function bearer(): ?string
    {
        // Apache/LiteSpeed pueden pasar la cabecera con distintos nombres
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        if ($header === null && function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp($k, 'Authorization') === 0) {
                    $header = $v;
                }
            }
        }
        if (is_string($header) && preg_match('/^Bearer\s+(\S+)$/i', trim($header), $m)) {
            return $m[1];
        }
        return null;
    }
}
