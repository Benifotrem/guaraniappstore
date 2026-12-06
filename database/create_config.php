<?php
/**
 * Crea config.php en la raíz del repositorio a partir de config.example.php,
 * con todos los secretos generados al azar. No muestra ningún secreto.
 *
 *   php database/create_config.php [RAÍZ_DEL_REPOSITORIO] [PLANTILLA]
 *
 * - Si config.php ya existe, no hace nada.
 * - Si existe la configuración de la web anterior (public_html/config.php con
 *   define('DB_...')), copia de ella los datos de la base de datos.
 * - Plantilla: la indicada como segundo argumento o, si no, config.example.php
 *   de la raíz. Antes de cambiar de rama, se extrae con
 *   git show origin/RAMA:config.example.php > /ruta/plantilla.php
 * - No usa shell_exec ni funciones que el hosting suele desactivar.
 * - Las contraseñas de correo (mail.password, imap.app_password) se completan
 *   después a mano, directamente en el servidor.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
ini_set('display_errors', '1');
error_reporting(E_ALL);
$root = rtrim($argv[1] ?? dirname(__DIR__), '/');
$target = $root . '/config.php';
if (file_exists($target)) {
    exit("Ya existe {$target}: no lo toco.\n");
}

$template = $argv[2] ?? ($root . '/config.example.php');
$tpl = is_file($template) ? (string) file_get_contents($template) : '';
if (!str_contains($tpl, 'CAMBIAR_64_HEX')) {
    exit("No encontré la plantilla ({$template}).\n");
}

// Datos de la base de datos de la web anterior, si existen.
$old = (string) @file_get_contents($root . '/public_html/config.php');
$get = static function (string $name) use ($old): ?string {
    if (!preg_match("/define\(\s*'" . $name . "'\s*,\s*'((?:[^'\\\\]|\\\\.)*)'\s*\)/", $old, $m)) {
        return null;
    }
    return str_replace(["\\'", '\\\\'], ["'", '\\'], $m[1]);
};
$db = [
    'host' => $get('DB_HOST'),
    'name' => $get('DB_NAME'),
    'user' => $get('DB_USER'),
    'pass' => $get('DB_PASS') ?? $get('DB_PASSWORD'),
];
$fromLegacy = $db['name'] !== null && $db['user'] !== null && $db['pass'] !== null;
if ($fromLegacy) {
    $rep = [
        "'host'    => 'localhost',"          => "'host'    => " . var_export($db['host'] ?? 'localhost', true) . ',',
        "'name'    => 'u000000000_guarani'," => "'name'    => " . var_export($db['name'], true) . ',',
        "'user'    => 'u000000000_guarani'," => "'user'    => " . var_export($db['user'], true) . ',',
        "'pass'    => 'CAMBIAR',"            => "'pass'    => " . var_export($db['pass'], true) . ',',
    ];
    foreach ($rep as $from => $to) {
        if (substr_count($tpl, $from) !== 1) {
            exit("La plantilla no tiene el formato esperado; no se creó config.php.\n");
        }
        $tpl = str_replace($from, $to, $tpl);
    }
}

$n = 0;
$tpl = preg_replace_callback('/CAMBIAR_64_HEX/', static function () use (&$n) {
    $n++;
    return bin2hex(random_bytes(32));
}, $tpl);

umask(077);
if (file_put_contents($target, $tpl) === false) {
    exit("No se pudo escribir {$target}.\n");
}
chmod($target, 0600);

$c = require $target;
if (!is_array($c)) {
    @unlink($target);
    exit("Error: el archivo generado no devuelve un array; se ha borrado.\n");
}
echo "config.php creado en {$root} (permisos 600). Secretos generados: {$n}.\n";
if (!$fromLegacy) {
    echo "No encontré la configuración anterior: completá a mano la sección 'db'.\n";
    exit(0);
}
echo "Base de datos: {$c['db']['name']} con el usuario {$c['db']['user']}.\n";
try {
    new PDO('mysql:host=' . $c['db']['host'] . ';dbname=' . $c['db']['name'] . ';charset=utf8mb4', $c['db']['user'], $c['db']['pass']);
    echo "Conexión a la base de datos: correcta.\n";
} catch (Throwable $e) {
    echo 'Conexión a la base de datos: FALLA (código ' . $e->getCode() . ").\n";
}
echo "Falta completar a mano: mail.password, imap.app_password y activar mail/imap.\n";
