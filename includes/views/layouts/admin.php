<?php
/** Layout del panel: menú de módulos, usuario, avisos y contenido ($content). */
$adminUser = AdminAuth::user();
$flash = AdminUi::takeFlash();
?>
<!DOCTYPE html>
<html lang="es-PY">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($page_title ?? 'Panel') . ' · Panel · Guarani App Store') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
    <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
</head>
<body>
<header class="topbar">
    <a class="topbar-brand" href="/admin">
        <img src="<?= e(asset('images/logo.png')) ?>" alt="" width="32" height="32">
        <span>Panel</span>
    </a>
    <nav class="topbar-nav" aria-label="Secciones del panel">
        <?php foreach (AdminModules::menu(Http::path()) as $item): ?>
            <a href="<?= e($item['url']) ?>"<?= $item['active'] ? ' class="is-active" aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="topbar-user">
        <span><?= e($adminUser['username'] ?? '') ?></span>
        <form method="post" action="/admin/logout">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::sessionToken()) ?>">
            <button type="submit" class="btn btn-small btn-ghost">Salir</button>
        </form>
    </div>
</header>
<main class="main">
    <?php foreach ($flash as $f): ?>
        <p class="alert alert-<?= e($f['type'] === 'error' ? 'error' : 'ok') ?>" role="status"><?= e($f['message']) ?></p>
    <?php endforeach; ?>
    <?= $content ?>
</main>
</body>
</html>
