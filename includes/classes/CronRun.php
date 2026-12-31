<?php
/**
 * Registro de ejecuciones de tareas programadas (tabla cron_runs) y
 * bloqueo para que dos ejecuciones no se solapen.
 */
final class CronRun
{
    private $lock = null;
    private int $id = 0;

    public function __construct(private string $job)
    {
    }

    /** Toma el bloqueo; false si ya hay otra ejecución en curso. */
    public function acquire(): bool
    {
        $dir = (string) Config::get('logs.path', ROOT_PATH . '/logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $this->lock = fopen($dir . '/' . $this->job . '.lock', 'c');
        return $this->lock !== false && flock($this->lock, LOCK_EX | LOCK_NB);
    }

    public function start(): void
    {
        $db = Database::getInstance();
        $db->execute("INSERT INTO cron_runs (job, started_at, status) VALUES (?, ?, 'running')", [$this->job, gmdate('Y-m-d H:i:s')]);
        $this->id = (int) $db->lastInsertId();
    }

    public function finish(string $status, int $processed = 0, int $errors = 0, ?string $message = null): void
    {
        if ($this->id === 0) {
            return;
        }
        Database::getInstance()->execute(
            'UPDATE cron_runs SET finished_at = ?, status = ?, processed = ?, errors = ?, message = ? WHERE id = ?',
            [gmdate('Y-m-d H:i:s'), $status, $processed, $errors, $message !== null ? mb_substr(Logger::redact($message), 0, 500) : null, $this->id]
        );
    }

    public function __destruct()
    {
        if ($this->lock) {
            flock($this->lock, LOCK_UN);
            fclose($this->lock);
        }
    }
}
