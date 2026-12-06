<?php
/**
 * POST /api/suppressions/check-batch
 * Cuerpo: {"emails": ["a@x.com.py", "b@y.com.py"], "brand": "virusyry"}  (brand opcional)
 * Respuesta: {"ok": true, "count": 2, "suppressed_count": 1, "results": [true, false]}
 *   results va en el MISMO ORDEN que emails (no se devuelven direcciones).
 *   Un email con formato no válido devuelve null en su posición.
 */
ApiAuth::require('check_batch');
$max = (int) Config::get('api.batch_max', 1000);
$in = Http::jsonBody(max(65536, $max * 300));
$emails = is_array($in) ? ($in['emails'] ?? null) : null;
$brand  = is_array($in) && isset($in['brand']) && $in['brand'] !== '' ? (string) $in['brand'] : null;

if (!is_array($emails) || !array_is_list($emails) || count($emails) === 0) {
    Http::json(['ok' => false, 'error' => 'invalid_body'], 422);
}
if (count($emails) > $max) {
    Http::json(['ok' => false, 'error' => 'batch_too_large', 'max' => $max], 413);
}
if ($brand !== null && (!Brands::isValidSlug($brand) || !Brands::exists($brand))) {
    Http::json(['ok' => false, 'error' => 'invalid_brand'], 422);
}

$hashes = [];
foreach ($emails as $i => $email) {
    $hashes[$i] = is_string($email) && EmailHash::isValid($email) ? EmailHash::of($email) : null;
}
$map = Suppression::suppressedMap(array_values(array_filter($hashes)), $brand);
$results = array_map(fn($h) => $h === null ? null : $map[$h], $hashes);

Http::json([
    'ok'               => true,
    'count'            => count($results),
    'suppressed_count' => count(array_filter($results, fn($r) => $r === true)),
    'results'          => $results,
]);
