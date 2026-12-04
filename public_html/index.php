<?php
/**
 * GUARANI APP STORE · Punto de entrada único (front controller).
 */
require dirname(__DIR__) . '/includes/bootstrap.php';

$path  = Http::path();
$isApi = str_starts_with($path, '/api/');
Http::sendSecurityHeaders($isApi);

$router = new Router();
(require INCLUDES_PATH . '/routes.php')($router);

$match = $router->match(Http::method(), $path);

if ($match['status'] === 405) {
    header('Allow: ' . implode(', ', $match['allow']));
    render_error(405);
    exit;
}
if ($match['status'] === 404) {
    render_error(404);
    exit;
}

($match['handler'])($match['params']);
