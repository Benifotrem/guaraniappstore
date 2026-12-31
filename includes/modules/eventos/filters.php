<?php
/** @return array{0: array<string,string>, 1: string, 2: array} [filtros, WHERE, parámetros] */
return static function (array $src): array {
    $f = [
        'channel' => AdminUi::enumParam($src['channel'] ?? null, Suppression::CHANNELS),
        'result'  => AdminUi::enumParam($src['result'] ?? null, array_keys(AdminUi::RESULT_LABELS)),
        'brand'   => AdminUi::enumParam($src['brand'] ?? null, array_merge([Brands::ALL], array_keys(Brands::all()))),
        'from'    => AdminUi::dateParam($src['from'] ?? null),
        'to'      => AdminUi::dateParam($src['to'] ?? null),
    ];
    $where = [];
    $params = [];
    foreach (['channel', 'result', 'brand'] as $k) {
        if ($f[$k] !== '') {
            $where[] = "{$k} = ?";
            $params[] = $f[$k];
        }
    }
    if ($f['from'] !== '') {
        $where[] = 'created_at >= ?';
        $params[] = AdminUi::utcBound($f['from']);
    }
    if ($f['to'] !== '') {
        $where[] = 'created_at < ?';
        $params[] = AdminUi::utcBound($f['to'], true);
    }
    return [$f, $where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
};
