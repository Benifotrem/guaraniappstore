<?php
/**
 * Mapa de rutas del sitio. Los controladores viven en includes/controllers/.
 */
return static function (Router $r): void {
    $c = static fn(string $file) => static fn(array $params = []) => run_controller(
        INCLUDES_PATH . '/controllers/' . $file,
        ['params' => $params]
    );

    // ---------------------------------------------------------------- Sitio
    $r->get('/', $c('home.php'));
    foreach (Brands::active() as $slug => $brand) {
        $r->get('/' . $slug, static fn() => run_controller(INCLUDES_PATH . '/controllers/brand.php', ['slug' => $slug]));
    }
    $r->add(['GET', 'HEAD', 'POST'], '/contacto', $c('contact.php'));
    $r->get('/aviso-legal', $c('legal/aviso_legal.php'));
    $r->get('/privacidad', $c('legal/privacidad.php'));
    $r->get('/comunicaciones', $c('legal/comunicaciones.php'));

    // ------------------------------------------------------- Centro de bajas
    $r->get('/baja/one-click/{token}', $c('unsubscribe/show.php'));        // un GET nunca da de baja
    $r->post('/baja/one-click/{token}', $c('unsubscribe/one_click.php'));  // RFC 8058
    $r->get('/baja/{token}', $c('unsubscribe/show.php'));
    $r->post('/baja/{token}', $c('unsubscribe/confirm.php'));

    // ------------------------------------------------------------------ API
    $r->post('/api/brevo/webhook', $c('api/brevo_webhook.php'));
    $r->post('/api/suppressions/check', $c('api/check.php'));
    $r->post('/api/suppressions/check-batch', $c('api/check_batch.php'));
    $r->post('/api/tokens/unsubscribe', $c('api/tokens.php'));

    // ---------------------------------------------------------------- Panel
    $r->add(['GET', 'HEAD', 'POST'], '/admin/login', $c('admin/login.php'));
    $r->add(['GET', 'HEAD', 'POST'], '/admin/2fa', $c('admin/2fa.php'));
    $r->post('/admin/logout', $c('admin/logout.php'));
    $r->get('/admin', $c('admin/index.php'));

    // Los módulos solo se cargan en las rutas del panel.
    if (Http::path() !== '/admin' && !str_starts_with(Http::path(), '/admin/')) {
        return;
    }
    AdminModules::load((array) Config::get('admin.modules', []));
    AdminModules::register($r, static function (array $module): void {
        AdminAuth::requireLogin($module);
    });
};
