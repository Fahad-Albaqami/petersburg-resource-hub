<?php

declare(strict_types=1);

namespace App\Service;

use PDO;

/** Counts recent attempts per visitor, to slow down password guessing and contact-form spam. */
final class RateLimiter
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function tooMany(string $key, int $limit, int $seconds): bool
    {
        $query = $this->pdo->prepare('SELECT COUNT(*) FROM attempts WHERE bucket = ? AND attempted_at > ?');
        $query->execute([self::bucket($key), time() - $seconds]);

        return (int) $query->fetchColumn() >= $limit;
    }

    public function record(string $key): void
    {
        $this->pdo->prepare('DELETE FROM attempts WHERE attempted_at < ?')->execute([time() - 86400]);
        $this->pdo->prepare('INSERT INTO attempts (bucket, attempted_at) VALUES (?, ?)')->execute([self::bucket($key), time()]);
    }

    public function clear(string $key): void
    {
        $this->pdo->prepare('DELETE FROM attempts WHERE bucket = ?')->execute([self::bucket($key)]);
    }

    /** Stored as a hash, so the table never holds readable emails or IP addresses. */
    private static function bucket(string $key): string
    {
        return hash('sha256', $key);
    }
}
