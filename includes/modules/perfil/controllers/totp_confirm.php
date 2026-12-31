<?php
/** Paso 2 del nuevo 2FA: un código del secreto nuevo lo confirma y sustituye al anterior. */
$user = AdminAuth::user();
$pending = $_SESSION['totp_new'] ?? null;
if (!is_array($pending) || time() - (int) $pending['at'] > 600) {
    unset($_SESSION['totp_new']);
    AdminUi::flash('error', 'El proceso caducó. Empezalo de nuevo.');
    Http::redirect('/admin/perfil');
}
$newSecret = (string) Totp::decrypt($pending['secret']);
$step = $newSecret === '' ? null : Totp::verify($newSecret, is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
if ($step === null) {
    AdminUi::flash('error', 'El código no coincide con la clave nueva. Revisá que la hayas añadido bien a la app.');
    Http::redirect('/admin/perfil#dos-pasos');
}
Database::getInstance()->execute(
    'UPDATE admin_users SET totp_secret = ?, totp_enabled = 1, totp_last_step = ?, updated_at = ? WHERE id = ?',
    [$pending['secret'], $step, gmdate('Y-m-d H:i:s'), $user['id']]
);
unset($_SESSION['totp_new']);
AdminAuth::audit('2fa_reset', null, (int) $user['id']);
AdminUi::flash('ok', 'Verificación en dos pasos actualizada. La clave anterior ya no sirve.');
Http::redirect('/admin/perfil');
