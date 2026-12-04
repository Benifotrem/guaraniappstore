<?php
/**
 * Arranque de los tests: configuración de prueba, SQLite en memoria y
 * Http en modo de pruebas. No toca la base de datos real ni envía correo.
 */
define('APP_CONFIG_LOADED', true);
require dirname(__DIR__) . '/includes/bootstrap.php';

const TEST_API_TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

function test_config(array $overrides = []): array
{
    $base = require dirname(__DIR__) . '/config.example.php';
    $base['site']['url'] = 'https://guaraniappstore.test';
    $base['site']['debug'] = false;
    $base['security']['unsubscribe_token_key'] = str_repeat('k', 64);
    $base['security']['email_hash_pepper'] = str_repeat('p', 64);
    $base['security']['ip_hash_key'] = str_repeat('i', 64);
    $base['api']['tokens'] = ['worker' => TEST_API_TOKEN];
    $base['api']['allowed_ips'] = [];
    $base['logs']['path'] = sys_get_temp_dir() . '/gas-tests-' . getmypid();
    $base['mail']['enabled'] = false;
    $base['imap']['user'] = 'admin@guaraniappstore.com';
    return array_replace_recursive($base, $overrides);
}

function reset_env(array $configOverrides = []): void
{
    Config::load(test_config($configOverrides));
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec((string) file_get_contents(__DIR__ . '/schema.sqlite.sql'));
    Database::setConnection($pdo);
    Http::$testing = true;
    Mailer::$transport = null;
    $_POST = [];
    $_SERVER['REMOTE_ADDR'] = '203.0.113.5';
    $_SERVER['REQUEST_URI'] = '/';
    unset($_SERVER['HTTP_AUTHORIZATION'], $GLOBALS['__TEST_BODY']);
    http_response_code(200);
}

/**
 * Ejecuta un controlador como si llegara una petición.
 * @return array{status: int, body: string, json: ?array}
 */
function request(string $controller, string $method = 'GET', array $params = [], array $post = [], ?string $body = null, ?string $bearer = null, string $uri = '/'): array
{
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $uri;
    $_POST = $post;
    if ($body !== null) {
        $GLOBALS['__TEST_BODY'] = $body;
    } else {
        unset($GLOBALS['__TEST_BODY']);
    }
    if ($bearer !== null) {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $bearer;
    } else {
        unset($_SERVER['HTTP_AUTHORIZATION']);
    }
    http_response_code(200);
    ob_start();
    try {
        run_controller(INCLUDES_PATH . '/controllers/' . $controller, ['params' => $params]);
        $out = (string) ob_get_clean();
        return ['status' => (int) http_response_code(), 'body' => $out, 'json' => null];
    } catch (HttpResponse $r) {
        ob_end_clean();
        return ['status' => $r->status, 'body' => json_encode($r->data), 'json' => $r->data];
    }
}

function api(string $controller, array $payload, ?string $bearer = TEST_API_TOKEN, string $uri = '/api/x'): array
{
    return request($controller, 'POST', [], [], json_encode($payload), $bearer, $uri);
}

function suppressed_count(): int
{
    return (int) Database::getInstance()->fetchColumn('SELECT COUNT(*) FROM email_suppressions');
}

function csrf_from(string $html): ?string
{
    return preg_match('/name="_csrf" value="([^"]+)"/', $html, $m) ? html_entity_decode($m[1]) : null;
}

// --------------------------------------------------------- mini ejecutor
$GLOBALS['__tests'] = [];
function test(string $name, callable $fn): void
{
    $GLOBALS['__tests'][] = [$name, $fn];
}
function ok(bool $cond, string $msg = 'se esperaba verdadero'): void
{
    if (!$cond) {
        throw new AssertionError($msg);
    }
}
function eq(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new AssertionError(($msg ? $msg . ': ' : '') . 'esperado ' . var_export($expected, true) . ', obtenido ' . var_export($actual, true));
    }
}
function contains(string $needle, string $haystack, string $msg = ''): void
{
    if (!str_contains($haystack, $needle)) {
        throw new AssertionError(($msg ? $msg . ': ' : '') . "no contiene «{$needle}»");
    }
}
