<?php
/**
 * Administradores del panel /admin (solo por SSH).
 *
 *   php database/create_admin.php                      Crea un administrador (con 2FA)
 *   php database/create_admin.php --reset-2fa USUARIO  Genera una clave 2FA nueva
 *   php database/create_admin.php --reset-password USUARIO
 *   php database/create_admin.php --unlock USUARIO     Quita el bloqueo por intentos fallidos
 *   php database/create_admin.php --list               Lista los administradores
 *
 * El 2FA es obligatorio: la cuenta solo queda activa cuando escribís un
 * código válido de la app de autenticación. Las contraseñas se piden sin
 * mostrarse en pantalla y nunca se aceptan como argumento.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
if (!IS_CLI) {
    http_response_code(403);
    exit;
}

$db = Database::getInstance();
$args = array_slice($argv, 1);
$cmd = $args[0] ?? '';
$target = $args[1] ?? '';

try {
    Config::secret('security.totp_key');
} catch (RuntimeException $e) {
    fail($e->getMessage());
}

switch ($cmd) {
    case '':
        $username = ask('Usuario (letras, números, punto, guion; 3-50): ');
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', $username)) {
            fail('Usuario no válido.');
        }
        $db = Database::reconnect();
        if ($db->fetchColumn('SELECT 1 FROM admin_users WHERE username = ?', [$username])) {
            fail("Ya existe el usuario {$username}.");
        }
        $hash = AdminAuth::hashPassword(askNewPassword($username));
        $now = gmdate('Y-m-d H:i:s');
        $db = Database::reconnect();
        $db->execute(
            'INSERT INTO admin_users (username, password_hash, totp_enabled, password_changed_at, created_at, updated_at) VALUES (?, ?, 0, ?, ?, ?)',
            [$username, $hash, $now, $now, $now]
        );
        $id = (int) $db->lastInsertId();
        enrollTotp($db, $id, $username);
        auditCli($db, $id, 'admin_created');
        out("Administrador {$username} creado con 2FA. Entrá en " . url('admin/login'));
        break;

    case '--reset-2fa':
        $user = findUser($db, $target);
        enrollTotp($db, (int) $user['id'], $user['username']);
        auditCli($db, (int) $user['id'], '2fa_reset');
        out('2FA renovado. La clave anterior ya no sirve.');
        break;

    case '--reset-password':
        $user = findUser($db, $target);
        $hash = AdminAuth::hashPassword(askNewPassword($user['username']));
        $now = gmdate('Y-m-d H:i:s');
        Database::reconnect()->execute(
            'UPDATE admin_users SET password_hash = ?, password_changed_at = ?, failed_attempts = 0, locked_until = NULL, updated_at = ? WHERE id = ?',
            [$hash, $now, $now, $user['id']]
        );
        auditCli($db, (int) $user['id'], 'password_changed');
        out('Contraseña cambiada. Las sesiones abiertas de esa cuenta se cerraron.');
        break;

    case '--unlock':
        $user = findUser($db, $target);
        $db->execute('UPDATE admin_users SET failed_attempts = 0, locked_until = NULL WHERE id = ?', [$user['id']]);
        auditCli($db, (int) $user['id'], 'account_unlocked');
        out('Cuenta desbloqueada.');
        break;

    case '--list':
        foreach ($db->fetchAll('SELECT username, totp_enabled, locked_until, last_login_at FROM admin_users ORDER BY username') as $u) {
            out(sprintf('%-30s 2FA: %-3s  bloqueada: %-3s  último acceso: %s',
                $u['username'], $u['totp_enabled'] ? 'sí' : 'NO',
                $u['locked_until'] && strtotime($u['locked_until'] . ' UTC') > time() ? 'sí' : 'no',
                $u['last_login_at'] ? AdminUi::localTime($u['last_login_at']) : '—'));
        }
        break;

    default:
        fail("Opción desconocida. Uso:\n  php database/create_admin.php [--reset-2fa|--reset-password|--unlock USUARIO | --list]");
}
exit(0);

// ==========================================================================

function out(string $s): void
{
    fwrite(STDOUT, $s . PHP_EOL);
}

function fail(string $s): never
{
    fwrite(STDERR, 'Error: ' . $s . PHP_EOL);
    exit(1);
}

function ask(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    $line = fgets(STDIN);
    return $line === false ? '' : trim($line);
}

/** Lee una línea sin mostrarla (si el terminal lo permite). */
function askHidden(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    // stty oculta lo que se escribe. Si el hosting desactiva shell_exec y
    // system, se avisa y se lee igualmente (visible en pantalla).
    $run = function_exists('shell_exec') ? 'shell_exec' : (function_exists('system') ? 'system' : null);
    $tty = DIRECTORY_SEPARATOR === '/' && $run !== null && (!function_exists('posix_isatty') || posix_isatty(STDIN));
    if ($tty) {
        @$run('stty -echo');
    } elseif (!function_exists('posix_isatty') || posix_isatty(STDIN)) {
        fwrite(STDOUT, '(aviso: no se puede ocultar lo que escribís) ');
    }
    $line = fgets(STDIN);
    if ($tty) {
        @$run('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }
    return $line === false ? '' : rtrim($line, "\r\n");
}

function askNewPassword(string $username): string
{
    for ($i = 0; $i < 3; $i++) {
        $p1 = askHidden('Contraseña (mínimo ' . AdminAuth::PASSWORD_MIN . ' caracteres): ');
        if ($err = AdminAuth::passwordPolicyError($p1, $username)) {
            out($err);
            continue;
        }
        if (askHidden('Repetila: ') !== $p1) {
            out('No coinciden.');
            continue;
        }
        return $p1;
    }
    fail('Demasiados intentos.');
}

function findUser(Database $db, string $username): array
{
    if ($username === '') {
        fail('Indicá el usuario.');
    }
    $u = $db->fetchOne('SELECT * FROM admin_users WHERE username = ?', [$username]);
    if ($u === null) {
        fail("No existe el usuario {$username}.");
    }
    return $u;
}

/** Genera una clave TOTP, la muestra y solo la guarda tras un código válido. */
function enrollTotp(Database $db, int $id, string $username): void
{
    $secret = Totp::generateSecret();
    out('');
    out('Verificación en dos pasos');
    out('En tu app de autenticación (Google Authenticator, Authy, 1Password…), añadí una cuenta');
    out('"basada en tiempo" con esta clave:');
    out('');
    out('    ' . Totp::formatSecret($secret));
    out('');
    out('Si tu app admite enlaces otpauth://, también podés usar este (no lo pegues en servicios web):');
    out('    ' . Totp::uri($secret, $username));
    out('');
    for ($i = 0; $i < 3; $i++) {
        $step = Totp::verify($secret, ask('Código de 6 dígitos que muestra la app: '));
        if ($step !== null) {
            // Conexión nueva: el hosting cierra las inactivas mientras se configura la app.
            Database::reconnect()->execute(
                'UPDATE admin_users SET totp_secret = ?, totp_enabled = 1, totp_last_step = ?, failed_attempts = 0, locked_until = NULL, updated_at = ? WHERE id = ?',
                [Totp::encrypt($secret), $step, gmdate('Y-m-d H:i:s'), $id]
            );
            return;
        }
        out('Código incorrecto. Revisá la clave y la hora del móvil.');
    }
    fail('No se activó el 2FA: la cuenta no podrá entrar hasta repetir con --reset-2fa ' . $username);
}

function auditCli(Database $db, int $id, string $action): void
{
    Database::getInstance()->execute(
        'INSERT INTO admin_audit_log (admin_user_id, action, detail, ip_hash, created_at) VALUES (?, ?, ?, NULL, ?)',
        [$id, $action, 'desde la consola (SSH)', gmdate('Y-m-d H:i:s')]
    );
}
