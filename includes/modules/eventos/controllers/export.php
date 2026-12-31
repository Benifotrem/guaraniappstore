<?php
/** @var array $module  Exporta a CSV los eventos filtrados (sin emails). */
[$filters, $where, $params] = (require $module['dir'] . '/filters.php')($_POST);
$db = Database::getInstance();
$count = (int) $db->fetchColumn('SELECT COUNT(*) FROM suppression_events' . $where, $params);
AdminAuth::audit('csv_export', 'eventos filas=' . $count . (array_filter($filters) ? ' filtros=' . http_build_query(array_filter($filters)) : ''));

AdminUi::csvStart('eventos');
echo AdminUi::csvLine(['fecha_utc', 'canal', 'tipo', 'resultado', 'marca', 'motivo', 'campaña', 'email_hash', 'detalle']);
$lastId = PHP_INT_MAX;
$cond = $where === '' ? ' WHERE id < ?' : $where . ' AND id < ?';
do {
    $rows = $db->fetchAll(
        'SELECT id, created_at, channel, event_type, result, brand, reason, source_campaign, email_hash, detail FROM suppression_events'
        . $cond . ' ORDER BY id DESC LIMIT 1000',
        array_merge($params, [$lastId])
    );
    foreach ($rows as $r) {
        echo AdminUi::csvLine([$r['created_at'], $r['channel'], $r['event_type'], $r['result'], $r['brand'], $r['reason'], $r['source_campaign'], $r['email_hash'], $r['detail']]);
        $lastId = (int) $r['id'];
    }
    if (!Http::$testing) {
        flush();
    }
} while (count($rows) === 1000);
