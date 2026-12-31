<?php
/**
 * Utilidades HTTP: ruta, IP, cabeceras de seguridad y respuestas.
 */
final class Http
{
    private static ?string $nonce = null;

    /** En tests, json()/redirect() lanzan HttpResponse en vez de terminar el proceso. */
    public static bool $testing = false;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return '/' . trim($path, '/');
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    /** IP del cliente. Solo REMOTE_ADDR: las cabeceras X-Forwarded-For son falsificables. */
    public static function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /** IP seudonimizada (HMAC) para límites y registros. */
    public static function clientIpHash(): string
    {
        return hash_hmac('sha256', self::clientIp(), Config::secret('security.ip_hash_key'));
    }

    public static function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($_SERVER[$key]) ? (string) $_SERVER[$key] : null;
    }

    public static function cspNonce(): string
    {
        return self::$nonce ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
    }

    /**
     * Cabeceras de seguridad. También están en .htaccess (para archivos
     * estáticos); `Header set` de Apache sustituye, así que no se duplican.
     */
    public static function sendSecurityHeaders(bool $api = false): void
    {
        if (headers_sent()) {
            return;
        }
        $csp = $api
            ? "default-src 'none'; frame-ancestors 'none'"
            : implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-" . self::cspNonce() . "'",
                "style-src 'self'",
                "img-src 'self' data:",
                "font-src 'self'",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'none'",
                "form-action 'self'",
                "frame-ancestors 'none'",
                'upgrade-insecure-requests',
            ]);
        header('Content-Security-Policy: ' . $csp);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), interest-cohort=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
        header_remove('X-Powered-By');
    }

    public static function json(array $data, int $status = 200, array $headers = []): never
    {
        if (self::$testing) {
            throw new HttpResponse($status, $data, $headers);
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        foreach ($headers as $h) {
            header($h);
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $url, int $status = 303): never
    {
        if (self::$testing) {
            throw new HttpResponse($status, ['location' => $url]);
        }
        header('Location: ' . $url, true, $status);
        exit;
    }

    /** Páginas con tokens o datos personales: sin caché y sin Referer. */
    public static function noStore(): void
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, max-age=0');
            header('Pragma: no-cache');
            header('Referrer-Policy: no-referrer');
            header('X-Robots-Tag: noindex, nofollow');
        }
    }

    /** Cuerpo bruto de la petición (máx. $maxBytes). No se registra nunca. */
    public static function rawBody(int $maxBytes = 1048576): ?string
    {
        if (self::$testing && isset($GLOBALS['__TEST_BODY'])) {
            return (string) $GLOBALS['__TEST_BODY'];
        }
        $raw = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
        return ($raw === false || strlen($raw) > $maxBytes) ? null : $raw;
    }

    /** Lee el cuerpo JSON de la petición (máx. $maxBytes). No se registra nunca. */
    public static function jsonBody(int $maxBytes = 1048576): ?array
    {
        $raw = self::rawBody($maxBytes);
        if ($raw === null) {
            return null;
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : null;
    }
}
