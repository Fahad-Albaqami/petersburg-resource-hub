<?php

declare(strict_types=1);

namespace App\Data;

use PDO;

final class Users
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(string $firstName, string $lastName, string $email, string $password, bool $isAdmin = false): int
    {
        $this->pdo
            ->prepare('INSERT INTO users (first_name, last_name, email, password_hash, is_admin, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$firstName, $lastName, strtolower($email), self::hash($password), (int) $isAdmin, gmdate('Y-m-d H:i:s')]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $query = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $query->execute([$id]);

        return $query->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $query = $this->pdo->prepare('SELECT * FROM users WHERE email = ?');
        $query->execute([strtolower($email)]);

        return $query->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->pdo
            ->query('SELECT id, first_name, last_name, email, is_admin, created_at FROM users ORDER BY last_name, first_name')
            ->fetchAll();
    }

    public function setAdmin(int $id, bool $isAdmin): void
    {
        $this->pdo->prepare('UPDATE users SET is_admin = ? WHERE id = ?')->execute([(int) $isAdmin, $id]);
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}
