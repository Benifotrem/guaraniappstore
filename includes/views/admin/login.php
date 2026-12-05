<h1><?= e($page_title) ?></h1>
<?php if ($error): ?><p class="alert alert-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="/admin/login" class="form" autocomplete="on">
    <input type="hidden" name="_csrf" value="<?= e(Csrf::sessionToken()) ?>">
    <label for="username">Usuario</label>
    <input id="username" name="username" type="text" required maxlength="50" autocomplete="username" autofocus value="<?= e($username) ?>">
    <label for="password">Contraseña</label>
    <input id="password" name="password" type="password" required maxlength="200" autocomplete="current-password">
    <button type="submit" class="btn">Continuar</button>
</form>
