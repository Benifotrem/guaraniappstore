<?php
/**
 * Funciones auxiliares globales (vistas y controladores).
 */

/** Escapa HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL absoluta del sitio. */
function url(string $path = ''): string
{
    return rtrim((string) Config::get('site.url', ''), '/') . '/' . ltrim($path, '/');
}

/** URL de un recurso estático con versión para invalidar caché. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = PUBLIC_PATH . '/assets/' . $path;
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . $path) . $v;
}

/** Atributo nonce para <script> en línea permitido por la CSP. */
function csp_nonce(): string
{
    return Http::cspNonce();
}

/** Ejecuta un archivo de controlador con variables aisladas; 404 si no existe. */
function run_controller(string $file, array $vars = []): void
{
    if (!is_file($file)) {
        render_error(404);
        return;
    }
    (static function (string $__file, array $__vars): void {
        extract($__vars, EXTR_SKIP);
        require $__file;
    })($file, $vars);
}

/** Página de error mínima (404, 405, 429, 500, 503) en HTML o JSON según la ruta. */
function render_error(int $status, ?string $message = null): void
{
    http_response_code($status);
    $titles = [
        400 => 'Solicitud no válida',
        401 => 'No autorizado',
        403 => 'Acceso denegado',
        404 => 'Página no encontrada',
        405 => 'Método no permitido',
        429 => 'Demasiadas solicitudes',
        500 => 'Error interno',
        503 => 'Servicio no disponible',
    ];
    $title = $titles[$status] ?? 'Error';

    if (str_starts_with(Http::path(), '/api/')) {
        $codes = [400 => 'bad_request', 401 => 'unauthorized', 403 => 'forbidden', 404 => 'not_found',
                  405 => 'method_not_allowed', 429 => 'rate_limited', 500 => 'server_error', 503 => 'unavailable'];
        Http::json(['ok' => false, 'error' => $message ?? ($codes[$status] ?? 'error')], $status);
    }

    $file = INCLUDES_PATH . '/views/error.php';
    if (is_file($file)) {
        try {
            View::render('error', ['status' => $status, 'title' => $title, 'message' => $message, 'page_title' => $title]);
            return;
        } catch (Throwable $e) {
            Logger::error('view.error_page_failed', ['e' => $e]);
        }
    }
    echo '<!DOCTYPE html><html lang="es-PY"><head><meta charset="utf-8"><title>' . e($title)
        . '</title></head><body><h1>' . $status . ' · ' . e($title) . '</h1>'
        . ($message ? '<p>' . e($message) . '</p>' : '') . '<p><a href="/">Volver al inicio</a></p></body></html>';
}

/** Oculta parcialmente un email: info@negocio.com.py → i***@negocio.com.py */
function mask_email(string $email): string
{
    $at = strrpos($email, '@');
    if ($at === false || $at === 0) {
        return '***';
    }
    return mb_substr($email, 0, 1) . '***' . substr($email, $at);
}

/** Lista en español: "A", "A y B", "A, B y C". */
function list_es(array $items): string
{
    $items = array_values($items);
    $last = array_pop($items);
    return $items === [] ? (string) $last : implode(', ', $items) . ' y ' . $last;
}
