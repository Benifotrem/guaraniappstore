<?php
/**
 * GET /baja/{token} (y GET /baja/one-click/{token}).
 * Muestra la marca y el email parcialmente oculto con un botón
 * "Confirmar baja". Un GET NUNCA da de baja: los antivirus de correo abren
 * los enlaces automáticamente.
 */
Http::noStore();
$token = (string) ($params['token'] ?? '');
$data  = UnsubscribeToken::verify($token);

if ($data === null) {
    http_response_code(400);
    View::render('unsubscribe/page', ['state' => 'invalid', 'page_title' => 'Enlace de baja no válido', 'noindex' => true]);
    return;
}

$already = Suppression::isSuppressed(EmailHash::of($data['email']), $data['brand']);

View::render('unsubscribe/page', [
    'state'      => $already ? 'already' : 'confirm',
    'masked'     => mask_email($data['email']),
    'brandName'  => Brands::name($data['brand']),
    'token'      => $token,
    'csrf'       => Csrf::issue('baja', $token),
    'global'     => Suppression::isGlobalMode(),
    'page_title' => 'Darte de baja',
    'noindex'    => true,
]);
