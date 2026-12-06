<?php
/**
 * Registro de la aplicación en logs/app-AAAA-MM.log.
 *
 * Reglas de privacidad:
 *  - Nunca se registran cuerpos de petición ni cabeceras.
 *  - Cualquier dirección de email que aparezca en el mensaje o en el
 *    contexto se sustituye por [email].
 *  - Los tokens largos (posibles tokens de baja o claves) se sustituyen por [token].
 */
final class Logger
{
    public static function info(string $event, array $context = []): void
    {
        self::write('INFO', $event, $context);
    }

    public static function warning(string $event, array $context = []): void
    {
        self::write('WARN', $event, $context);
    }

    public static function error(string $event, array $context = []): void
    {
        self::write('ERROR', $event, $context);
    }

    /** Elimina emails y tokens de un texto. */
    public static function redact(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $text) ?? '';
        // Secuencias base64url/hex largas (tokens, claves, firmas)
        $text = preg_replace('/[A-Za-z0-9_\-\.]{40,}/', '[token]', $text) ?? '';
        return $text;
    }

    private static function write(string $level, string $event, array $context): void
    {
        $line = sprintf(
            "[%s] %s %s%s\n",
            date('Y-m-d H:i:s'),
            $level,
            self::redact($event),
            $context ? ' ' . self::redact((string) json_encode(self::flatten($context), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) : ''
        );

        $dir = (string) Config::get('logs.path', ROOT_PATH . '/logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $file = $dir . '/app-' . date('Y-m') . '.log';
        if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
            error_log(trim($line));
        }
    }

    /** Solo escalares; los arrays anidados se resumen para no volcar estructuras con datos. */
    private static function flatten(array $context): array
    {
        $out = [];
        foreach ($context as $k => $v) {
            if (is_scalar($v) || $v === null) {
                $out[$k] = is_string($v) ? mb_substr($v, 0, 300) : $v;
            } elseif ($v instanceof Throwable) {
                $out[$k] = get_class($v) . ': ' . mb_substr($v->getMessage(), 0, 300);
            } else {
                $out[$k] = '[' . gettype($v) . ']';
            }
        }
        return $out;
    }
}
