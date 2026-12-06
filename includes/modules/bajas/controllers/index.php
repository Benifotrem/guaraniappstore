<?php
/** @var array $module */
[$filters, $where, $params] = (require $module['dir'] . '/filters.php')($_GET);
$db = Database::getInstance();
$page = AdminUi::page($_GET['page'] ?? 1);
$total = (int) $db->fetchColumn('SELECT COUNT(*) FROM email_suppressions' . $where, $params);
$offset = ($page - 1) * AdminUi::PER_PAGE;
$rows = $db->fetchAll(
    'SELECT email_hash, brand, reason, source_campaign, created_at FROM email_suppressions' . $where
    . ' ORDER BY id DESC LIMIT ' . AdminUi::PER_PAGE . ' OFFSET ' . $offset,
    $params
);

AdminModules::render($module, 'views/index.php', [
    'filters' => $filters,
    'rows'    => $rows,
    'total'   => $total,
    'page'    => $page,
    'pages'   => max(1, (int) ceil($total / AdminUi::PER_PAGE)),
    'lookup'  => $_SESSION['_lookup'] ?? null,
]);
unset($_SESSION['_lookup']);
