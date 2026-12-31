<?php
/**
 * Tarea programada diaria: borra registros antiguos.
 *   15 4 * * *  /usr/bin/php /home/USUARIO/domains/guaraniappstore.com/cron/limpieza.php
 *
 * - rate_limits: más de 24 horas (IP seudonimizada).
 * - suppression_events: más de logs.events_retention_days.
 * - cron_runs: más de logs.cron_retention_days.
 * - admin_audit_log: más de logs.audit_retention_days.
 * - logs/*.log: más de logs.file_retention_days.
 * La lista de exclusión (email_suppressions) NO se borra nunca.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
if (!IS_CLI) {
    http_response_code(403);
    exit;
}

$run = new CronRun('limpieza');
if (!$run->acquire()) {
    exit(0);
}
$run->start();

$db = Database::getInstance();
$days = static fn(string $key, int $default) => gmdate('Y-m-d H:i:s', time() - max(1, (int) Config::get($key, $default)) * 86400);

$n  = RateLimiter::purge(86400);
$n += $db->execute('DELETE FROM suppression_events WHERE created_at < ?', [$days('logs.events_retention_days', 730)]);
$n += $db->execute('DELETE FROM cron_runs WHERE started_at < ?', [$days('logs.cron_retention_days', 90)]);
$n += $db->execute('DELETE FROM admin_audit_log WHERE created_at < ?', [$days('logs.audit_retention_days', 730)]);

$dir = (string) Config::get('logs.path', ROOT_PATH . '/logs');
$limit = time() - max(1, (int) Config::get('logs.file_retention_days', 90)) * 86400;
foreach (glob($dir . '/*.log') ?: [] as $file) {
    if (filemtime($file) < $limit && @unlink($file)) {
        $n++;
    }
}

$run->finish('ok', $n);
