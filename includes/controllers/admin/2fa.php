<?php
/** /admin/2fa · paso 2: código de la app de autenticación. */
AdminAuth::startSession();
Http::noStore();
if (AdminAuth::user() !== null) {
    Http::redirect(AdminModules::home());
}
if (!AdminAuth::hasPending()) {
    Http::redirect('/admin/login');
}

$error = null;
if (Http::method() === 'POST') {
    if (!Csrf::verifySession($_POST['_csrf'] ?? null)) {
        $error = 'La sesión del formulario caducó. Probá de nuevo.';
    } else {
        $res = AdminAuth::verifyTotp(is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
        if ($res['ok']) {
            Http::redirect(AdminModules::home());
        }
        if (!empty($res['restart'])) {
            Http::redirect('/admin/login');
        }
        $error = $res['error'];
    }
}

echo View::fetch('admin/2fa', [
    'page_title' => 'Verificación en dos pasos',
    'error'      => $error,
], 'admin_auth');
