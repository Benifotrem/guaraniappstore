<?php
/**
 * POST /api/suppressions/check
 * Cuerpo: {"email": "info@negocio.com.py", "brand": "digamelo"}   (brand opcional)
 * Respuesta: {"ok": true, "suppressed": true|false}
 * Ni el cuerpo ni el email se registran nunca.
 */
ApiAuth::require('check');
$in = Http::jsonBody(8192);
$email = is_array($in) ? (string) ($in['email'] ?? '') : '';
$brand = is_array($in) && isset($in['brand']) && $in['brand'] !== '' ? (string) $in['brand'] : null;

if (!EmailHash::isValid($email)) {
    Http::json(['ok' => false, 'error' => 'invalid_email'], 422);
}
if ($brand !== null && (!Brands::isValidSlug($brand) || !Brands::exists($brand))) {
    Http::json(['ok' => false, 'error' => 'invalid_brand'], 422);
}
Http::json(['ok' => true, 'suppressed' => Suppression::isSuppressed(EmailHash::of($email), $brand)]);
