<?php
/**
 * ==========================================================================
 * Migración a la nueva web corporativa + centro de bajas
 * ==========================================================================
 * Uso (por SSH en Hostinger, desde la raíz del repositorio):
 *
 *   php database/migrate.php --dry-run   # muestra qué haría, sin tocar nada
 *   php database/migrate.php             # pide confirmación escribiendo BORRAR
 *   php database/migrate.php --yes       # sin confirmación interactiva
 *
 * Pasos:
 *   1. Copia de seguridad completa (estructura + datos) de las tablas viejas
 *      en backups/pre-migracion-AAAAMMDD-HHMMSS.sql.gz (fuera de public_html).
 *   2. Comprueba que la copia contiene todas las filas.
 *   3. Conserva los administradores (usuario, email y contraseña). El 2FA
 *      antiguo NO se migra: su secreto se envió a un servicio externo de QR
 *      y hay que volver a activarlo.
 *   4. Elimina las tablas viejas (blog, webapps, beta testers, feedback,
 *      suscriptores, ajustes y sesiones).
 *   5. Crea las tablas nuevas de database/schema.sql (idempotente).
 *
 * La copia contiene emails en claro de los antiguos suscriptores: tras
 * comprobar que todo funciona, descárgala a un lugar seguro o bórrala.
 * ==========================================================================
 */
require dirname(__DIR__) . '/includes/bootstrap.php';

if (!IS_CLI) {
    http_response_code(403);
    exit;
}

$dryRun = in_array('--dry-run', $argv, true);
$assumeYes = in_array('--yes', $argv, true);

const LEGACY_TABLES = [
    // Orden: primero las que tienen claves foráneas hacia otras
    'blog_article_analytics',
    'webapp_analytics',
    'blog_articles',
    'webapps',
    'blog_subscribers',
    'beta_testers',
    'feedback_reports',
    'admin_sessions',
    'site_settings',
];
const LEGACY_VIEWS    = ['webapp_stats', 'article_stats', 'feedback_stats'];
const LEGACY_ROUTINES = ['clean_expired_sessions', 'get_dashboard_stats', 'increment_webapp_view', 'increment_article_view'];

$db  = Database::getInstance();
$pdo = $db->pdo();

out('Base de datos: ' . Config::get('db.name'));

$full     = $pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
$existing = array_column(array_filter($full, fn($r) => $r[1] === 'BASE TABLE'), 0);
$views    = array_values(array_intersect(LEGACY_VIEWS, array_column(array_filter($full, fn($r) => $r[1] === 'VIEW'), 0)));
$toDrop   = array_values(array_intersect(LEGACY_TABLES, $existing));
$routines = $pdo->query(
    "SELECT ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE'"
)->fetchAll(PDO::FETCH_COLUMN);
$routines = array_values(array_intersect(LEGACY_ROUTINES, $routines));

$legacyAdmins = false;
if (in_array('admin_users', $existing, true)) {
    $cols = $pdo->query('SHOW COLUMNS FROM `admin_users`')->fetchAll(PDO::FETCH_COLUMN);
    $legacyAdmins = in_array('two_fa_secret', $cols, true) || !in_array('totp_secret', $cols, true);
}

$toBackup = $toDrop;
if ($legacyAdmins) {
    $toBackup[] = 'admin_users';
}

if (!$toBackup && !$views && !$routines) {
    out('No hay tablas antiguas. Se aplicará solo el esquema nuevo.');
} else {
    out('Tablas antiguas encontradas:');
    foreach ($toBackup as $t) {
        $n = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        out(sprintf('  - %-26s %8d filas%s', $t, $n, $t === 'admin_users' ? '  (se conservan usuario y contraseña)' : '  (se elimina)'));
    }
    foreach ($views as $v) {
        out(sprintf('  - %-26s vista          (se elimina)', $v));
    }
    foreach ($routines as $r) {
        out(sprintf('  - %-26s procedimiento  (se elimina)', $r));
    }
}

if ($dryRun) {
    out('');
    out('--dry-run: no se ha modificado nada.');
    exit(0);
}

// ------------------------------------------------------------ 1. Copia
if ($toBackup || $views || $routines) {
    $file = backup($pdo, $toBackup, $views, $routines);
    out("Copia de seguridad verificada: {$file}");

    if (!$assumeYes) {
        out('');
        out('Se van a ELIMINAR las tablas indicadas. Escribe BORRAR para continuar:');
        $answer = trim((string) fgets(STDIN));
        if ($answer !== 'BORRAR') {
            out('Cancelado. No se ha borrado nada (la copia se conserva).');
            exit(1);
        }
    }
}

// ----------------------------------------------------- 2. Administradores
// Conexión nueva: mientras se hacía la copia o se esperaba la confirmación,
// el hosting puede haber cerrado la anterior por inactividad.
$db  = Database::reconnect();
$pdo = $db->pdo();
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
try {
    if ($legacyAdmins) {
        $pdo->exec('DROP TABLE IF EXISTS `admin_users_legacy`');
        $pdo->exec('RENAME TABLE `admin_users` TO `admin_users_legacy`');
        out('admin_users antigua renombrada a admin_users_legacy.');
    }

    // ------------------------------------------------- 3. Tablas viejas
    foreach ($views as $v) {
        $pdo->exec("DROP VIEW IF EXISTS `{$v}`");
        out("Eliminada vista: {$v}");
    }
    foreach ($routines as $r) {
        $pdo->exec("DROP PROCEDURE IF EXISTS `{$r}`");
        out("Eliminado procedimiento: {$r}");
    }
    foreach ($toDrop as $t) {
        $pdo->exec("DROP TABLE IF EXISTS `{$t}`");
        out("Eliminada: {$t}");
    }

    // ------------------------------------------------- 4. Esquema nuevo
    applySchema($pdo, __DIR__ . '/schema.sql');
    out('Esquema nuevo aplicado.');

    if ($legacyAdmins) {
        $copied = $pdo->exec(
            'INSERT INTO `admin_users` (`username`, `email`, `password_hash`, `created_at`)
             SELECT `username`, `email`, `password_hash`, COALESCE(`created_at`, NOW())
             FROM `admin_users_legacy`'
        );
        $pdo->exec('DROP TABLE `admin_users_legacy`');
        out("Administradores conservados: {$copied} (deberán activar de nuevo el 2FA).");
    }
} finally {
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

$admins = (int) $pdo->query('SELECT COUNT(*) FROM `admin_users`')->fetchColumn();
out('');
out('Migración completada.');
if ($admins === 0) {
    out('No hay administradores: crea uno con  php database/create_admin.php');
}
exit(0);

// ==========================================================================

function out(string $line): void
{
    fwrite(STDOUT, $line . PHP_EOL);
}

/** Vuelca estructura y datos de las tablas a un .sql.gz y verifica el número de filas. */
function backup(PDO $pdo, array $tables, array $views = [], array $routines = []): string
{
    $dir = ROOT_PATH . '/backups';
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
        throw new RuntimeException('No se pudo crear backups/.');
    }
    @file_put_contents($dir . '/.htaccess', "Require all denied\n");

    $useGzip = function_exists('gzopen');
    $file = $dir . '/pre-migracion-' . date('Ymd-His') . ($useGzip ? '.sql.gz' : '.sql');
    $fh = $useGzip ? gzopen($file, 'wb9') : fopen($file, 'wb');
    if (!$fh) {
        throw new RuntimeException('No se pudo escribir la copia de seguridad.');
    }
    $write = $useGzip ? fn(string $s) => gzwrite($fh, $s) : fn(string $s) => fwrite($fh, $s);

    $write("-- Copia previa a la migración · " . date('c') . "\n");
    $write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

    $expected = [];
    $written  = [];
    foreach ($tables as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `{$t}`")->fetch(PDO::FETCH_NUM)[1];
        $write("DROP TABLE IF EXISTS `{$t}`;\n{$create};\n\n");

        $expected[$t] = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        $written[$t]  = 0;

        $stmt = $pdo->query("SELECT * FROM `{$t}`", PDO::FETCH_ASSOC);
        while ($row = $stmt->fetch()) {
            $values = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
            $write("INSERT INTO `{$t}` (`" . implode('`, `', array_keys($row)) . "`) VALUES (" . implode(', ', $values) . ");\n");
            $written[$t]++;
        }
        $write("\n");
    }
    foreach ($views as $v) {
        $create = $pdo->query("SHOW CREATE VIEW `{$v}`")->fetch(PDO::FETCH_NUM)[1];
        $write("DROP VIEW IF EXISTS `{$v}`;\n{$create};\n\n");
    }
    foreach ($routines as $r) {
        $create = $pdo->query("SHOW CREATE PROCEDURE `{$r}`")->fetch(PDO::FETCH_NUM)[2] ?? null;
        if ($create) {
            $write("DROP PROCEDURE IF EXISTS `{$r}`;\nDELIMITER //\n{$create} //\nDELIMITER ;\n\n");
        } else {
            out("  Aviso: sin permiso para leer la definición del procedimiento {$r}; no irá en la copia (era obsoleto).");
        }
    }
    $write("SET FOREIGN_KEY_CHECKS = 1;\n");
    $useGzip ? gzclose($fh) : fclose($fh);
    chmod($file, 0600);

    foreach ($expected as $t => $n) {
        if ($written[$t] !== $n) {
            throw new RuntimeException("La copia de {$t} está incompleta ({$written[$t]}/{$n}). No se ha borrado nada.");
        }
    }
    if (filesize($file) < 50) {
        throw new RuntimeException('La copia de seguridad está vacía. No se ha borrado nada.');
    }
    return $file;
}

/** Ejecuta schema.sql sentencia a sentencia (quita comentarios de línea). */
function applySchema(PDO $pdo, string $file): void
{
    $sql = (string) file_get_contents($file);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*(\r?\n|$)/', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}
