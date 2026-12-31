<?php
/**
 * Comprueba si una dirección está excluida. El email se convierte en huella
 * y se descarta: no se guarda ni se registra; solo se muestra enmascarado.
 */
$email = EmailHash::normalize(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
if (!EmailHash::isValid($email)) {
    AdminUi::flash('error', 'Escribí una dirección de email válida.');
    Http::redirect('/admin/bajas');
}
$hash = EmailHash::of($email);
$rows = Database::getInstance()->fetchAll(
    'SELECT brand, reason, source_campaign, created_at FROM email_suppressions WHERE email_hash = ? ORDER BY id',
    [$hash]
);
$_SESSION['_lookup'] = [
    'masked'  => mask_email($email),
    'hash'    => $hash,
    'rows'    => $rows,
    'global'  => Suppression::isGlobalMode(),
];
AdminAuth::audit('suppression_lookup', 'hash=' . substr($hash, 0, 12) . ' encontrado=' . ($rows ? 'sí' : 'no'));
Http::redirect('/admin/bajas#consulta');
