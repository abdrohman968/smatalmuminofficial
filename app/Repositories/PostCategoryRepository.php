<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PostCategoryRepository
{
    public function __construct(private PDO $db) {}

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS posts_count
             FROM post_categories c
             ORDER BY c.sort_order ASC, c.name ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM post_categories WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM post_categories WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO post_categories (slug, name, description, sort_order)
             VALUES (:slug, :name, :description, :sort_order)'
        );
        $stmt->execute([
            'slug' => (string)$data['slug'],
            'name' => (string)$data['name'],
            'description' => $data['description'] ?? null,
            'sort_order' => (int)($data['sort_order'] ?? 0),
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE post_categories SET slug = :slug, name = :name,
                description = :description, sort_order = :sort_order
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'slug' => (string)$data['slug'],
            'name' => (string)$data['name'],
            'description' => $data['description'] ?? null,
            'sort_order' => (int)($data['sort_order'] ?? 0),
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM post_categories WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        if ($exceptId !== null) {
            $stmt = $this->db->prepare('SELECT 1 FROM post_categories WHERE slug = ? AND id <> ? LIMIT 1');
            $stmt->execute([$slug, $exceptId]);
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM post_categories WHERE slug = ? LIMIT 1');
            $stmt->execute([$slug]);
        }

        return (bool)$stmt->fetchColumn();
    }

    public function postsCount(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM posts WHERE category_id = ?');
        $stmt->execute([$id]);

        return (int)$stmt->fetchColumn();
    }
}
