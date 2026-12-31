<?php
/**
 * Filtros comunes del listado y la exportación.
 * @return array{0: array<string,string>, 1: string, 2: array} [filtros, WHERE, parámetros]
 */
return static function (array $src): array {
    $brands = array_merge([Brands::ALL], array_keys(Brands::all()));
    $f = [
        'brand'  => AdminUi::enumParam($src['brand'] ?? null, $brands),
        'reason' => AdminUi::enumParam($src['reason'] ?? null, Suppression::REASONS),
        'from'   => AdminUi::dateParam($src['from'] ?? null),
        'to'     => AdminUi::dateParam($src['to'] ?? null),
    ];
    $where = [];
    $params = [];
    if ($f['brand'] !== '') {
        $where[] = 'brand = ?';
        $params[] = $f['brand'];
    }
    if ($f['reason'] !== '') {
        $where[] = 'reason = ?';
        $params[] = $f['reason'];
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
