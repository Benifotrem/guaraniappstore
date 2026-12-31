<?php
/** Baja manual desde el panel (motivo y canal "manual"). Solo se guarda la huella. */
$email = EmailHash::normalize(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
$brand = is_string($_POST['brand'] ?? null) ? $_POST['brand'] : Brands::ALL;
if (!EmailHash::isValid($email)) {
    AdminUi::flash('error', 'Escribí una dirección de email válida.');
    Http::redirect('/admin/bajas');
}
if ($brand !== Brands::ALL && !Brands::exists($brand)) {
    AdminUi::flash('error', 'Marca no válida.');
    Http::redirect('/admin/bajas');
}
$campaign = is_string($_POST['note'] ?? null) ? trim($_POST['note']) : '';
$campaign = $campaign !== '' ? 'panel:' . mb_substr(preg_replace('/[^\p{L}\p{N} _.\-]/u', '', $campaign) ?? '', 0, 90) : 'panel';

$hash = EmailHash::of($email);
$res = Suppression::unsubscribe($hash, $brand, 'manual', 'manual', $campaign, null, 'manual');
AdminAuth::audit('suppression_manual', 'hash=' . substr($hash, 0, 12) . ' marca=' . $brand . ' resultado=' . $res['result']);
AdminUi::flash('ok', $res['already']
    ? mask_email($email) . ' ya estaba excluida.'
    : 'Baja registrada para ' . mask_email($email) . '. ' . Suppression::confirmationText($brand));
Http::redirect('/admin/bajas');
