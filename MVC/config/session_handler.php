<?php
// Stores PHP sessions in the app_sessions table instead of files.
// Needed on hosts where each request can land on a different short-lived
// instance (Vercel), so a file in /tmp would be gone on the next request.
// Turn on with SESSION_DRIVER=db.

class DbSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private PDO $pdo;
    private int $lifetime;

    public function __construct(PDO $pdo, ?int $lifetime = null)
    {
        $this->pdo = $pdo;
        $this->lifetime = $lifetime ?? (int)ini_get('session.gc_maxlifetime');
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT data FROM app_sessions WHERE id = ? AND last_activity >= ? LIMIT 1"
        );
        $stmt->execute([$id, time() - $this->lifetime]);
        $data = $stmt->fetchColumn();
        return $data === false ? '' : (string)$data;
    }

    public function write(string $id, string $data): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO app_sessions (id, data, last_activity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), last_activity = VALUES(last_activity)"
        );
        $stmt->bindValue(1, $id);
        $stmt->bindValue(2, $data, PDO::PARAM_LOB);
        $stmt->bindValue(3, time(), PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM app_sessions WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->pdo->prepare("DELETE FROM app_sessions WHERE last_activity < ?");
        $stmt->execute([time() - $max_lifetime]);
        return $stmt->rowCount();
    }

    // with session.use_strict_mode=1 PHP refuses ids that are not in the table
    public function validateId(string $id): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM app_sessions WHERE id = ? AND last_activity >= ? LIMIT 1"
        );
        $stmt->execute([$id, time() - $this->lifetime]);
        return (bool)$stmt->fetchColumn();
    }

    // called instead of write() when the session data did not change
    public function updateTimestamp(string $id, string $data): bool
    {
        $stmt = $this->pdo->prepare("UPDATE app_sessions SET last_activity = ? WHERE id = ?");
        return $stmt->execute([time(), $id]);
    }
}
