<?php
declare(strict_types=1);

final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?string $loadedId = null;

    public function __construct(private PDO $pdo, private int $lifetime)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function validateId(string $id): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM php_sessions WHERE session_id = ? AND expires_at > ?'
        );
        $stmt->execute([$id, time()]);
        return $stmt->fetchColumn() !== false;
    }

    public function read(string $id): string|false
    {
        $this->loadedId = $id;
        $stmt = $this->pdo->prepare(
            'SELECT payload FROM php_sessions WHERE session_id = ? AND expires_at > ?'
        );
        $stmt->execute([$id, time()]);
        $payload = $stmt->fetchColumn();

        if ($payload === false) {
            $stmt = $this->pdo->prepare(
                'INSERT IGNORE INTO php_sessions (session_id, payload, expires_at) VALUES (?, ?, ?)'
            );
            $stmt->execute([$id, '', time() + $this->lifetime]);
            return '';
        }

        return $payload;
    }

    public function write(string $id, string $data): bool
    {
        $expiresAt = time() + $this->lifetime;

        if ($this->loadedId === $id) {
            $stmt = $this->pdo->prepare(
                'UPDATE php_sessions SET payload = ?, expires_at = ? WHERE session_id = ?'
            );
            return $stmt->execute([$data, $expiresAt, $id]);
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO php_sessions (session_id, payload, expires_at) VALUES (?, ?, ?)'
        );
        return $stmt->execute([$id, $data, $expiresAt]);
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE php_sessions SET expires_at = ? WHERE session_id = ?'
        );
        return $stmt->execute([time() + $this->lifetime, $id]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM php_sessions WHERE session_id = ?');
        return $stmt->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->pdo->prepare('DELETE FROM php_sessions WHERE expires_at <= ?');
        $stmt->execute([time()]);
        return $stmt->rowCount();
    }
}