<?php
/**
 * POST /api/tokens/unsubscribe
 * Genera los tokens firmados para que el worker no necesite la clave HMAC.
 *
 * Individual: {"email": "...", "brand": "digamelo", "campaign": "2026-12-pymes"}
 * Por lotes:  {"items": [{"email": "...", "brand": "...", "campaign": "..."}, ...]}
 *
 * Respuesta individual: {"ok": true, "token": "...", "unsubscribe_url": "...",
 *   "one_click_url": "...", "mailto": "...", "headers": {"List-Unsubscribe": "...",
 *   "List-Unsubscribe-Post": "List-Unsubscribe=One-Click"}}
 * Respuesta por lotes: {"ok": true, "items": [ {...igual que arriba...} | {"ok": false, "error": "..."} ]}
 *   en el MISMO ORDEN que la petición.
 */
ApiAuth::require('tokens');
$max = (int) Config::get('api.batch_max', 1000);
$in = Http::jsonBody(max(65536, $max * 400));
if (!is_array($in)) {
    Http::json(['ok' => false, 'error' => 'invalid_body'], 422);
}

$build = static function ($item): array {
    if (!is_array($item)) {
        return ['ok' => false, 'error' => 'invalid_item'];
    }
    $email    = (string) ($item['email'] ?? '');
    $brand    = (string) ($item['brand'] ?? '');
    $campaign = (string) ($item['campaign'] ?? '');
    if (!EmailHash::isValid($email)) {
        return ['ok' => false, 'error' => 'invalid_email'];
    }
    $b = Brands::get($brand);
    if ($b === null || empty($b['active'])) {
        return ['ok' => false, 'error' => 'invalid_brand'];
    }
    if (!preg_match(UnsubscribeToken::CAMPAIGN_RE, $campaign)) {
        return ['ok' => false, 'error' => 'invalid_campaign'];
    }
    return ['ok' => true] + UnsubscribeToken::links(UnsubscribeToken::create($email, $brand, $campaign));
};

if (isset($in['items'])) {
    if (!is_array($in['items']) || !array_is_list($in['items']) || count($in['items']) === 0) {
        Http::json(['ok' => false, 'error' => 'invalid_body'], 422);
    }
    if (count($in['items']) > $max) {
        Http::json(['ok' => false, 'error' => 'batch_too_large', 'max' => $max], 413);
    }
    Http::json(['ok' => true, 'items' => array_map($build, $in['items'])]);
}

$one = $build($in);
Http::json($one, $one['ok'] ? 200 : 422);
