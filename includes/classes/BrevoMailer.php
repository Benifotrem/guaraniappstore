<?php
/**
 * Envío de emails transaccionales por la API de Brevo (OPCIONAL).
 *
 * Si brevo.api_key está vacío, enabled() devuelve false y send() no hace
 * nada: el centro de bajas funciona igual sin Brevo.
 * Nunca se registra el destinatario ni el contenido.
 */
final class BrevoMailer
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    /** Sustituible en tests: fn(array $payload): bool */
    public static $transport = null;

    public static function enabled(): bool
    {
        return trim((string) Config::get('brevo.api_key', '')) !== '' || self::$transport !== null;
    }

    public static function send(
        string $toEmail,
        string $subject,
        string $html,
        string $text,
        ?string $replyTo = null,
        array $tags = []
    ): bool {
        if (!self::enabled()) {
            return false;
        }
        $payload = [
            'sender'      => ['email' => (string) Config::get('brevo.sender_email'), 'name' => (string) Config::get('brevo.sender_name', 'Guarani App Store')],
            'to'          => [['email' => $toEmail]],
            'subject'     => $subject,
            'htmlContent' => $html,
            'textContent' => $text,
        ];
        if ($replyTo !== null && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $payload['replyTo'] = ['email' => $replyTo];
        }
        if ($tags) {
            $payload['tags'] = array_values($tags);
        }

        if (self::$transport !== null) {
            return (bool) (self::$transport)($payload);
        }

        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => [
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . Config::get('brevo.api_key'),
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno  = curl_errno($ch);
        curl_close($ch);

        if ($errno !== 0 || $status < 200 || $status >= 300) {
            Logger::warning('brevo.send_failed', ['http' => $status, 'curl' => $errno, 'tags' => implode(',', $tags)]);
            return false;
        }
        return true;
    }
}
