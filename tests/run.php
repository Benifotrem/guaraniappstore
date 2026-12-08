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

// ================================================================== Panel
test('TOTP: vector de la RFC 6238 y rechazo de códigos reutilizados', function () {
    reset_env();
    $secret = Totp::base32Encode('12345678901234567890');
    eq('287082', Totp::code($secret, intdiv(59, 30)), 'RFC 6238, T=59');
    eq('081804', Totp::code($secret, intdiv(1111111109, 30)), 'RFC 6238, T=1111111109');
    $now = 1765000000;
    $code = Totp::code($secret, intdiv($now, 30));
    $step = Totp::verify($secret, $code, null, $now);
    eq(intdiv($now, 30), $step);
    eq(null, Totp::verify($secret, $code, $step, $now), 'mismo código otra vez');
    eq(null, Totp::verify($secret, '000000', null, $now + 3600), 'código de otra hora');
    eq($secret, Totp::decrypt(Totp::encrypt($secret)), 'cifrado ida y vuelta');
    ok(!str_contains(Totp::encrypt($secret), $secret), 'el secreto no se guarda en claro');
});

test('Panel: sin sesión redirige al acceso; con contraseña + TOTP entra', function () {
    reset_env();
    eq('/admin/login', admin_request('resumen', 'controllers/index.php')['json']['location'] ?? null);
    admin_login();
    $r = admin_request('resumen', 'controllers/index.php');
    eq(200, $r['status']);
    contains('Direcciones excluidas', $r['body']);
    eq(1, (int) Database::getInstance()->fetchColumn("SELECT COUNT(*) FROM admin_audit_log WHERE action = 'login_ok'"));
});

test('Panel: la contraseña sola no da acceso y una cuenta sin 2FA no entra', function () {
    reset_env();
    create_admin('cesar');
    ok(AdminAuth::attemptPassword('cesar', TEST_ADMIN_PASSWORD)['ok']);
    eq(null, AdminAuth::user(), 'pendiente de TOTP no es sesión');
    eq(false, AdminAuth::verifyTotp('000000')['ok']);
    eq(null, AdminAuth::user());
    create_admin('sin2fa', false);
    $r = AdminAuth::attemptPassword('sin2fa', TEST_ADMIN_PASSWORD);
    eq(false, $r['ok']);
    contains('--reset-2fa', $r['error']);
});

test('Panel: bloqueo tras 5 fallos y mensaje igual para usuario inexistente', function () {
    reset_env();
    create_admin('cesar');
    $msg = AdminAuth::attemptPassword('noexiste', 'x')['error'];
    for ($i = 0; $i < 5; $i++) {
        eq($msg, AdminAuth::attemptPassword('cesar', 'incorrecta')['error']);
    }
    $r = AdminAuth::attemptPassword('cesar', TEST_ADMIN_PASSWORD);
    eq(false, $r['ok'], 'bloqueada aunque la clave sea correcta');
    eq($msg, $r['error']);
});

test('Panel: un POST sin CSRF de sesión se rechaza (403)', function () {
    reset_env();
    admin_login();
    eq(403, admin_request('bajas', 'controllers/create.php', 'POST', ['email' => 'info@x.com.py', 'brand' => 'all'])['status']);
    eq(0, suppressed_count());
});

test('Panel: baja manual guarda solo la huella; la consulta no guarda el email', function () {
    reset_env();
    admin_login();
    $csrf = Csrf::sessionToken();
    admin_request('bajas', 'controllers/create.php', 'POST', ['_csrf' => $csrf, 'email' => 'Info@Ferreteria.com.py', 'brand' => 'all', 'note' => 'por teléfono']);
    eq(1, suppressed_count());
    $row = Database::getInstance()->fetchOne('SELECT * FROM email_suppressions');
    eq(EmailHash::of('info@ferreteria.com.py'), $row['email_hash']);
    eq('manual', $row['reason']);
    admin_request('bajas', 'controllers/lookup.php', 'POST', ['_csrf' => $csrf, 'email' => 'info@ferreteria.com.py']);
    $page = admin_request('bajas', 'controllers/index.php')['body'];
    contains('Excluida', $page);
    contains('i***@ferreteria.com.py', $page);
    ok(!str_contains($page, 'info@ferreteria.com.py'), 'la página no muestra el email en claro');
    $dump = json_encode([
        Database::getInstance()->fetchAll('SELECT * FROM admin_audit_log'),
        Database::getInstance()->fetchAll('SELECT * FROM suppression_events'),
    ]);
    ok(!str_contains($dump, 'ferreteria'), 'ni auditoría ni eventos guardan el email');
});

test('Panel: exportación CSV con huellas, sin emails y sin fórmulas', function () {
    reset_env();
    admin_login();
    Suppression::add(EmailHash::of('a@x.com.py'), 'digamelo', 'link', '=HYPERLINK("x")');
    Suppression::add(EmailHash::of('b@x.com.py'), 'virusyry', 'one_click', 'c2');
    $csrf = Csrf::sessionToken();
    $csv = admin_request('bajas', 'controllers/export.php', 'POST', ['_csrf' => $csrf])['body'];
    contains(EmailHash::of('a@x.com.py'), $csv);
    contains("\"'=HYPERLINK", $csv);
    ok(!str_contains($csv, '@x.com.py'), 'sin emails');
    $filtered = admin_request('bajas', 'controllers/export.php', 'POST', ['_csrf' => $csrf, 'brand' => 'virusyry'])['body'];
    ok(!str_contains($filtered, EmailHash::of('a@x.com.py')) && str_contains($filtered, EmailHash::of('b@x.com.py')), 'filtro por marca');
    $events = admin_request('eventos', 'controllers/export.php', 'POST', ['_csrf' => $csrf])['body'];
    contains('fecha_utc', $events);
});

test('Panel: cambiar la contraseña exige TOTP y cierra las demás sesiones', function () {
    reset_env();
    $secret = admin_login();
    $csrf = Csrf::sessionToken();
    $other = $_SESSION; // otra sesión abierta con la clave anterior
    admin_request('perfil', 'controllers/password.php', 'POST', ['_csrf' => $csrf, 'current' => TEST_ADMIN_PASSWORD, 'new' => 'otra-clave-muy-larga-456', 'repeat' => 'otra-clave-muy-larga-456', 'code' => '000000']);
    ok(password_verify(TEST_ADMIN_PASSWORD, Database::getInstance()->fetchColumn('SELECT password_hash FROM admin_users')), 'sin TOTP no cambia');
    $code = Totp::code($secret, intdiv(time(), 30) + 1);
    admin_request('perfil', 'controllers/password.php', 'POST', ['_csrf' => $csrf, 'current' => TEST_ADMIN_PASSWORD, 'new' => 'otra-clave-muy-larga-456', 'repeat' => 'otra-clave-muy-larga-456', 'code' => $code]);
    ok(password_verify('otra-clave-muy-larga-456', Database::getInstance()->fetchColumn('SELECT password_hash FROM admin_users')), 'cambiada');
    eq(200, admin_request('perfil', 'controllers/index.php')['status'], 'esta sesión sigue');
    $_SESSION = $other;
    eq('/admin/login', admin_request('perfil', 'controllers/index.php')['json']['location'] ?? null, 'la otra sesión se cierra');
});

test('Marcas: AutoDiagnosis aparece en la portada, tiene página y config.php puede sobrescribir una ficha', function () {
    reset_env();
    $r = request('home.php');
    eq(200, $r['status']);
    contains('Dígamelo, ViruSyry y AutoDiagnosis', $r['body']);
    ob_start();
    run_controller(INCLUDES_PATH . '/controllers/brand.php', ['slug' => 'autodiagnosis']);
    $html = (string) ob_get_clean();
    contains('autodiagnosis.pro', $html);
    contains('img/marcas/autodiagnosis/inicio.webp', $html);
    foreach (Brands::all() as $slug => $b) {
        foreach ($b['screenshots'] ?? [] as $shot) {
            ok(is_file(PUBLIC_PATH . '/assets/img/marcas/' . $slug . '/' . $shot['file']), "falta la captura {$slug}/{$shot['file']}");
        }
    }
    reset_env(['brands' => ['autodiagnosis' => ['active' => false], 'digamelo' => ['tagline' => 'Otro']]]);
    eq('Otro', Brands::get('digamelo')['tagline']);
    ok(!empty(Brands::get('digamelo')['screenshots']));
    ok(!isset(Brands::active()['autodiagnosis']));
    ok(Brands::exists('autodiagnosis'));
    reset_env();
});

test('Panel: la sesión caduca por inactividad', function () {
    reset_env();
    admin_login();
    $_SESSION['last_seen'] = time() - 7201;
    eq('/admin/login', admin_request('resumen', 'controllers/index.php')['json']['location'] ?? null);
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
