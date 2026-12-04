<?php
/**
 * Tests del centro de bajas. Ejecutar:  php tests/run.php
 * (SQLite en memoria; no necesita MySQL, red ni config.php)
 */
require __DIR__ . '/bootstrap.php';

// =================================================================== Token
test('El token firmado se verifica y devuelve sus datos', function () {
    reset_env();
    $t = UnsubscribeToken::create(' Info@Negocio.com.py ', 'digamelo', '2026-12-pymes', '2026-12-04');
    $d = UnsubscribeToken::verify($t);
    eq(['email' => 'info@negocio.com.py', 'brand' => 'digamelo', 'campaign' => '2026-12-pymes', 'date' => '2026-12-04'], $d);
});

test('Un token manipulado, de otra clave o mal formado no es válido', function () {
    reset_env();
    $t = UnsubscribeToken::create('info@negocio.com.py', 'digamelo', 'c1');
    [$payload, $sig] = explode('.', $t);
    $otherPayload = rtrim(strtr(base64_encode('otro@negocio.com.py|digamelo|c1|2026-12-04'), '+/', '-_'), '=');
    eq(null, UnsubscribeToken::verify($otherPayload . '.' . $sig), 'payload cambiado');
    eq(null, UnsubscribeToken::verify($payload . '.' . strrev($sig)), 'firma cambiada');
    eq(null, UnsubscribeToken::verify($payload), 'sin firma');
    eq(null, UnsubscribeToken::verify('basura'), 'basura');
    reset_env(['security' => ['unsubscribe_token_key' => str_repeat('x', 64)]]);
    eq(null, UnsubscribeToken::verify($t), 'otra clave');
});

test('El token rechaza marcas, campañas y emails no válidos', function () {
    reset_env();
    foreach ([['info@x.com.py', 'noexiste', ''], ['info@x.com.py', 'digamelo', 'con espacio'], ['no-es-email', 'digamelo', '']] as [$e, $b, $c]) {
        $thrown = false;
        try {
            UnsubscribeToken::create($e, $b, $c);
        } catch (InvalidArgumentException) {
            $thrown = true;
        }
        ok($thrown, "debía rechazar {$b}/{$c}");
    }
});

test('Caducidad opcional del token', function () {
    reset_env(['security' => ['unsubscribe_token_ttl_days' => 30]]);
    $old = UnsubscribeToken::create('info@x.com.py', 'digamelo', '', gmdate('Y-m-d', time() - 40 * 86400));
    $new = UnsubscribeToken::create('info@x.com.py', 'digamelo', '', gmdate('Y-m-d'));
    eq(null, UnsubscribeToken::verify($old));
    ok(UnsubscribeToken::verify($new) !== null);
});

test('Cabeceras List-Unsubscribe (RFC 8058)', function () {
    reset_env();
    $l = UnsubscribeToken::links(UnsubscribeToken::create('info@x.com.py', 'virusyry', 'c'));
    eq('List-Unsubscribe=One-Click', $l['headers']['List-Unsubscribe-Post']);
    contains('<https://guaraniappstore.test/baja/one-click/' . $l['token'] . '>', $l['headers']['List-Unsubscribe']);
    contains('<mailto:baja@guaraniappstore.com?subject=baja-' . $l['token'] . '>', $l['headers']['List-Unsubscribe']);
});

// ============================================================== EmailHash
test('El hash normaliza, usa clave (pepper) y no es SHA-256 sin clave', function () {
    reset_env();
    eq(EmailHash::of('info@negocio.com.py'), EmailHash::of('  INFO@Negocio.com.py '));
    ok(EmailHash::of('info@negocio.com.py') !== hash('sha256', 'info@negocio.com.py'));
    $a = EmailHash::of('info@negocio.com.py');
    reset_env(['security' => ['email_hash_pepper' => str_repeat('z', 64)]]);
    ok($a !== EmailHash::of('info@negocio.com.py'), 'otro pepper, otro hash');
});

// ================================================== GET no da de baja, POST sí
test('El GET de /baja/{token} NO da de baja', function () {
    reset_env();
    $t = UnsubscribeToken::create('info@negocio.com.py', 'digamelo', 'c1');
    $r = request('unsubscribe/show.php', 'GET', ['token' => $t]);
    eq(200, $r['status']);
    contains('Confirmar baja', $r['body']);
    contains('i***@negocio.com.py', $r['body']);
    contains('Dígamelo', $r['body']);
    ok(!str_contains($r['body'], 'info@negocio.com.py'), 'no muestra el email completo');
    eq(0, suppressed_count());
    // También el GET de la URL de un clic
    request('unsubscribe/show.php', 'GET', ['token' => $t]);
    eq(0, suppressed_count());
});

test('El POST sin CSRF válido no da de baja; con CSRF sí', function () {
    reset_env();
    $t = UnsubscribeToken::create('info@negocio.com.py', 'digamelo', 'c1');
    $r = request('unsubscribe/confirm.php', 'POST', ['token' => $t], ['_csrf' => 'falso']);
    eq(0, suppressed_count());
    contains('confirmá de nuevo', $r['body']);

    $otro = UnsubscribeToken::create('otro@negocio.com.py', 'digamelo', 'c1');
    $csrfOtro = csrf_from(request('unsubscribe/show.php', 'GET', ['token' => $otro])['body']);
    request('unsubscribe/confirm.php', 'POST', ['token' => $t], ['_csrf' => $csrfOtro]);
    eq(0, suppressed_count(), 'CSRF de otro token no sirve');

    $csrf = csrf_from(request('unsubscribe/show.php', 'GET', ['token' => $t])['body']);
    $r = request('unsubscribe/confirm.php', 'POST', ['token' => $t], ['_csrf' => $csrf]);
    eq(1, suppressed_count());
    contains('No volverás a recibir comunicaciones de Guarani App Store ni de sus marcas', $r['body']);
    $row = Database::getInstance()->fetchOne('SELECT * FROM email_suppressions');
    eq(EmailHash::of('info@negocio.com.py'), $row['email_hash']);
    eq('digamelo', $row['brand']);
    eq('link', $row['reason']);
    eq('c1', $row['source_campaign']);
});

test('Con la baja ya registrada se muestra "Ya estabas dado de baja"', function () {
    reset_env();
    $t = UnsubscribeToken::create('info@negocio.com.py', 'digamelo');
    $csrf = csrf_from(request('unsubscribe/show.php', 'GET', ['token' => $t])['body']);
    request('unsubscribe/confirm.php', 'POST', ['token' => $t], ['_csrf' => $csrf]);
    contains('Ya estabas dado de baja', request('unsubscribe/confirm.php', 'POST', ['token' => $t], ['_csrf' => $csrf])['body']);
    contains('Ya estabas dado de baja', request('unsubscribe/show.php', 'GET', ['token' => $t])['body']);
    eq(1, suppressed_count());
});

test('Un enlace con token no válido responde 400 y no da de baja', function () {
    reset_env();
    $r = request('unsubscribe/show.php', 'GET', ['token' => 'abc.def']);
    eq(400, $r['status']);
    contains('no válido', $r['body']);
    eq(400, request('unsubscribe/confirm.php', 'POST', ['token' => 'abc.def'], ['_csrf' => 'x'])['status']);
    eq(0, suppressed_count());
});

// ============================================================ Un clic
test('Baja de un clic: con List-Unsubscribe=One-Click da de baja y responde 200', function () {
    reset_env();
    $t = UnsubscribeToken::create('info@negocio.com.py', 'virusyry', 'c9');
    $r = request('unsubscribe/one_click.php', 'POST', ['token' => $t], [], 'List-Unsubscribe=One-Click');
    eq(200, $r['status']);
    eq(1, suppressed_count());
    eq('one_click', Database::getInstance()->fetchColumn('SELECT reason FROM email_suppressions'));
    // Repetir es idempotente
    eq(200, request('unsubscribe/one_click.php', 'POST', ['token' => $t], ['List-Unsubscribe' => 'One-Click'])['status']);
    eq(1, suppressed_count());
});

test('Baja de un clic sin el cuerpo RFC 8058 o con token falso: 400 y sin baja', function () {
    reset_env();
    $t = UnsubscribeToken::create('info@negocio.com.py', 'virusyry');
    eq(400, request('unsubscribe/one_click.php', 'POST', ['token' => $t], [], '')['status']);
    eq(400, request('unsubscribe/one_click.php', 'POST', ['token' => 'x.y'], [], 'List-Unsubscribe=One-Click')['status']);
    eq(0, suppressed_count());
});

// ============================================== Una marca excluye de todas
test('Modo global: una baja de una marca excluye de TODAS', function () {
    reset_env();
    $t = UnsubscribeToken::create('info@negocio.com.py', 'digamelo');
    request('unsubscribe/one_click.php', 'POST', ['token' => $t], [], 'List-Unsubscribe=One-Click');
    foreach (['digamelo', 'virusyry', 'poivy', null] as $brand) {
        $r = api('api/check.php', ['email' => 'INFO@negocio.com.py', 'brand' => $brand]);
        eq(true, $r['json']['suppressed'], 'marca ' . var_export($brand, true));
    }
});

test('Modo por marca: solo excluye de su marca (salvo filas "all")', function () {
    reset_env(['suppression' => ['mode' => 'per_brand']]);
    $t = UnsubscribeToken::create('info@negocio.com.py', 'digamelo');
    request('unsubscribe/one_click.php', 'POST', ['token' => $t], [], 'List-Unsubscribe=One-Click');
    eq(true, api('api/check.php', ['email' => 'info@negocio.com.py', 'brand' => 'digamelo'])['json']['suppressed']);
    eq(false, api('api/check.php', ['email' => 'info@negocio.com.py', 'brand' => 'virusyry'])['json']['suppressed']);
    Suppression::add(EmailHash::of('otro@negocio.com.py'), 'all', 'mailbox');
    eq(true, api('api/check.php', ['email' => 'otro@negocio.com.py', 'brand' => 'virusyry'])['json']['suppressed']);
});

// ==================================================================== API
test('API: sin token o con token incorrecto → 401; IP no permitida → 403', function () {
    reset_env();
    eq(401, api('api/check.php', ['email' => 'a@b.com.py'], null)['status']);
    eq(401, api('api/check.php', ['email' => 'a@b.com.py'], 'incorrecto-0123456789abcdef0123456789abcdef')['status']);
    reset_env(['api' => ['allowed_ips' => ['198.51.100.1']]]);
    eq(403, api('api/check.php', ['email' => 'a@b.com.py'])['status']);
});

test('API check-batch: resultados en orden, null para inválidos, sin devolver emails', function () {
    reset_env();
    Suppression::add(EmailHash::of('b@negocio.com.py'), 'virusyry', 'link');
    $r = api('api/check_batch.php', ['emails' => ['a@negocio.com.py', 'B@negocio.com.py', 'no-email', 'c@negocio.com.py']]);
    eq(200, $r['status']);
    eq([false, true, null, false], $r['json']['results']);
    eq(1, $r['json']['suppressed_count']);
    ok(!str_contains($r['body'], 'negocio.com.py'), 'la respuesta no contiene emails');
});

test('API check-batch: lote demasiado grande → 413; límite de peticiones → 429', function () {
    reset_env(['api' => ['batch_max' => 3, 'rate_limits' => ['check_batch' => 2]]]);
    eq(413, api('api/check_batch.php', ['emails' => ['a@x.py', 'b@x.py', 'c@x.py', 'd@x.py']])['status']);
    eq(200, api('api/check_batch.php', ['emails' => ['a@x.com.py']])['status']);
    $r = api('api/check_batch.php', ['emails' => ['a@x.com.py']]);
    eq(429, $r['status']);
    eq('rate_limited', $r['json']['error']);
});

test('API tokens: individual y por lotes; los tokens se verifican', function () {
    reset_env();
    $r = api('api/tokens.php', ['email' => 'info@negocio.com.py', 'brand' => 'digamelo', 'campaign' => 'c1']);
    eq(200, $r['status']);
    eq('info@negocio.com.py', UnsubscribeToken::verify($r['json']['token'])['email']);
    eq('List-Unsubscribe=One-Click', $r['json']['headers']['List-Unsubscribe-Post']);

    $r = api('api/tokens.php', ['items' => [
        ['email' => 'a@negocio.com.py', 'brand' => 'virusyry', 'campaign' => 'c2'],
        ['email' => 'mal', 'brand' => 'virusyry'],
        ['email' => 'b@negocio.com.py', 'brand' => 'poivy'], // inactiva
    ]]);
    eq(true, $r['json']['items'][0]['ok']);
    eq('virusyry', UnsubscribeToken::verify($r['json']['items'][0]['token'])['brand']);
    eq('invalid_email', $r['json']['items'][1]['error']);
    eq('invalid_brand', $r['json']['items'][2]['error']);
});

test('Los registros nunca contienen emails ni tokens', function () {
    reset_env();
    api('api/check.php', ['email' => 'secreto@negocio.com.py'], 'incorrecto-0123456789abcdef0123456789abcdef');
    $t = UnsubscribeToken::create('secreto@negocio.com.py', 'digamelo');
    Logger::error('prueba ' . $t . ' secreto@negocio.com.py');
    $log = implode('', array_map('file_get_contents', glob(Config::get('logs.path') . '/*.log') ?: []));
    ok($log !== '', 'hay registro');
    ok(!str_contains($log, 'secreto@negocio.com.py'), 'sin email');
    ok(!str_contains($log, $t), 'sin token');
});

// ================================================================= Buzón
function mail_stub(array &$sent): void
{
    Mailer::$transport = function (array $m) use (&$sent) {
        $sent[] = $m;
        return true;
    };
}

test('Buzón: email a baja@ sin token → baja del remitente en todas las marcas y confirmación', function () {
    reset_env();
    $sent = [];
    mail_stub($sent);
    $res = MailboxProcessor::process([
        'message_id' => '<m1@negocio.com.py>',
        'from' => 'Info Negocio <Info@Negocio.com.py>',
        'to' => ['baja@guaraniappstore.com'],
        'subject' => 'Quiero darme de baja',
    ]);
    eq('unsubscribed', $res['action']);
    $row = Database::getInstance()->fetchOne('SELECT * FROM email_suppressions');
    eq(EmailHash::of('info@negocio.com.py'), $row['email_hash']);
    eq('all', $row['brand']);
    eq('mailbox', $row['reason']);
    eq(1, count($sent));
    eq('info@negocio.com.py', $sent[0]['to']);
    eq(true, $sent[0]['auto_submitted']);
    eq('contacto@guaraniappstore.com', $sent[0]['reply_to']);
    contains('i***@negocio.com.py', $sent[0]['text']);
});

test('Buzón: asunto baja-{token} → baja del email y la marca del token (no del remitente)', function () {
    reset_env();
    $t = UnsubscribeToken::create('destinatario@negocio.com.py', 'virusyry', 'c3');
    $res = MailboxProcessor::process([
        'message_id' => '<m2@x>',
        'from' => 'reenvio@otra.com.py',
        'to' => ['admin@guaraniappstore.com'],
        'subject' => 'baja-' . $t,
    ]);
    eq('unsubscribed', $res['action']);
    $row = Database::getInstance()->fetchOne('SELECT * FROM email_suppressions');
    eq(EmailHash::of('destinatario@negocio.com.py'), $row['email_hash']);
    eq('virusyry', $row['brand']);
    eq('c3', $row['source_campaign']);
});

test('Buzón: el mismo mensaje dos veces se procesa una sola vez (idempotente)', function () {
    reset_env();
    $msg = ['message_id' => '<m3@x>', 'from' => 'a@negocio.com.py', 'to' => ['baja@guaraniappstore.com'], 'subject' => 'baja'];
    eq('unsubscribed', MailboxProcessor::process($msg)['action']);
    eq('already_processed', MailboxProcessor::process($msg)['action']);
    eq(1, (int) Database::getInstance()->fetchColumn("SELECT COUNT(*) FROM suppression_events WHERE channel = 'mailbox'"));
    eq(1, suppressed_count());
});

test('Buzón: el resto del correo de admin@ se ignora', function () {
    reset_env();
    eq('ignored', MailboxProcessor::process(['message_id' => '<m4@x>', 'from' => 'cliente@x.com.py', 'to' => ['admin@guaraniappstore.com'], 'subject' => 'Presupuesto'])['action']);
    eq('ignored', MailboxProcessor::process(['message_id' => '<m5@x>', 'from' => 'cliente@x.com.py', 'to' => ['admin@guaraniappstore.com'], 'subject' => 'baja-de-precios en oferta'])['action']);
    eq(0, suppressed_count());
});

test('Buzón: no responde a sistemas automáticos ni a nuestros buzones', function () {
    reset_env();
    $sent = [];
    mail_stub($sent);
    MailboxProcessor::process(['message_id' => '<m6@x>', 'from' => 'a@x.com.py', 'to' => ['baja@guaraniappstore.com'], 'subject' => 'baja', 'auto_submitted' => 'auto-replied']);
    MailboxProcessor::process(['message_id' => '<m7@x>', 'from' => 'mailer-daemon@x.com.py', 'to' => ['baja@guaraniappstore.com'], 'subject' => 'baja']);
    MailboxProcessor::process(['message_id' => '<m8@x>', 'from' => 'avisos@teinforma.pro', 'to' => ['baja@guaraniappstore.com'], 'subject' => 'baja']);
    eq(0, count($sent));
});

// ================================================================= Correo
test('Mailer: cabeceras, Reply-To, asunto UTF-8 y escapado de puntos', function () {
    reset_env();
    $raw = Mailer::build(['to' => 'x@y.com.py', 'subject' => 'Confirmación de baja', 'text' => "Hola\n.línea con punto", 'html' => null, 'reply_to' => 'contacto@guaraniappstore.com', 'auto_submitted' => true]);
    contains('Reply-To: <contacto@guaraniappstore.com>', $raw);
    contains('Subject: =?UTF-8?B?' . base64_encode('Confirmación de baja') . '?=', $raw);
    contains('Auto-Submitted: auto-replied', $raw);
    contains('From: Guarani App Store <avisos@teinforma.pro>', $raw);
    ok(!preg_match('/^\.[^.]/m', $raw), 'ningún punto sin escapar al inicio de línea');
});

test('Mailer: rechaza inyección de cabeceras', function () {
    reset_env();
    $sent = [];
    mail_stub($sent);
    eq(false, Mailer::send("x@y.com.py\r\nBcc: z@z.com", 'a', 'b'));
    eq(false, Mailer::send('x@y.com.py', "Asunto\r\nBcc: z@z.com", 'b'));
    eq(0, count($sent));
});

// =============================================================== Ejecutar
// La salida se imprime al final: en CLI, imprimir antes impediría fijar
// los códigos de respuesta HTTP que comprueban los tests.
$failed = 0;
$lines = [];
foreach ($GLOBALS['__tests'] as [$name, $fn]) {
    try {
        $fn();
        $lines[] = "  \u{2713} {$name}";
    } catch (Throwable $e) {
        $failed++;
        $lines[] = "  \u{2717} {$name}\n      " . get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
    }
}
$total = count($GLOBALS['__tests']);
echo implode("\n", $lines), "\n\n", ($total - $failed), "/{$total} tests correctos\n";
array_map('unlink', glob(sys_get_temp_dir() . '/gas-tests-' . getmypid() . '/*') ?: []);
@rmdir(sys_get_temp_dir() . '/gas-tests-' . getmypid());
exit($failed ? 1 : 0);
