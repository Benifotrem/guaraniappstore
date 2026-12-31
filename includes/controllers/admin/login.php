<?php
/** /admin/login · paso 1: usuario y contraseña. */
AdminAuth::startSession();
Http::noStore();
if (AdminAuth::user() !== null) {
    Http::redirect(AdminModules::home());
}

$error = null;
$username = '';
if (Http::method() === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!Csrf::verifySession($_POST['_csrf'] ?? null)) {
        $error = 'La sesión del formulario caducó. Probá de nuevo.';
    } else {
        $res = AdminAuth::attemptPassword($username, $password);
        if ($res['ok']) {
            Http::redirect('/admin/2fa');
        }
        $error = $res['error'];
    }
}

echo View::fetch('admin/login', [
    'page_title' => 'Acceso al panel',
    'error'      => $error,
    'username'   => $username,
], 'admin_auth');
