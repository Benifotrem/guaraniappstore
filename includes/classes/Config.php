<?php
/**
 * Acceso de solo lectura a la configuración (config.php devuelve un array).
 * Uso: Config::get('mail.host', 'smtp.hostinger.com')
 */
final class Config
{
    private static array $data = [];

    public static function load(array $data): void
    {
        self::$data = $data;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$data;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    /** Devuelve un secreto obligatorio o lanza una excepción si falta o es el valor de ejemplo. */
    public static function secret(string $key): string
    {
        $value = (string) self::get($key, '');
        if ($value === '' || str_starts_with($value, 'CAMBIAR') || strlen($value) < 32) {
            throw new RuntimeException("Falta configurar el secreto '{$key}' en config.php (mínimo 32 caracteres).");
        }
        return $value;
    }
}
