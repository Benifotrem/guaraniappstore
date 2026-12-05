<?php
/** @var array $module  Exporta a CSV la lista filtrada (solo huellas, nunca emails). */
[$filters, $where, $params] = (require $module['dir'] . '/filters.php')($_POST);
$db = Database::getInstance();
$count = (int) $db->fetchColumn('SELECT COUNT(*) FROM email_suppressions' . $where, $params);
AdminAuth::audit('csv_export', 'bajas filas=' . $count . (array_filter($filters) ? ' filtros=' . http_build_query(array_filter($filters)) : ''));

AdminUi::csvStart('bajas');
echo AdminUi::csvLine(['email_hash', 'marca', 'motivo', 'campaña', 'fecha_utc']);
$lastId = PHP_INT_MAX;
$cond = $where === '' ? ' WHERE id < ?' : $where . ' AND id < ?';
do {
    $rows = $db->fetchAll(
        'SELECT id, email_hash, brand, reason, source_campaign, created_at FROM email_suppressions' . $cond . ' ORDER BY id DESC LIMIT 1000',
        array_merge($params, [$lastId])
    );
    foreach ($rows as $r) {
        echo AdminUi::csvLine([$r['email_hash'], $r['brand'], $r['reason'], $r['source_campaign'], $r['created_at']]);
        $lastId = (int) $r['id'];
    }
    if (!Http::$testing) {
        flush();
    }
} while (count($rows) === 1000);
