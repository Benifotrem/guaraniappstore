<?php
/**
 * Lista de exclusión común a todas las marcas y sociedades del grupo.
 *
 *  - Solo se guarda el HMAC del email (EmailHash), nunca el email en claro.
 *  - brand = marca de origen de la baja ('all' si no se conoce).
 *  - Modo global (por defecto): cualquier fila excluye de todas las marcas.
 *    Modo per_brand: excluye de su marca; las filas 'all' excluyen de todas.
 *  - add() es idempotente (UNIQUE email_hash + brand).
 */
final class Suppression
{
    public const REASONS  = ['link', 'one_click', 'mailbox', 'manual', 'spam_complaint', 'hard_bounce'];
    public const CHANNELS = ['link', 'one_click', 'mailbox', 'manual', 'api'];

    public static function isGlobalMode(): bool
    {
        return Config::get('suppression.mode', 'global') !== 'per_brand';
    }

    /** ¿Está excluido este hash para esta marca (o para cualquiera si $brand es null)? */
    public static function isSuppressed(string $hash, ?string $brand = null): bool
    {
        $db = Database::getInstance();
        if ($brand === null || self::isGlobalMode()) {
            return (bool) $db->fetchColumn('SELECT 1 FROM email_suppressions WHERE email_hash = ? LIMIT 1', [$hash]);
        }
        return (bool) $db->fetchColumn(
            "SELECT 1 FROM email_suppressions WHERE email_hash = ? AND (brand = ? OR brand = 'all') LIMIT 1",
            [$hash, $brand]
        );
    }

    /**
     * Comprueba muchos hashes de una vez.
     * @param string[] $hashes
     * @return array<string, bool> hash => excluido
     */
    public static function suppressedMap(array $hashes, ?string $brand = null): array
    {
        $result = array_fill_keys($hashes, false);
        if (!$hashes) {
            return $result;
        }
        $db = Database::getInstance();
        foreach (array_chunk(array_values(array_unique($hashes)), 500) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            if ($brand === null || self::isGlobalMode()) {
                $rows = $db->fetchAll("SELECT DISTINCT email_hash FROM email_suppressions WHERE email_hash IN ({$in})", $chunk);
            } else {
                $rows = $db->fetchAll(
                    "SELECT DISTINCT email_hash FROM email_suppressions WHERE email_hash IN ({$in}) AND (brand = ? OR brand = 'all')",
                    array_merge($chunk, [$brand])
                );
            }
            foreach ($rows as $row) {
                $result[$row['email_hash']] = true;
            }
        }
        return $result;
    }

    /**
     * Da de baja. Devuelve 'added' (nueva fila) o 'duplicate' (ya existía para esa marca).
     */
    public static function add(string $hash, string $brand, string $reason, ?string $campaign = null): string
    {
        if (!EmailHash::isHash($hash)) {
            throw new InvalidArgumentException('hash no válido');
        }
        if ($brand !== Brands::ALL && !Brands::isValidSlug($brand)) {
            throw new InvalidArgumentException('marca no válida');
        }
        if (!in_array($reason, self::REASONS, true)) {
            throw new InvalidArgumentException('motivo no válido');
        }
        $campaign = ($campaign !== null && $campaign !== '') ? mb_substr($campaign, 0, 100) : null;

        $db = Database::getInstance();
        $verb = $db->driver() === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
        $affected = $db->execute(
            "{$verb} INTO email_suppressions (email_hash, brand, reason, source_campaign, created_at) VALUES (?, ?, ?, ?, ?)",
            [$hash, $brand, $reason, $campaign, gmdate('Y-m-d H:i:s')]
        );
        return $affected > 0 ? 'added' : 'duplicate';
    }

    /**
     * Baja completa con registro del evento. Devuelve:
     *   ['result' => added|duplicate, 'already' => bool (ya estaba excluido antes)]
     */
    public static function unsubscribe(
        string $hash,
        string $brand,
        string $reason,
        string $channel,
        ?string $campaign = null,
        ?string $eventKey = null,
        string $eventType = 'unsubscribe'
    ): array {
        $already = self::isSuppressed($hash, $brand === Brands::ALL ? null : $brand);
        $result  = self::add($hash, $brand, $reason, $campaign);
        self::logEvent($channel, $eventType, $result, $hash, $brand, $reason, $campaign, $eventKey);
        return ['result' => $result, 'already' => $already || $result === 'duplicate'];
    }

    /** ¿Ya se procesó un evento con esta clave de idempotencia? */
    public static function eventSeen(string $eventKey): bool
    {
        return (bool) Database::getInstance()->fetchColumn('SELECT 1 FROM suppression_events WHERE event_key = ? LIMIT 1', [$eventKey]);
    }

    /** Registra un evento (nunca con el email en claro). Ignora duplicados de event_key. */
    public static function logEvent(
        string $channel,
        string $eventType,
        string $result,
        ?string $hash = null,
        ?string $brand = null,
        ?string $reason = null,
        ?string $campaign = null,
        ?string $eventKey = null,
        ?string $detail = null
    ): void {
        $db = Database::getInstance();
        $verb = $db->driver() === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
        $db->execute(
            "{$verb} INTO suppression_events
                (channel, event_key, event_type, email_hash, brand, reason, source_campaign, result, detail, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $channel, $eventKey, mb_substr($eventType, 0, 40), $hash, $brand, $reason,
                $campaign !== null && $campaign !== '' ? mb_substr($campaign, 0, 100) : null,
                $result, $detail !== null ? mb_substr(Logger::redact($detail), 0, 255) : null, gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /** Mensaje de confirmación según el modo. */
    public static function confirmationText(string $brand): string
    {
        if (self::isGlobalMode() || $brand === Brands::ALL) {
            return 'No volverás a recibir comunicaciones de Guarani App Store ni de sus marcas.';
        }
        return 'No volverás a recibir comunicaciones de ' . Brands::name($brand) . '.';
    }
}
