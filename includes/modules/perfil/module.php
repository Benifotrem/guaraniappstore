<?php
/** Módulo Perfil: datos de la cuenta, cambio de contraseña, nuevo 2FA y actividad reciente. */
return [
    'title'  => 'Perfil',
    'menu'   => [['label' => 'Perfil', 'path' => '/perfil']],
    'routes' => [
        [['GET', 'HEAD'], '/perfil', 'controllers/index.php'],
        ['POST', '/perfil/contrasena', 'controllers/password.php'],
        ['POST', '/perfil/2fa', 'controllers/totp_start.php'],
        ['POST', '/perfil/2fa/confirmar', 'controllers/totp_confirm.php'],
        ['POST', '/perfil/2fa/cancelar', 'controllers/totp_cancel.php'],
    ],
];
