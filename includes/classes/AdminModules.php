<?php
/**
 * Panel de administración modular.
 *
 * Cada módulo vive en includes/modules/{id}/ y se activa listando su id en
 * config.php → admin.modules (el orden del array es el orden del menú).
 * Su archivo module.php devuelve un array:
 *
 *   return [
 *       'title'  => 'Bajas',
 *       'menu'   => [
 *           ['label' => 'Bajas', 'path' => '/bajas'],
 *       ],
 *       'routes' => [
 *           // [métodos, ruta relativa a /admin, controlador relativo al módulo]
 *           ['GET',  '/bajas',       'controllers/index.php'],
 *           ['POST', '/bajas/nueva', 'controllers/create.php'],
 *       ],
 *   ];
 *
 * El controlador recibe $params (parámetros de la ruta) y $module (su
 * definición) y se ejecuta SIEMPRE después del guard de autenticación.
 * Así, un módulo futuro (p. ej. "Captación Meta") se añade creando su
 * carpeta y su id en la configuración, sin tocar el núcleo.
 */
final class AdminModules
{
    /** @var array<string, array> */
    private static array $modules = [];

    public static function load(array $ids, ?string $baseDir = null): void
    {
        $baseDir ??= INCLUDES_PATH . '/modules';
        self::$modules = [];
        foreach ($ids as $id) {
            if (!is_string($id) || !preg_match('/^[a-z0-9_]{1,40}$/', $id)) {
                Logger::warning('admin.module_invalid_id');
                continue;
            }
            $file = $baseDir . '/' . $id . '/module.php';
            if (!is_file($file)) {
                Logger::warning('admin.module_missing', ['module' => $id]);
                continue;
            }
            $def = require $file;
            if (!is_array($def)) {
                continue;
            }
            $def['id']  = $id;
            $def['dir'] = $baseDir . '/' . $id;
            $def['menu'] ??= [];
            $def['routes'] ??= [];
            self::$modules[$id] = $def;
        }
    }

    /** @return array<string, array> */
    public static function all(): array
    {
        return self::$modules;
    }

    /**
     * Registra las rutas de todos los módulos bajo /admin.
     * $guard se ejecuta antes de cada controlador (autenticación).
     */
    public static function register(Router $router, callable $guard): void
    {
        foreach (self::$modules as $module) {
            foreach ($module['routes'] as [$methods, $path, $controller]) {
                $file = $module['dir'] . '/' . ltrim($controller, '/');
                $router->add($methods, '/admin' . $path, function (array $params) use ($guard, $module, $file) {
                    $guard($module);
                    run_controller($file, ['params' => $params, 'module' => $module]);
                });
            }
        }
    }

    /** Menú del panel: [['label', 'url', 'module', 'active'], ...] */
    public static function menu(string $currentPath = ''): array
    {
        $items = [];
        foreach (self::$modules as $module) {
            foreach ($module['menu'] as $entry) {
                $url = '/admin' . $entry['path'];
                $items[] = [
                    'label'  => $entry['label'],
                    'url'    => $url,
                    'module' => $module['id'],
                    'active' => $currentPath === $url || str_starts_with($currentPath, $url . '/'),
                ];
            }
        }
        return $items;
    }

    /**
     * Renderiza una vista de un módulo dentro del layout del panel.
     * $view es relativa a la carpeta del módulo (p. ej. 'views/index.php').
     */
    public static function render(array $module, string $view, array $data = []): void
    {
        $data += ['page_title' => $module['title'] ?? 'Panel', 'module' => $module];
        $content = View::include($module['dir'] . '/' . ltrim($view, '/'), $data);
        echo View::include(INCLUDES_PATH . '/views/layouts/admin.php', $data + ['content' => $content]);
    }

    /** Primera ruta del menú (destino de /admin). */
    public static function home(): string
    {
        return self::menu()[0]['url'] ?? '/admin/perfil';
    }
}
