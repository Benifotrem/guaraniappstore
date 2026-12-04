<?php
/**
 * Lógica del buzón de bajas (independiente de IMAP para poder probarla).
 *
 * Un mensaje se procesa si:
 *   a) va dirigido a baja@ (To, Cc o Delivered-To), o
 *   b) su asunto contiene "baja-{token}" con un token de firma válida.
 *
 * Con token válido → baja de ese email y esa marca.
 * Sin token válido → baja de la dirección del remitente (todas las marcas).
 * Después se responde con una confirmación (si el correo saliente está
 * activo y el remitente no es un sistema automático).
 */
final class MailboxProcessor
{
    private const TOKEN_RE = '/baja-([A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]{43})/';

    /**
     * @param array{message_id?: string, from?: string, to?: string[], cc?: string[], delivered_to?: string[],
     *              subject?: string, auto_submitted?: string, precedence?: string, return_path?: string} $msg
     * @return array{action: string, detail?: string}
     *   action: unsubscribed | already | already_processed | ignored | invalid_sender
     *   El llamador mueve el mensaje a "Bajas procesadas" salvo si action = ignored.
     */
    public static function process(array $msg): array
    {
        $target  = EmailHash::normalize((string) Config::get('imap.target_address', Config::get('company.unsubscribe_email')));
        $subject = (string) ($msg['subject'] ?? '');
        $recipients = array_map([EmailHash::class, 'normalize'], array_merge(
            (array) ($msg['to'] ?? []), (array) ($msg['cc'] ?? []), (array) ($msg['delivered_to'] ?? [])
        ));
        $addressed = in_array($target, $recipients, true);

        $tokenData = null;
        if (preg_match(self::TOKEN_RE, $subject, $m)) {
            $tokenData = UnsubscribeToken::verify($m[1]);
        }
        if (!$addressed && $tokenData === null) {
            return ['action' => 'ignored'];
        }

        $messageId = trim((string) ($msg['message_id'] ?? ''));
        $eventKey  = hash('sha256', 'mailbox|' . ($messageId !== '' ? $messageId : json_encode([$msg['from'] ?? '', $subject])));
        if (Suppression::eventSeen($eventKey)) {
            return ['action' => 'already_processed'];
        }

        $sender = EmailHash::normalize(self::extractAddress((string) ($msg['from'] ?? '')));

        if ($tokenData !== null) {
            $email = $tokenData['email'];
            $brand = $tokenData['brand'];
            $campaign = $tokenData['campaign'];
            $type = 'mailbox_token';
        } else {
            if (!EmailHash::isValid($sender)) {
                Suppression::logEvent('mailbox', 'mailbox_sender', 'invalid', null, null, null, null, $eventKey, 'remitente no válido');
                return ['action' => 'invalid_sender'];
            }
            $email = $sender;
            $brand = Brands::ALL;
            $campaign = null;
            $type = 'mailbox_sender';
        }

        $res = Suppression::unsubscribe(EmailHash::of($email), $brand, 'mailbox', 'mailbox', $campaign, $eventKey, $type);

        if (self::canReply($msg, $sender)) {
            $text = "Hola:\n\n"
                . 'Confirmamos la baja de ' . mask_email($email) . '. ' . Suppression::confirmationText($brand) . "\n\n"
                . 'Más información: ' . url('comunicaciones') . "\n\n"
                . Config::get('company.legal_name') . "\n";
            Mailer::send($sender, 'Confirmación de baja', $text, null, [
                'reply_to'       => (string) Config::get('company.contact_email'),
                'auto_submitted' => true,
                'in_reply_to'    => $messageId !== '' ? $messageId : null,
            ]);
        }

        return ['action' => $res['already'] ? 'already' : 'unsubscribed'];
    }

    /** Extrae la dirección de "Nombre <dir@dominio>" o "dir@dominio". */
    public static function extractAddress(string $from): string
    {
        if (preg_match('/<([^<>\s]+@[^<>\s]+)>/', $from, $m)) {
            return $m[1];
        }
        return trim($from, " \t\"'");
    }

    /** Evita bucles y respuestas a sistemas automáticos o a nuestros propios buzones. */
    private static function canReply(array $msg, string $sender): bool
    {
        if (!Mailer::enabled() || !EmailHash::isValid($sender)) {
            return false;
        }
        $auto = strtolower((string) ($msg['auto_submitted'] ?? ''));
        if ($auto !== '' && $auto !== 'no') {
            return false;
        }
        if (in_array(strtolower((string) ($msg['precedence'] ?? '')), ['bulk', 'junk', 'list', 'auto_reply'], true)) {
            return false;
        }
        if (trim((string) ($msg['return_path'] ?? '')) === '<>') {
            return false;
        }
        if (preg_match('/^(mailer-daemon|postmaster|no-?reply|do-?not-?reply)@/i', $sender)) {
            return false;
        }
        $own = [
            EmailHash::normalize((string) Config::get('mail.from_email')),
            EmailHash::normalize((string) Config::get('imap.user')),
            EmailHash::normalize((string) Config::get('company.unsubscribe_email')),
            EmailHash::normalize((string) Config::get('company.contact_email')),
        ];
        return !in_array($sender, $own, true);
    }
}
