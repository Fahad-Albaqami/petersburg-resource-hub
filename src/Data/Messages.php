<?php

declare(strict_types=1);

namespace App\Data;

use PDO;

final class Messages
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array<string, ?string> $data */
    public function add(array $data): void
    {
        $this->pdo
            ->prepare('INSERT INTO messages (first_name, last_name, phone, email, body, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([
                $data['first_name'], $data['last_name'], $data['phone'] ?: null,
                $data['email'], $data['body'], gmdate('Y-m-d H:i:s'),
            ]);
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM messages ORDER BY id DESC')->fetchAll();
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();
    }
}
