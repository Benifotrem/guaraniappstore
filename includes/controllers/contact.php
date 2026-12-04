<?php
/**
 * Formulario de contacto → aviso a contacto@ por SMTP (Hostinger), con
 * Reply-To al visitante para poder contestarle directamente.
 * Protección: CSRF sin estado (mín. 3 s desde que se cargó el formulario),
 * campo trampa, límite por IP y validación. No se guarda nada en la base
 * de datos ni se registran los datos enviados.
 */
$to     = (string) Config::get('company.contact_email');
$errors = [];
$old    = ['nombre' => '', 'email' => '', 'empresa' => '', 'mensaje' => ''];
$sent   = false;

if (Http::method() === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    $isBot = ($_POST['website'] ?? '') !== '';
    $csrfOk = Csrf::verify('contacto', $_POST['_csrf'] ?? null, '', 7200, 3);

    if (!$csrfOk) {
        $errors[] = 'El formulario caducó o se envió demasiado rápido. Por favor, intentá de nuevo.';
    } elseif (!RateLimiter::hit('contact.ip', Http::clientIpHash(), 5, 3600)) {
        http_response_code(429);
        $errors[] = 'Enviaste demasiados mensajes. Probá más tarde o escribinos a ' . $to . '.';
    } elseif ($isBot) {
        // Se responde como si se hubiera enviado para no dar pistas al bot.
        Logger::info('contact.honeypot');
        $sent = true;
    } else {
        if ($old['nombre'] === '' || mb_strlen($old['nombre']) > 100) {
            $errors[] = 'Indicá tu nombre (máximo 100 caracteres).';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
            $errors[] = 'Indicá un email válido.';
        }
        if (mb_strlen($old['empresa']) > 150) {
            $errors[] = 'El nombre de la empresa es demasiado largo.';
        }
        if (mb_strlen($old['mensaje']) < 10 || mb_strlen($old['mensaje']) > 5000) {
            $errors[] = 'Escribí un mensaje de entre 10 y 5000 caracteres.';
        }
        if (empty($_POST['privacidad'])) {
            $errors[] = 'Tenés que aceptar la política de privacidad.';
        }
        // Cabeceras inyectadas en campos de una línea
        foreach (['nombre', 'email', 'empresa'] as $k) {
            if (preg_match('/[\r\n]/', $old[$k])) {
                $errors[] = 'Hay caracteres no válidos en el formulario.';
                break;
            }
        }

        if (!$errors) {
            if (!Mailer::enabled()) {
                $errors[] = 'El formulario no está disponible en este momento. Escribinos directamente a ' . $to . '.';
            } else {
                $subject = 'Contacto web: ' . mb_substr($old['nombre'], 0, 60) . ($old['empresa'] !== '' ? ' (' . mb_substr($old['empresa'], 0, 60) . ')' : '');
                $text = "Nombre: {$old['nombre']}\nEmail: {$old['email']}\nEmpresa: {$old['empresa']}\n\n{$old['mensaje']}\n";
                $html = '<p><strong>Nombre:</strong> ' . e($old['nombre']) . '<br><strong>Email:</strong> ' . e($old['email'])
                      . '<br><strong>Empresa:</strong> ' . e($old['empresa']) . '</p><p>' . nl2br(e($old['mensaje'])) . '</p>';
                if (Mailer::send($to, $subject, $text, $html, ['reply_to' => $old['email']])) {
                    $sent = true;
                    Logger::info('contact.sent');
                } else {
                    $errors[] = 'No pudimos enviar tu mensaje. Escribinos directamente a ' . $to . '.';
                }
            }
        }
    }
    if ($sent) {
        $old = array_map(fn() => '', $old);
    }
}

View::render('pages/contact', [
    'page_title'       => 'Contacto',
    'page_description' => 'Contacto de Guarani App Store.',
    'errors'           => $errors,
    'old'              => $old,
    'sent'             => $sent,
    'to'               => $to,
    'csrf'             => Csrf::issue('contacto'),
]);
