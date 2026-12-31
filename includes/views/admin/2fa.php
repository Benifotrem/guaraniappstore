<h1><?= e($page_title) ?></h1>
<p>Escribí el código de 6 dígitos que muestra tu app de autenticación.</p>
<?php if ($error): ?><p class="alert alert-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="/admin/2fa" class="form" autocomplete="off">
    <input type="hidden" name="_csrf" value="<?= e(Csrf::sessionToken()) ?>">
    <label for="code">Código</label>
    <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" required autocomplete="one-time-code" autofocus>
    <button type="submit" class="btn">Entrar</button>
</form>
<p class="muted"><a href="/admin/login">Volver</a></p>
