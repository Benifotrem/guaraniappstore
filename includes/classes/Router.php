<?php
/**
 * Enrutador mínimo: método + patrón con parámetros {nombre}.
 * Los parámetros solo aceptan [A-Za-z0-9_.-] para que nunca lleguen
 * barras, espacios ni caracteres de control al controlador.
 */
final class Router
{
    /** @var array<int, array{methods: string[], regex: string, handler: callable, params: string[]}> */
    private array $routes = [];

    public function add(string|array $methods, string $pattern, callable $handler): void
    {
        $params = [];
        $regex = preg_replace_callback('/\{([a-z_]+)\}/', function ($m) use (&$params) {
            $params[] = $m[1];
            return '([A-Za-z0-9_.\-]+)';
        }, rtrim($pattern, '/') ?: '/');

        $this->routes[] = [
            'methods' => array_map('strtoupper', (array) $methods),
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
            'params'  => $params,
        ];
    }

    public function get(string $pattern, callable $handler): void
    {
        $this->add(['GET', 'HEAD'], $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /**
     * @return array{status: int, handler?: callable, params?: array<string,string>, allow?: string[]}
     */
    public function match(string $method, string $path): array
    {
        $path = rtrim($path, '/') ?: '/';
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if (!in_array(strtoupper($method), $route['methods'], true)) {
                $allowed = array_merge($allowed, $route['methods']);
                continue;
            }
            array_shift($m);
            return ['status' => 200, 'handler' => $route['handler'], 'params' => array_combine($route['params'], $m) ?: []];
        }
        return $allowed ? ['status' => 405, 'allow' => array_values(array_unique($allowed))] : ['status' => 404];
    }
}
