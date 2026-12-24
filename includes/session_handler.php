<?php

declare(strict_types=1);

/**
 * Database-backed PHP Session Handler.
 * Berguna untuk Vercel Serverless + TiDB Cloud agar session admin tidak hilang
 * saat container cold start.
 */
class IkiwDbSessionHandler implements SessionHandlerInterface
{
    private PDO $pdo;
    private int $ttl;

    public function __construct(PDO $pdo, int $ttl = 86400)
    {
        $this->pdo = $pdo;
        $this->ttl = $ttl;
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
        try {
            $stmt = $this->pdo->prepare(
                'SELECT data FROM sessions WHERE id = :id AND expires_at >= :now LIMIT 1'
            );
            $stmt->execute([':id' => $id, ':now' => time()]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? (string)$row['data'] : '';
        } catch (Throwable) {
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $expires = time() + $this->ttl;
            $stmt = $this->pdo->prepare(
                'INSERT INTO sessions (id, data, expires_at)
                 VALUES (:id, :data, :expires)
                 ON DUPLICATE KEY UPDATE data = VALUES(data), expires_at = VALUES(expires_at)'
            );
            return $stmt->execute([
                ':id'      => $id,
                ':data'    => $data,
                ':expires' => $expires,
            ]);
        } catch (Throwable) {
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE id = :id');
            return $stmt->execute([':id' => $id]);
        } catch (Throwable) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE expires_at < :now');
            $stmt->execute([':now' => time()]);
            return $stmt->rowCount();
        } catch (Throwable) {
            return false;
        }
    }
}
