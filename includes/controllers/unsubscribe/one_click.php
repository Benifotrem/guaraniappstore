<?php
/**
 * POST /baja/one-click/{token} · Baja de un clic (RFC 8058).
 * El cliente de correo envía "List-Unsubscribe=One-Click" en el cuerpo.
 * Da de baja al instante, no pide nada más y responde 200.
 * (No lleva CSRF: la petición llega por diseño desde otro origen.)
 */
Http::noStore();
header('Content-Type: text/plain; charset=utf-8');

$token = (string) ($params['token'] ?? '');
$data  = UnsubscribeToken::verify($token);
if ($data === null) {
    http_response_code(400);
    echo "Enlace de baja no válido.\n";
    return;
}

$value = $_POST['List-Unsubscribe'] ?? null;
if ($value === null) {
    parse_str((string) Http::rawBody(4096), $body);
    $value = $body['List-Unsubscribe'] ?? null;
}
if ($value !== 'One-Click') {
    http_response_code(400);
    echo "Falta List-Unsubscribe=One-Click.\n";
    return;
}

Suppression::unsubscribe(EmailHash::of($data['email']), $data['brand'], 'one_click', 'one_click', $data['campaign']);
http_response_code(200);
echo "Baja registrada.\n";
