<?php
/** Layout de las pantallas de acceso al panel (sin menú). */
?>
<!DOCTYPE html>
<html lang="es-PY">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($page_title ?? 'Panel') . ' · Guarani App Store') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
    <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
</head>
<body class="auth">
    <main class="auth-box">
        <div class="auth-brand">
            <img src="<?= e(asset('images/logo.png')) ?>" alt="" width="48" height="48">
            <span>Panel · Guarani App Store</span>
        </div>
        <?= $content ?>
    </main>
</body>
</html>
