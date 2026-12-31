<?php
/** @var array $module */
$db = Database::getInstance();
$ago = static fn(int $seconds) => gmdate('Y-m-d H:i:s', time() - $seconds);

$totals = [
    'addresses' => (int) $db->fetchColumn('SELECT COUNT(DISTINCT email_hash) FROM email_suppressions'),
    'rows'      => (int) $db->fetchColumn('SELECT COUNT(*) FROM email_suppressions'),
    'd1'        => (int) $db->fetchColumn('SELECT COUNT(*) FROM email_suppressions WHERE created_at >= ?', [$ago(86400)]),
    'd7'        => (int) $db->fetchColumn('SELECT COUNT(*) FROM email_suppressions WHERE created_at >= ?', [$ago(7 * 86400)]),
    'd30'       => (int) $db->fetchColumn('SELECT COUNT(*) FROM email_suppressions WHERE created_at >= ?', [$ago(30 * 86400)]),
];

$byBrand  = $db->fetchAll('SELECT brand, COUNT(*) AS n FROM email_suppressions GROUP BY brand ORDER BY n DESC');
$byReason = $db->fetchAll('SELECT reason, COUNT(*) AS n FROM email_suppressions GROUP BY reason ORDER BY n DESC');
$byChannel = $db->fetchAll(
    'SELECT channel, result, COUNT(*) AS n FROM suppression_events WHERE created_at >= ? GROUP BY channel, result ORDER BY channel, result',
    [$ago(30 * 86400)]
);

// Serie diaria de los últimos 30 días, agrupada en hora local.
$tz = new DateTimeZone(date_default_timezone_get());
$days = [];
$today = new DateTimeImmutable('today', $tz);
for ($i = 29; $i >= 0; $i--) {
    $days[$today->modify("-{$i} days")->format('Y-m-d')] = 0;
}
$since = AdminUi::utcBound(array_key_first($days));
foreach ($db->query('SELECT created_at FROM email_suppressions WHERE created_at >= ?', [$since]) as $row) {
    $local = (new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d');
    if (isset($days[$local])) {
        $days[$local]++;
    }
}

// Última ejecución de cada tarea programada.
$jobs = [];
foreach (['imap_bajas' => 'Buzón de bajas (cada 10 min)', 'limpieza' => 'Limpieza diaria'] as $job => $label) {
    $last = $db->fetchOne('SELECT * FROM cron_runs WHERE job = ? ORDER BY id DESC LIMIT 1', [$job]);
    $lastOk = $db->fetchColumn("SELECT finished_at FROM cron_runs WHERE job = ? AND status = 'ok' ORDER BY id DESC LIMIT 1", [$job]);
    $maxAge = $job === 'imap_bajas' ? 1800 : 2 * 86400;
    $enabled = $job !== 'imap_bajas' || (bool) Config::get('imap.enabled', false);
    $jobs[] = [
        'label'   => $label,
        'enabled' => $enabled,
        'last'    => $last,
        'last_ok' => $lastOk ?: null,
        'stale'   => $enabled && (!$lastOk || strtotime($lastOk . ' UTC') < time() - $maxAge),
    ];
}

AdminModules::render($module, 'views/index.php', [
    'totals'    => $totals,
    'byBrand'   => $byBrand,
    'byReason'  => $byReason,
    'byChannel' => $byChannel,
    'days'      => $days,
    'jobs'      => $jobs,
    'mode'      => Suppression::isGlobalMode() ? 'global (una baja excluye de todas las marcas)' : 'por marca',
]);
