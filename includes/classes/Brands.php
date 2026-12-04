<?php
/**
 * Registro de marcas y sociedades del grupo (definidas en config.php → brands).
 * Añadir una marca nueva solo requiere una entrada en la configuración.
 */
final class Brands
{
    public const ALL = 'all';

    /** @return array<string, array> todas las marcas configuradas */
    public static function all(): array
    {
        $brands = Config::get('brands', []);
        return is_array($brands) ? $brands : [];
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
