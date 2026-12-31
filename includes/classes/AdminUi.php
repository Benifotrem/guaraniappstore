<?php
/**
 * Utilidades de presentación del panel: fechas, filtros, paginación,
 * avisos de un solo uso y exportación CSV.
 */
final class AdminUi
{
    public const PER_PAGE = 50;

    public const REASON_LABELS = [
        'link'           => 'Enlace de baja',
        'one_click'      => 'Baja de un clic',
        'mailbox'        => 'Buzón de bajas',
        'manual'         => 'Manual (panel)',
        'spam_complaint' => 'Queja de spam',
        'hard_bounce'    => 'Rebote permanente',
    ];

    public const CHANNEL_LABELS = [
        'link'      => 'Enlace',
        'one_click' => 'Un clic',
        'mailbox'   => 'Buzón',
        'manual'    => 'Manual',
        'api'       => 'API',
    ];

    public const RESULT_LABELS = [
        'added'     => 'Nueva baja',
        'duplicate' => 'Ya existía',
        'ignored'   => 'Ignorado',
        'invalid'   => 'No válido',
        'error'     => 'Error',
    ];

    public static function label(array $map, ?string $key): string
    {
        return $key === null ? '—' : ($map[$key] ?? $key);
    }

    public static function brandLabel(?string $slug): string
    {
        if ($slug === null || $slug === '') {
            return '—';
        }
        return $slug === Brands::ALL ? 'Todas' : Brands::name($slug);
    }

    /** Fecha UTC de la base de datos → hora local del sitio (dd/mm/aaaa hh:mm). */
    public static function localTime(?string $utc): string
    {
        if ($utc === null || $utc === '') {
            return '—';
        }
        $d = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        return $d->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('d/m/Y H:i');
    }

    /** Hash abreviado para mostrar en tablas. */
    public static function shortHash(?string $hash): string
    {
        return $hash ? substr($hash, 0, 12) . '…' : '—';
    }

    /** Valida una fecha AAAA-MM-DD de un filtro. */
    public static function dateParam(mixed $value): string
    {
        $v = is_string($value) ? trim($value) : '';
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : '';
    }

    /** Fecha local AAAA-MM-DD → límite UTC (inicio del día o inicio del día siguiente). */
    public static function utcBound(string $localDate, bool $end = false): string
    {
        $d = new DateTimeImmutable($localDate . ' 00:00:00', new DateTimeZone(date_default_timezone_get()));
        if ($end) {
            $d = $d->modify('+1 day');
        }
        return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /** Lee un filtro de una lista cerrada; '' si no es válido. */
    public static function enumParam(mixed $value, array $allowed): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : '';
    }

    public static function page(mixed $value): int
    {
        return max(1, min(100000, (int) (is_string($value) ? $value : 1)));
    }

    /** Query string de filtros (sin valores vacíos). */
    public static function query(array $params): string
    {
        $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
        return $params ? '?' . http_build_query($params) : '';
    }

    // ---------------------------------------------------------- avisos

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return array<int, array{type: string, message: string}> */
    public static function takeFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($f) ? $f : [];
    }

    // ------------------------------------------------------------- CSV

    /** Cabeceras de descarga CSV (UTF-8 con BOM para Excel). */
    public static function csvStart(string $basename): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_-]/', '', $basename) . '-' . date('Ymd-His') . '.csv"');
            header('Cache-Control: no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
        }
        echo "\xEF\xBB\xBF";
    }

    /** Una fila CSV, neutralizando fórmulas (=, +, -, @, tabulador, retorno). */
    public static function csvLine(array $fields): string
    {
        $out = [];
        foreach ($fields as $f) {
            $f = (string) ($f ?? '');
            if ($f !== '' && in_array($f[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $f = "'" . $f;
            }
            $out[] = '"' . str_replace('"', '""', $f) . '"';
        }
        return implode(',', $out) . "\r\n";
    }
}
