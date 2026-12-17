<?php

declare(strict_types=1);

namespace App\Data;

use PDO;

final class Resources
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function search(?Category $category = null, string $words = ''): array
    {
        $where = [];
        $values = [];
        if ($category !== null) {
            $where[] = 'category = ?';
            $values[] = $category->value;
        }
        if ($words !== '') {
            // "!" marks a literal % or _ so that visitors can search for those characters.
            $like = '%' . strtr($words, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where[] = "(title LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')";
            array_push($values, $like, $like);
        }
        $sql = 'SELECT * FROM resources'
            . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where))
            . ' ORDER BY title';
        $query = $this->pdo->prepare($sql);
        $query->execute($values);

        return $query->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $query = $this->pdo->prepare('SELECT * FROM resources WHERE id = ?');
        $query->execute([$id]);

        return $query->fetch() ?: null;
    }

    /** @param array<string, ?string> $data */
    public function add(array $data, ?string $image): int
    {
        $this->pdo
            ->prepare('INSERT INTO resources (title, description, category, url, phone, email, address, image, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([...self::columns($data), $image, gmdate('Y-m-d H:i:s')]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, ?string> $data */
    public function update(int $id, array $data, ?string $image): void
    {
        $this->pdo
            ->prepare('UPDATE resources SET title = ?, description = ?, category = ?, url = ?, phone = ?, email = ?, address = ?, image = ?, updated_at = ? WHERE id = ?')
            ->execute([...self::columns($data), $image, gmdate('Y-m-d H:i:s'), $id]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM resources WHERE id = ?')->execute([$id]);
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM resources')->fetchColumn();
    }

    /**
     * @param array<string, ?string> $data
     * @return list<?string>
     */
    private static function columns(array $data): array
    {
        return [
            $data['title'], $data['description'], $data['category'], $data['url'],
            ($data['phone'] ?? '') ?: null, ($data['email'] ?? '') ?: null, ($data['address'] ?? '') ?: null,
        ];
    }
}
