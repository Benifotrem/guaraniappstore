<?php
/** @var array $module */
$user = AdminAuth::user();
$activity = Database::getInstance()->fetchAll(
    'SELECT action, detail, created_at FROM admin_audit_log WHERE admin_user_id = ? ORDER BY id DESC LIMIT 20',
    [$user['id']]
);
$pending = $_SESSION['totp_new'] ?? null;
AdminModules::render($module, 'views/index.php', [
    'user'     => $user,
    'activity' => $activity,
    'newTotp'  => is_array($pending) && time() - (int) $pending['at'] <= 600 ? [
        'secret' => Totp::formatSecret((string) Totp::decrypt($pending['secret'])),
        'uri'    => Totp::uri((string) Totp::decrypt($pending['secret']), $user['username']),
    ] : null,
]);
