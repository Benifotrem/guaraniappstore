<?php
/** Cambio de contraseña: exige la actual y un código TOTP. Cierra las demás sesiones. */
$user = AdminAuth::user();
$current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
$new     = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
$repeat  = is_string($_POST['repeat'] ?? null) ? $_POST['repeat'] : '';
$code    = is_string($_POST['code'] ?? null) ? $_POST['code'] : '';
$db = Database::getInstance();

$fail = static function (string $msg) use ($user): never {
    AdminAuth::audit('password_change_failed', null, (int) $user['id']);
    AdminUi::flash('error', $msg);
    Http::redirect('/admin/perfil');
};

if (!password_verify($current, (string) $user['password_hash'])) {
    $fail('La contraseña actual no es correcta.');
}
$secret = Totp::decrypt($user['totp_secret']);
$step = $secret !== null ? Totp::verify($secret, $code, $user['totp_last_step'] !== null ? (int) $user['totp_last_step'] : null) : null;
if ($step === null) {
    $fail('El código de verificación no es correcto o ya se usó.');
}
if ($new !== $repeat) {
    $fail('Las dos contraseñas nuevas no coinciden.');
}
if ($err = AdminAuth::passwordPolicyError($new, (string) $user['username'])) {
    $fail($err);
}
if (password_verify($new, (string) $user['password_hash'])) {
    $fail('La contraseña nueva debe ser distinta de la actual.');
}

$now = gmdate('Y-m-d H:i:s');
$db->execute(
    'UPDATE admin_users SET password_hash = ?, password_changed_at = ?, totp_last_step = ?, updated_at = ? WHERE id = ?',
    [AdminAuth::hashPassword($new), $now, $step, $now, $user['id']]
);
AdminAuth::refreshPasswordStamp($now);
AdminAuth::audit('password_changed', null, (int) $user['id']);
AdminUi::flash('ok', 'Contraseña cambiada. Las demás sesiones abiertas se cerraron.');
Http::redirect('/admin/perfil');
