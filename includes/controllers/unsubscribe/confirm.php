<?php
/**
 * POST /baja/{token} con CSRF: registra la baja.
 */
Http::noStore();
$token = (string) ($params['token'] ?? '');
$data  = UnsubscribeToken::verify($token);

if ($data === null) {
    http_response_code(400);
    View::render('unsubscribe/page', ['state' => 'invalid', 'page_title' => 'Enlace de baja no válido', 'noindex' => true]);
    return;
}

$common = [
    'masked'     => mask_email($data['email']),
    'brandName'  => Brands::name($data['brand']),
    'token'      => $token,
    'global'     => Suppression::isGlobalMode(),
    'page_title' => 'Darte de baja',
    'noindex'    => true,
];

if (!Csrf::verify('baja', $_POST['_csrf'] ?? null, $token, 86400)) {
    // Formulario caducado o manipulado: se vuelve a pedir la confirmación.
    View::render('unsubscribe/page', $common + [
        'state'  => 'confirm',
        'csrf'   => Csrf::issue('baja', $token),
        'notice' => 'Por seguridad, confirmá de nuevo la baja.',
    ]);
    return;
}

$res = Suppression::unsubscribe(EmailHash::of($data['email']), $data['brand'], 'link', 'link', $data['campaign']);

View::render('unsubscribe/page', $common + [
    'state'        => $res['already'] ? 'already' : 'done',
    'confirmation' => Suppression::confirmationText($data['brand']),
]);
