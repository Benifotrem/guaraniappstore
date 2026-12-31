<?php
/**
 * Envío de emails por SMTP autenticado (Hostinger), sin dependencias.
 *
 *  - SSL implícito (puerto 465) o STARTTLS (587), con verificación del
 *    certificado. Nunca se usa mail() ni se envía sin cifrado.
 *  - Mensajes multipart/alternative (texto + HTML opcional) en UTF-8.
 *  - No registra destinatarios ni contenido (solo el código de error).
 */
final class Mailer
{
    /** Sustituible en tests: fn(array $message): bool */
    public static $transport = null;

    private $socket = null;

    public static function enabled(): bool
    {
        return self::$transport !== null
            || (Config::get('mail.enabled') && (string) Config::get('mail.password', '') !== '');
    }

    /**
     * @param array $options ['reply_to' => string, 'auto_submitted' => bool, 'in_reply_to' => string]
     */
    public static function send(string $to, string $subject, string $text, ?string $html = null, array $options = []): bool
    {
        if (!self::enabled()) {
            return false;
        }
        $replyTo = $options['reply_to'] ?? (string) Config::get('mail.reply_to', '');
        foreach ([$to, $subject, $replyTo, $options['in_reply_to'] ?? ''] as $value) {
            if (preg_match('/[\r\n]/', $value)) {
                Logger::warning('mail.header_injection_blocked');
                return false;
            }
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || ($replyTo !== '' && !filter_var($replyTo, FILTER_VALIDATE_EMAIL))) {
            return false;
        }

        $message = [
            'to'             => $to,
            'subject'        => $subject,
            'text'           => $text,
            'html'           => $html,
            'reply_to'       => $replyTo,
            'auto_submitted' => !empty($options['auto_submitted']),
            'in_reply_to'    => $options['in_reply_to'] ?? null,
        ];
        if (self::$transport !== null) {
            return (bool) (self::$transport)($message);
        }

        try {
            (new self())->deliver($message);
            return true;
        } catch (Throwable $e) {
            Logger::warning('mail.send_failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    // ------------------------------------------------------------------

    private function deliver(array $m): void
    {
        $host    = (string) Config::get('mail.host', 'smtp.hostinger.com');
        $port    = (int) Config::get('mail.port', 465);
        $enc     = (string) Config::get('mail.encryption', 'ssl');
        $timeout = (int) Config::get('mail.timeout', 15);
        $from    = (string) Config::get('mail.from_email');

        $context = stream_context_create(['ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'peer_name'         => $host,
            'SNI_enabled'       => true,
        ]]);
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $this->socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$this->socket) {
            throw new RuntimeException("conexión SMTP fallida ({$errno})");
        }
        stream_set_timeout($this->socket, $timeout);

        try {
            $this->expect(220);
            $ehloHost = parse_url((string) Config::get('site.url', 'https://localhost'), PHP_URL_HOST) ?: 'localhost';
            $this->command("EHLO {$ehloHost}", 250);

            if ($enc === 'tls') {
                $this->command('STARTTLS', 220);
                if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new RuntimeException('STARTTLS fallido');
                }
                $this->command("EHLO {$ehloHost}", 250);
            } elseif ($enc !== 'ssl') {
                throw new RuntimeException('cifrado SMTP obligatorio (ssl o tls)');
            }

            $this->command('AUTH LOGIN', 334);
            $this->command(base64_encode((string) Config::get('mail.username')), 334);
            $this->command(base64_encode((string) Config::get('mail.password')), 235);

            $this->command("MAIL FROM:<{$from}>", 250);
            $this->command("RCPT TO:<{$m['to']}>", [250, 251]);
            $this->command('DATA', 354);
            $this->write(self::build($m) . "\r\n.");
            $this->expect(250);
            $this->command('QUIT', 221);
        } finally {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    /** Construye el mensaje MIME completo (cabeceras + cuerpo) con puntos escapados. */
    public static function build(array $m): string
    {
        $from     = (string) Config::get('mail.from_email');
        $fromName = (string) Config::get('mail.from_name', '');
        $domain   = substr(strrchr($from, '@') ?: '@localhost', 1);
        $boundary = 'b' . bin2hex(random_bytes(12));

        $headers = [
            'Date: ' . date('r'),
            'From: ' . ($fromName !== '' ? self::encodeHeader($fromName) . ' ' : '') . "<{$from}>",
            "To: <{$m['to']}>",
            'Subject: ' . self::encodeHeader($m['subject']),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
        ];
        if (!empty($m['reply_to'])) {
            $headers[] = "Reply-To: <{$m['reply_to']}>";
        }
        if (!empty($m['auto_submitted'])) {
            $headers[] = 'Auto-Submitted: auto-replied';
            $headers[] = 'X-Auto-Response-Suppress: All';
        }
        if (!empty($m['in_reply_to'])) {
            $headers[] = 'In-Reply-To: ' . $m['in_reply_to'];
            $headers[] = 'References: ' . $m['in_reply_to'];
        }

        if (empty($m['html'])) {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: quoted-printable';
            $body = self::qp($m['text']);
        } else {
            $headers[] = "Content-Type: multipart/alternative; boundary=\"{$boundary}\"";
            $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
                . self::qp($m['text'])
                . "\r\n--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
                . self::qp($m['html'])
                . "\r\n--{$boundary}--";
        }

        $raw = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        // Escapado de puntos al inicio de línea (RFC 5321 §4.5.2)
        return preg_replace('/^\./m', '..', $raw);
    }

    private static function encodeHeader(string $value): string
    {
        return preg_match('/[^\x20-\x7E]/', $value) ? '=?UTF-8?B?' . base64_encode($value) . '?=' : $value;
    }

    private static function qp(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        return quoted_printable_encode(str_replace("\n", "\r\n", $text));
    }

    private function command(string $line, int|array $expect): string
    {
        $this->write($line);
        return $this->expect($expect);
    }

    private function write(string $data): void
    {
        if (fwrite($this->socket, $data . "\r\n") === false) {
            throw new RuntimeException('escritura SMTP fallida');
        }
    }

    private function expect(int|array $codes): string
    {
        $response = '';
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, (array) $codes, true)) {
            // Solo el código: la respuesta podría contener direcciones.
            throw new RuntimeException("respuesta SMTP inesperada ({$code})");
        }
        return $response;
    }
}
