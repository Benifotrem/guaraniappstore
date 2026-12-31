<?php
/**
 * Autenticación del panel /admin: contraseña + TOTP obligatorio.
 *
 *  - Sesión con cookie Secure, HttpOnly, SameSite=Strict y ruta /admin.
 *  - Bloqueo por usuario (security.login_max_attempts / login_lockout) y
 *    límite por IP (security.login_ip_max_per_15min). Mensaje de error único.
 *  - El 2FA es obligatorio: una cuenta sin TOTP activo no puede entrar
 *    (se activa con php database/create_admin.php --reset-2fa USUARIO).
 *  - Caducidad por inactividad y absoluta; cambiar la contraseña cierra
 *    las demás sesiones.
 *  - Todas las peticiones POST del panel exigen el token CSRF de sesión.
 */
final class AdminAuth
{
    public const PASSWORD_MIN = 12;
    private const PENDING_TTL = 300; // segundos para introducir el código TOTP
    private const PENDING_TRIES = 5;
    /** Hash de una clave aleatoria descartada: iguala el tiempo de respuesta si el usuario no existe. */
    private const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$bTlhd1U4Y3V1SnExMHJxRQ$sqvSStEmb7k5KNPSJZFI39H1zpKFaBA+YkMz/w269CE';

    // ---------------------------------------------------------------- sesión

    public static function startSession(): void
    {
        if (Http::$testing) {
            $_SESSION ??= [];
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string) max(600, (int) Config::get('security.session_lifetime', 7200)));
        session_name((string) Config::get('security.session_name', 'gas_admin'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/admin',
            'secure'   => Http::isHttps(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    private static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    // ------------------------------------------------------- paso 1: clave

    /**
     * @return array{ok: bool, error?: string}
     */
    public static function attemptPassword(string $username, string $password): array
    {
        self::startSession();
        $generic = 'Usuario o contraseña incorrectos, o cuenta bloqueada temporalmente.';
        $ipLimit = (int) Config::get('security.login_ip_max_per_15min', 20);
        if (!RateLimiter::hit('admin.login', Http::clientIpHash(), $ipLimit, 900)) {
            self::audit('login_rate_limited');
            return ['ok' => false, 'error' => 'Demasiados intentos desde tu conexión. Probá de nuevo en unos minutos.'];
        }

        $username = trim($username);
        $user = $username !== '' && mb_strlen($username) <= 50
            ? Database::getInstance()->fetchOne('SELECT * FROM admin_users WHERE username = ?', [$username])
            : null;

        if ($user === null) {
            // Mismo coste que con un usuario real, para no revelar si existe.
            password_verify($password, self::DUMMY_HASH);
            self::audit('login_failed', 'usuario inexistente');
            return ['ok' => false, 'error' => $generic];
        }
        if (self::isLocked($user)) {
            self::audit('login_locked', null, (int) $user['id']);
            return ['ok' => false, 'error' => $generic];
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            self::registerFailure($user);
            self::audit('login_failed', 'contraseña', (int) $user['id']);
            return ['ok' => false, 'error' => $generic];
        }
        if (!(int) $user['totp_enabled'] || Totp::decrypt($user['totp_secret']) === null) {
            self::audit('login_no_2fa', null, (int) $user['id']);
            return ['ok' => false, 'error' => 'Esta cuenta no tiene el 2FA activado. Activalo en el servidor con: php database/create_admin.php --reset-2fa ' . $user['username']];
        }

        self::regenerate();
        $_SESSION = [
            'pending' => ['uid' => (int) $user['id'], 'at' => time(), 'tries' => 0],
            '_csrf'   => bin2hex(random_bytes(32)),
        ];
        return ['ok' => true];
    }

    public static function hasPending(): bool
    {
        self::startSession();
        $p = $_SESSION['pending'] ?? null;
        return is_array($p) && time() - (int) $p['at'] <= self::PENDING_TTL && (int) $p['tries'] < self::PENDING_TRIES;
    }

    // ------------------------------------------------------- paso 2: TOTP

    /**
     * @return array{ok: bool, error?: string, restart?: bool}
     */
    public static function verifyTotp(string $code): array
    {
        self::startSession();
        if (!self::hasPending()) {
            unset($_SESSION['pending']);
            return ['ok' => false, 'restart' => true, 'error' => 'La verificación caducó. Volvé a entrar con tu usuario y contraseña.'];
        }
        $uid = (int) $_SESSION['pending']['uid'];
        $db = Database::getInstance();
        $user = $db->fetchOne('SELECT * FROM admin_users WHERE id = ?', [$uid]);
        $secret = $user ? Totp::decrypt($user['totp_secret']) : null;
        if ($user === null || $secret === null || self::isLocked($user)) {
            unset($_SESSION['pending']);
            return ['ok' => false, 'restart' => true, 'error' => 'No se pudo completar el acceso. Volvé a intentarlo.'];
        }

        $last = $user['totp_last_step'] !== null ? (int) $user['totp_last_step'] : null;
        $step = Totp::verify($secret, $code, $last);
        if ($step === null) {
            $_SESSION['pending']['tries']++;
            self::registerFailure($user);
            self::audit('2fa_failed', null, $uid);
            return ['ok' => false, 'error' => 'Código incorrecto o ya usado.'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $db->execute(
            'UPDATE admin_users SET totp_last_step = ?, failed_attempts = 0, locked_until = NULL, last_login_at = ?, updated_at = ? WHERE id = ?',
            [$step, $now, $now, $uid]
        );
        self::regenerate();
        $_SESSION = [
            'uid'       => $uid,
            'login_at'  => time(),
            'last_seen' => time(),
            'pwd_at'    => (string) ($user['password_changed_at'] ?? ''),
            '_csrf'     => bin2hex(random_bytes(32)),
        ];
        self::audit('login_ok', null, $uid);
        return ['ok' => true];
    }

    // ----------------------------------------------------- sesión activa

    /** Administrador con sesión válida, o null. */
    public static function user(): ?array
    {
        self::startSession();
        $uid = (int) ($_SESSION['uid'] ?? 0);
        if ($uid <= 0) {
            return null;
        }
        $idle = (int) Config::get('security.session_lifetime', 7200);
        $absolute = (int) Config::get('security.session_absolute', 43200);
        if (time() - (int) ($_SESSION['last_seen'] ?? 0) > $idle || time() - (int) ($_SESSION['login_at'] ?? 0) > $absolute) {
            self::clearSession();
            return null;
        }
        $user = Database::getInstance()->fetchOne('SELECT * FROM admin_users WHERE id = ?', [$uid]);
        if ($user === null || !(int) $user['totp_enabled'] || (string) ($user['password_changed_at'] ?? '') !== (string) ($_SESSION['pwd_at'] ?? '')) {
            self::clearSession();
            return null;
        }
        $_SESSION['last_seen'] = time();
        return $user;
    }

    /**
     * Guard de todas las rutas protegidas: exige sesión (si no, redirige al
     * acceso) y, en POST, un token CSRF válido. Las páginas no se cachean.
     */
    public static function requireLogin(?array $module = null): array
    {
        Http::noStore();
        $user = self::user();
        if ($user === null) {
            Http::redirect('/admin/login');
        }
        if (Http::method() === 'POST' && !Csrf::verifySession($_POST['_csrf'] ?? null)) {
            self::audit('csrf_failed', $module['id'] ?? null, (int) $user['id']);
            render_error(403, 'La sesión del formulario caducó. Volvé a cargar la página.');
            if (Http::$testing) {
                throw new HttpResponse(403, ['error' => 'csrf']);
            }
            exit;
        }
        return $user;
    }

    public static function logout(): void
    {
        self::startSession();
        if (!empty($_SESSION['uid'])) {
            self::audit('logout', null, (int) $_SESSION['uid']);
        }
        self::clearSession();
    }

    private static function clearSession(): void
    {
        $_SESSION = [];
        if (!Http::$testing && session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
            session_destroy();
        }
    }

    /** Tras cambiar la contraseña: mantiene esta sesión y cierra las demás. */
    public static function refreshPasswordStamp(string $passwordChangedAt): void
    {
        $_SESSION['pwd_at'] = $passwordChangedAt;
        self::regenerate();
    }

    // ------------------------------------------------------------ utilidades

    public static function hashPassword(string $password): string
    {
        return password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
    }

    /** Devuelve un mensaje de error, o null si la contraseña cumple la política. */
    public static function passwordPolicyError(string $password, string $username): ?string
    {
        if (mb_strlen($password) < self::PASSWORD_MIN) {
            return 'La contraseña debe tener al menos ' . self::PASSWORD_MIN . ' caracteres.';
        }
        if (strlen($password) > 200) {
            return 'La contraseña es demasiado larga (máximo 200 bytes).';
        }
        if ($username !== '' && stripos($password, $username) !== false) {
            return 'La contraseña no puede contener el nombre de usuario.';
        }
        return null;
    }

    /** Registra una acción del panel (sin emails ni datos personales en detail). */
    public static function audit(string $action, ?string $detail = null, ?int $uid = null): void
    {
        $uid ??= isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
        Database::getInstance()->execute(
            'INSERT INTO admin_audit_log (admin_user_id, action, detail, ip_hash, created_at) VALUES (?, ?, ?, ?, ?)',
            [$uid, mb_substr($action, 0, 60), $detail !== null ? mb_substr(Logger::redact($detail), 0, 255) : null, Http::clientIpHash(), gmdate('Y-m-d H:i:s')]
        );
    }

    private static function isLocked(array $user): bool
    {
        return !empty($user['locked_until']) && strtotime($user['locked_until'] . ' UTC') > time();
    }

    private static function registerFailure(array $user): void
    {
        $max = max(1, (int) Config::get('security.login_max_attempts', 5));
        $attempts = (int) $user['failed_attempts'] + 1;
        $db = Database::getInstance();
        if ($attempts >= $max) {
            $until = gmdate('Y-m-d H:i:s', time() + (int) Config::get('security.login_lockout', 1800));
            $db->execute('UPDATE admin_users SET failed_attempts = 0, locked_until = ? WHERE id = ?', [$until, $user['id']]);
            self::audit('account_locked', null, (int) $user['id']);
        } else {
            $db->execute('UPDATE admin_users SET failed_attempts = ? WHERE id = ?', [$attempts, $user['id']]);
        }
    }
}
