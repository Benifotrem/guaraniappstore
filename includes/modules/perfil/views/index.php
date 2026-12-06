<?php
$csrf = Csrf::sessionToken();
$actions = [
    'login_ok' => 'Acceso', 'logout' => 'Salida', 'login_failed' => 'Acceso fallido', '2fa_failed' => 'Código 2FA fallido',
    'login_locked' => 'Intento con la cuenta bloqueada', 'account_locked' => 'Cuenta bloqueada', 'login_no_2fa' => 'Acceso sin 2FA activado',
    'password_changed' => 'Contraseña cambiada', 'password_change_failed' => 'Cambio de contraseña fallido',
    '2fa_reset' => '2FA renovado', '2fa_reset_failed' => 'Renovación de 2FA fallida', 'csrf_failed' => 'Formulario caducado',
    'suppression_manual' => 'Baja manual', 'suppression_lookup' => 'Consulta de dirección', 'csv_export' => 'Exportación CSV',
    'admin_created' => 'Cuenta creada', 'account_unlocked' => 'Cuenta desbloqueada', 'login_rate_limited' => 'Demasiados intentos desde la IP',
];
?>
<h1>Perfil</h1>

<section class="panel">
    <h2>Cuenta</h2>
    <dl class="dl">
        <dt>Usuario</dt><dd><?= e($user['username']) ?></dd>
        <dt>Último acceso</dt><dd><?= e(AdminUi::localTime($user['last_login_at'])) ?></dd>
        <dt>Contraseña cambiada</dt><dd><?= e(AdminUi::localTime($user['password_changed_at'])) ?></dd>
        <dt>Verificación en dos pasos</dt><dd><span class="badge badge-ok">Activa</span></dd>
    </dl>
</section>

<div class="grid-2">
    <section class="panel">
        <h2>Cambiar la contraseña</h2>
        <form method="post" action="/admin/perfil/contrasena" class="form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="text" name="username" value="<?= e($user['username']) ?>" autocomplete="username" hidden>
            <label for="pw-current">Contraseña actual</label>
            <input id="pw-current" name="current" type="password" required autocomplete="current-password" maxlength="200">
            <label for="pw-new">Contraseña nueva (mínimo <?= AdminAuth::PASSWORD_MIN ?> caracteres)</label>
            <input id="pw-new" name="new" type="password" required minlength="<?= AdminAuth::PASSWORD_MIN ?>" maxlength="200" autocomplete="new-password">
            <label for="pw-repeat">Repetí la contraseña nueva</label>
            <input id="pw-repeat" name="repeat" type="password" required minlength="<?= AdminAuth::PASSWORD_MIN ?>" maxlength="200" autocomplete="new-password">
            <label for="pw-code">Código de la app de autenticación</label>
            <input id="pw-code" name="code" type="text" inputmode="numeric" maxlength="7" required autocomplete="one-time-code">
            <button type="submit" class="btn">Cambiar contraseña</button>
        </form>
    </section>

    <section class="panel" id="dos-pasos">
        <h2>Verificación en dos pasos</h2>
        <?php if ($newTotp): ?>
            <ol>
                <li>En tu app de autenticación, añadí una cuenta con esta clave (tipo "basada en tiempo"):
                    <p><code class="secret"><?= e($newTotp['secret']) ?></code></p>
                    <p class="muted"><small>Desde el móvil también podés abrir <a href="<?= e($newTotp['uri']) ?>">este enlace</a>.</small></p>
                </li>
                <li>Escribí el código que muestra la app para la cuenta nueva:</li>
            </ol>
            <form method="post" action="/admin/perfil/2fa/confirmar" class="form form-inline" autocomplete="off">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <label for="new-code" class="visually-hidden">Código</label>
                <input id="new-code" name="code" type="text" inputmode="numeric" maxlength="7" required autocomplete="one-time-code">
                <button type="submit" class="btn">Confirmar</button>
            </form>
            <form method="post" action="/admin/perfil/2fa/cancelar">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <button type="submit" class="btn btn-small btn-ghost">Cancelar</button>
            </form>
        <?php else: ?>
            <p>Si cambiaste de móvil o perdiste la app, generá una clave nueva. La anterior deja de funcionar al confirmar.</p>
            <form method="post" action="/admin/perfil/2fa" class="form" autocomplete="off">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <label for="t-current">Contraseña actual</label>
                <input id="t-current" name="current" type="password" required autocomplete="current-password" maxlength="200">
                <label for="t-code">Código actual de la app</label>
                <input id="t-code" name="code" type="text" inputmode="numeric" maxlength="7" required autocomplete="one-time-code">
                <button type="submit" class="btn">Generar clave nueva</button>
            </form>
            <p class="muted"><small>Sin acceso a la app, se renueva en el servidor con <code>php database/create_admin.php --reset-2fa <?= e($user['username']) ?></code>.</small></p>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <h2>Actividad reciente de tu cuenta</h2>
    <table class="table">
        <thead><tr><th>Fecha</th><th>Acción</th><th>Detalle</th></tr></thead>
        <tbody>
        <?php foreach ($activity as $a): ?>
            <tr><td><?= e(AdminUi::localTime($a['created_at'])) ?></td><td><?= e($actions[$a['action']] ?? $a['action']) ?></td><td><?= e($a['detail'] ?? '') ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$activity): ?><tr><td colspan="3" class="muted">Sin actividad registrada.</td></tr><?php endif; ?>
        </tbody>
    </table>
</section>
