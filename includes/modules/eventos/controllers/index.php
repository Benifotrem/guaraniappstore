<?php
/** @var array $module */
[$filters, $where, $params] = (require $module['dir'] . '/filters.php')($_GET);
$db = Database::getInstance();
$page = AdminUi::page($_GET['page'] ?? 1);
$total = (int) $db->fetchColumn('SELECT COUNT(*) FROM suppression_events' . $where, $params);
$rows = $db->fetchAll(
    'SELECT channel, event_type, email_hash, brand, reason, source_campaign, result, detail, created_at FROM suppression_events' . $where
    . ' ORDER BY id DESC LIMIT ' . AdminUi::PER_PAGE . ' OFFSET ' . (($page - 1) * AdminUi::PER_PAGE),
    $params
);
AdminModules::render($module, 'views/index.php', [
    'filters'   => $filters,
    'rows'      => $rows,
    'total'     => $total,
    'page'      => $page,
    'pages'     => max(1, (int) ceil($total / AdminUi::PER_PAGE)),
    'retention' => (int) Config::get('logs.events_retention_days', 730),
]);
