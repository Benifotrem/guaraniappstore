<?php
/**
 * Tarea programada: procesa el buzón de bajas (alias baja@ de Google Workspace).
 * hPanel → Avanzado → Tareas Cron, cada 10 minutos:
 *   0,10,20,30,40,50 * * * *  /usr/bin/php /home/USUARIO/domains/guaraniappstore.com/cron/imap_bajas.php
 *
 * - Lee por IMAP el buzón de admin@ (imap.gmail.com:993, SSL con certificado
 *   verificado) con una contraseña de aplicación de Google.
 * - Solo toca mensajes dirigidos a baja@ o con asunto "baja-{token}"; los
 *   lee sin marcarlos como leídos y, tras procesarlos, los mueve a la
 *   etiqueta "Bajas procesadas". El resto del correo de admin@ no se toca.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
if (!IS_CLI) {
    http_response_code(403);
    exit;
}

$run = new CronRun('imap_bajas');
if (!$run->acquire()) {
    exit(0); // otra ejecución en curso
}
if (!Config::get('imap.enabled')) {
    exit(0);
}
$run->start();

if (!function_exists('imap_open')) {
    $run->finish('error', 0, 1, 'La extensión IMAP de PHP no está disponible. Actívala en hPanel → PHP → Extensiones (o usa la alternativa con la API de Gmail).');
    exit(1);
}

$host   = (string) Config::get('imap.host', 'imap.gmail.com');
$port   = (int) Config::get('imap.port', 993);
$base   = '{' . $host . ':' . $port . '/imap/ssl}';
$label  = (string) Config::get('imap.processed_label', 'Bajas procesadas');
$target = (string) Config::get('imap.target_address', Config::get('company.unsubscribe_email'));
$max    = (int) Config::get('imap.max_per_run', 50);

$mbox = @imap_open($base . Config::get('imap.mailbox', 'INBOX'), (string) Config::get('imap.user'), (string) Config::get('imap.app_password'), 0, 1);
if (!$mbox) {
    $err = imap_last_error() ?: 'error desconocido';
    imap_errors();
    $run->finish('error', 0, 1, 'No se pudo abrir el buzón IMAP: ' . $err);
    exit(1);
}

// Crear la etiqueta si no existe
$labelPath = $base . mb_convert_encoding($label, 'UTF7-IMAP', 'UTF-8');
$exists = imap_list($mbox, $base, mb_convert_encoding($label, 'UTF7-IMAP', 'UTF-8'));
if (!$exists) {
    @imap_createmailbox($mbox, $labelPath);
}

// Candidatos: dirigidos a baja@ (To/Cc) o con "baja-" en el asunto
$uids = [];
foreach (['TO "' . $target . '"', 'CC "' . $target . '"', 'SUBJECT "baja-"'] as $criteria) {
    $found = imap_search($mbox, $criteria, SE_UID);
    if (is_array($found)) {
        $uids = array_merge($uids, $found);
    }
}
$uids = array_slice(array_values(array_unique($uids)), 0, $max);
sort($uids);

$processed = 0;
$errors = 0;
$toMove = [];
foreach ($uids as $uid) {
    try {
        $raw = (string) imap_fetchheader($mbox, (string) $uid, FT_UID); // no marca como leído
        $h = imap_rfc822_parse_headers($raw);
        $addr = static fn($list) => array_map(static fn($a) => ($a->mailbox ?? '') . '@' . ($a->host ?? ''), is_array($list) ? $list : []);
        $headerValue = static function (string $name) use ($raw): string {
            return preg_match('/^' . preg_quote($name, '/') . ':\s*(.+)$/mi', $raw, $m) ? trim($m[1]) : '';
        };
        preg_match_all('/^Delivered-To:\s*(\S+)/mi', $raw, $dt);

        $msg = [
            'message_id'     => (string) ($h->message_id ?? ''),
            'from'           => $addr($h->from ?? [])[0] ?? '',
            'to'             => $addr($h->to ?? []),
            'cc'             => $addr($h->cc ?? []),
            'delivered_to'   => $dt[1] ?? [],
            'subject'        => isset($h->subject) ? iconv_mime_decode($h->subject, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') : '',
            'auto_submitted' => $headerValue('Auto-Submitted'),
            'precedence'     => $headerValue('Precedence'),
            'return_path'    => $headerValue('Return-Path'),
        ];

        $result = MailboxProcessor::process($msg);
        if ($result['action'] !== 'ignored') {
            $toMove[] = $uid;
            $processed++;
        }
    } catch (Throwable $e) {
        $errors++;
        Logger::error('imap.message_failed', ['e' => $e]);
    }
}

if ($toMove) {
    if (!imap_mail_move($mbox, implode(',', $toMove), mb_convert_encoding($label, 'UTF7-IMAP', 'UTF-8'), CP_UID)) {
        $errors++;
        Logger::error('imap.move_failed', ['error' => (string) imap_last_error()]);
    }
    imap_expunge($mbox);
}
imap_errors();
imap_close($mbox);

$run->finish($errors ? 'error' : 'ok', $processed, $errors, $errors ? 'Mensajes con error: ' . $errors : null);
exit($errors ? 1 : 0);
