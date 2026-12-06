<?php
/** Paso 1 del nuevo 2FA: exige la contraseña y el código actual; genera un secreto nuevo (aún sin guardar). */
$user = AdminAuth::user();
$password = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
$code = is_string($_POST['code'] ?? null) ? $_POST['code'] : '';
$secret = Totp::decrypt($user['totp_secret']);
$step = $secret !== null ? Totp::verify($secret, $code, $user['totp_last_step'] !== null ? (int) $user['totp_last_step'] : null) : null;

if (!password_verify($password, (string) $user['password_hash']) || $step === null) {
    AdminAuth::audit('2fa_reset_failed', null, (int) $user['id']);
    AdminUi::flash('error', 'La contraseña o el código actual no son correctos.');
    Http::redirect('/admin/perfil');
}
Database::getInstance()->execute('UPDATE admin_users SET totp_last_step = ? WHERE id = ?', [$step, $user['id']]);
$_SESSION['totp_new'] = ['secret' => Totp::encrypt(Totp::generateSecret()), 'at' => time()]; // cifrado también en la sesión
Http::redirect('/admin/perfil#dos-pasos');
