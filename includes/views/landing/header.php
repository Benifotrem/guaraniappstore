<?php
$siteName  = (string) Config::get('site.name', 'Guarani App Store');
$fullTitle = isset($page_title) ? $page_title . ' · ' . $siteName : $siteName . ' · Software y servicios informáticos en Paraguay';
$desc      = $page_description ?? 'Guarani App Store es una empresa paraguaya de software y servicios informáticos. Marcas: ' . implode(', ', array_map(fn($b) => $b['name'], Brands::active())) . '.';
$current   = Http::path();
$nav = [['/', 'Inicio']];
foreach (Brands::active() as $slug => $b) {
    if (($b['type'] ?? 'brand') === 'brand') {
        $nav[] = ['/' . $slug, $b['name']];
    }
}
$nav[] = ['/comunicaciones', 'Comunicaciones'];
$nav[] = ['/contacto', 'Contacto'];
?>
<!DOCTYPE html>
<html lang="es-PY">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($desc) ?>">
    <?php if (!empty($noindex)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <link rel="canonical" href="<?= e(url(ltrim($current, '/'))) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/landing.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
    <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($desc) ?>">
    <meta property="og:image" content="<?= e(asset('images/logo.png')) ?>">
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="site-header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="<?= e(url()) ?>">
                        <img src="<?= e(asset('images/logo.png')) ?>" alt="" class="logo-img" width="40" height="40">
                        <span class="logo-text"><?= e($siteName) ?></span>
                    </a>
                </div>
                <nav class="main-nav" aria-label="Principal">
                    <?php foreach ($nav as [$href, $label]): ?>
                        <a href="<?= e(url(ltrim($href, '/'))) ?>" class="nav-link<?= $current === $href ? ' is-active' : '' ?>"<?= $current === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
                <button class="mobile-menu-toggle" id="mobile-menu-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="mobile-menu">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
        <nav class="mobile-menu" id="mobile-menu" aria-label="Menú móvil">
            <?php foreach ($nav as [$href, $label]): ?>
                <a href="<?= e(url(ltrim($href, '/'))) ?>" class="mobile-nav-link"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>
    <main id="contenido">
