<?php
/**
 * Arranque común para la web (public_html/index.php) y los scripts CLI
 * (cron/, database/, tests/).
 */
declare(strict_types=1);

define('APP_LOADED', true);
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('PUBLIC_PATH', ROOT_PATH . '/public_html');
define('IS_CLI', PHP_SAPI === 'cli');

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('Se requiere PHP 8.1 o superior.');
}

// Autocarga de clases: includes/classes/{Clase}.php
spl_autoload_register(static function (string $class): void {
    if (preg_match('/^[A-Za-z0-9_]+$/', $class)) {
        $file = INCLUDES_PATH . '/classes/' . $class . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require INCLUDES_PATH . '/helpers/functions.php';

// Configuración: config.php en la raíz del repositorio (fuera de public_html).
// Se admite public_html/config.php solo por compatibilidad con el despliegue anterior.
if (!defined('APP_CONFIG_LOADED')) {
    $configFile = null;
    foreach ([ROOT_PATH . '/config.php', PUBLIC_PATH . '/config.php'] as $candidate) {
        if (is_file($candidate)) {
            $configFile = $candidate;
            break;
        }
    }
    if ($configFile === null) {
        http_response_code(503);
        exit(IS_CLI ? "Falta config.php (copia config.example.php).\n" : 'Sitio en mantenimiento.');
    }
    $config = require $configFile;
    if (!is_array($config)) {
        http_response_code(503);
        exit(IS_CLI ? "config.php debe devolver un array (ver config.example.php).\n" : 'Sitio en mantenimiento.');
    }
    Config::load($config);
    unset($config, $candidate);
    if ($configFile === PUBLIC_PATH . '/config.php') {
        error_log('AVISO: config.php está dentro de public_html; muévelo a la raíz del repositorio.');
    }
    unset($configFile);
}

date_default_timezone_set((string) Config::get('site.timezone', 'America/Asuncion'));
mb_internal_encoding('UTF-8');

$debug = (bool) Config::get('site.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', ($debug || IS_CLI) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('expose_php', '0');
unset($debug);

// Errores no capturados: se registran redactados y se muestra una página genérica.
set_exception_handler(static function (Throwable $e): void {
    Logger::error('uncaught', [
        'type' => get_class($e),
        'msg'  => $e->getMessage(),
        'at'   => basename($e->getFile()) . ':' . $e->getLine(),
    ]);
    if (IS_CLI) {
        fwrite(STDERR, Logger::redact(get_class($e) . ': ' . $e->getMessage()) . PHP_EOL);
        exit(1);
    }
    if (!headers_sent()) {
        render_error(500, Config::get('site.debug') ? Logger::redact($e->getMessage()) : null);
    }
});
