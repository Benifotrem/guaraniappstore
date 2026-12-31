<?php
/**
 * Token firmado de los enlaces de baja.
 *
 *   token = base64url(email|marca|campaña|fecha) . "." . base64url(HMAC-SHA256(payload, clave))
 *
 *  - email: normalizado (minúsculas, sin espacios)
 *  - marca: slug configurado en config.php → brands
 *  - campaña: [A-Za-z0-9_.-]{0,64} (puede ir vacía)
 *  - fecha: AAAA-MM-DD de emisión
 *
 * Sin una firma válida no se da de baja a nadie. La clave HMAC solo vive en
 * config.php (security.unsubscribe_token_key); el worker pide los tokens a
 * POST /api/tokens/unsubscribe y no necesita conocerla.
 *
 * Nota: el payload va codificado, no cifrado; quien tenga el enlace puede
 * leer el email del destinatario (es su propio email).
 */
final class UnsubscribeToken
{
    public const CAMPAIGN_RE = '/^[A-Za-z0-9_.\-]{0,64}$/';

    public static function create(string $email, string $brand, string $campaign = '', ?string $date = null): string
    {
        $email = EmailHash::normalize($email);
        if (!EmailHash::isValid($email)) {
            throw new InvalidArgumentException('email no válido');
        }
        if (!Brands::isValidSlug($brand) || !Brands::exists($brand)) {
            throw new InvalidArgumentException('marca no válida');
        }
        if (!preg_match(self::CAMPAIGN_RE, $campaign)) {
            throw new InvalidArgumentException('campaña no válida');
        }
        $date ??= gmdate('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new InvalidArgumentException('fecha no válida');
        }
        $payload = implode('|', [$email, $brand, $campaign, $date]);
        return self::b64($payload) . '.' . self::b64(self::sign($payload));
    }

    /**
     * @return array{email: string, brand: string, campaign: string, date: string}|null
     */
    public static function verify(string $token): ?array
    {
        if (strlen($token) > 600 || !preg_match('/^([A-Za-z0-9_\-]+)\.([A-Za-z0-9_\-]{43})$/', $token, $m)) {
            return null;
        }
        $payload = self::unb64($m[1]);
        $sig     = self::unb64($m[2]);
        if ($payload === null || $sig === null || !hash_equals(self::sign($payload), $sig)) {
            return null;
        }
        $parts = explode('|', $payload);
        if (count($parts) !== 4) {
            return null;
        }
        [$email, $brand, $campaign, $date] = $parts;
        if (!EmailHash::isValid($email) || !Brands::isValidSlug($brand) || !Brands::exists($brand)
            || !preg_match(self::CAMPAIGN_RE, $campaign) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        $ttl = (int) Config::get('security.unsubscribe_token_ttl_days', 0);
        if ($ttl > 0 && strtotime($date . ' 00:00:00 UTC') < time() - $ttl * 86400) {
            return null;
        }
        return ['email' => $email, 'brand' => $brand, 'campaign' => $campaign, 'date' => $date];
    }

    /** URLs y cabeceras de baja para un email de campaña (RFC 2369 + RFC 8058). */
    public static function links(string $token): array
    {
        $unsubscribe = url('baja/' . $token);
        $oneClick    = url('baja/one-click/' . $token);
        $mailbox     = (string) Config::get('company.unsubscribe_email', 'baja@guaraniappstore.com');
        $mailto      = 'mailto:' . $mailbox . '?subject=baja-' . $token;
        return [
            'token'           => $token,
            'unsubscribe_url' => $unsubscribe,
            'one_click_url'   => $oneClick,
            'mailto'          => $mailto,
            'headers'         => [
                'List-Unsubscribe'      => "<{$oneClick}>, <{$mailto}>",
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            ],
        ];
    }

    private static function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, Config::secret('security.unsubscribe_token_key'), true);
    }

    private static function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function unb64(string $data): ?string
    {
        $out = base64_decode(strtr($data, '-_', '+/'), true);
        return $out === false ? null : $out;
    }
}
