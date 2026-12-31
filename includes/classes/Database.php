<?php
/**
 * Conexión PDO a MySQL (singleton) con consultas preparadas.
 * Los errores se registran SIN parámetros (pueden contener datos personales).
 */
final class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct(?PDO $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
            return;
        }
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            Config::get('db.host', 'localhost'),
            Config::get('db.name', ''),
            Config::get('db.charset', 'utf8mb4')
        );
        $this->pdo = new PDO($dsn, (string) Config::get('db.user', ''), (string) Config::get('db.pass', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $this->pdo->exec("SET NAMES utf8mb4, time_zone = '+00:00'");
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /** Abre una conexión nueva (p. ej. tras una espera larga: el hosting cierra las inactivas). */
    public static function reconnect(): self
    {
        return self::$instance = new self();
    }

    /** Permite inyectar otra conexión (tests con SQLite). */
    public static function setConnection(PDO $pdo): void
    {
        self::$instance = new self($pdo);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            Logger::error('db.query_failed', ['code' => $e->getCode(), 'sql' => substr(preg_replace('/\s+/', ' ', $sql), 0, 200)]);
            throw $e;
        }
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function fetchColumn(string $sql, array $params = []): mixed
    {
        return $this->query($sql, $params)->fetchColumn();
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    public function transaction(callable $fn): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $fn($this);
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
