<?php
/**
 * Renderizado de vistas PHP con layout opcional.
 * Vistas en includes/views/{nombre}.php; layouts en includes/views/layouts/{layout}.php
 * (el layout recibe $content con la vista ya renderizada).
 */
final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'public'): void
    {
        echo self::fetch($view, $data, $layout);
    }

    public static function fetch(string $view, array $data = [], ?string $layout = 'public'): string
    {
        $content = self::include(INCLUDES_PATH . '/views/' . $view . '.php', $data);
        if ($layout === null) {
            return $content;
        }
        return self::include(INCLUDES_PATH . '/views/layouts/' . $layout . '.php', $data + ['content' => $content]);
    }

    /** Renderiza un archivo de vista concreto (p. ej. dentro de un módulo del panel). */
    public static function include(string $file, array $data = []): string
    {
        if (!preg_match('#^[A-Za-z0-9_/\-.]+\.php$#', $file) || str_contains($file, '..') || !is_file($file)) {
            throw new RuntimeException('Vista no encontrada: ' . basename($file));
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
            return (string) ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
