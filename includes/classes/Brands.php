<?php
/**
 * Registro de marcas y sociedades del grupo. Las fichas están en includes/brands.php;
 * config.php → brands puede sobrescribir campos de una ficha.
 */
final class Brands
{
    public const ALL = 'all';

    /** @return array<string, array> todas las marcas configuradas */
    public static function all(): array
    {
        static $catalog = null;
        $catalog ??= require INCLUDES_PATH . '/brands.php';
        $brands = $catalog;
        foreach ((array) Config::get('brands', []) as $slug => $fields) {
            if (is_array($fields)) {
                $brands[$slug] = array_replace($brands[$slug] ?? [], $fields);
            }
        }
        return $brands;
    }

    /** @return array<string, array> marcas activas (visibles y aceptadas en tokens nuevos) */
    public static function active(): array
    {
        return array_filter(self::all(), fn($b) => !empty($b['active']));
    }

    public static function get(string $slug): ?array
    {
        $brand = self::all()[$slug] ?? null;
        return $brand === null ? null : $brand + ['slug' => $slug];
    }

    /** Marca conocida (activa o no): los enlaces antiguos de una marca desactivada siguen funcionando. */
    public static function exists(string $slug): bool
    {
        return isset(self::all()[$slug]);
    }

    public static function isValidSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9_]{1,32}$/', $slug) && $slug !== self::ALL;
    }

    public static function name(string $slug): string
    {
        if ($slug === self::ALL) {
            return 'Todas las marcas';
        }
        return (string) (self::all()[$slug]['name'] ?? $slug);
    }
}
