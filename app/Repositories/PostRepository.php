<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PostRepository
{
    public function __construct(private PDO $db) {}

    public function paginatePublic(
        string $type,
        int $page = 1,
        int $perPage = 9,
        ?string $categorySlug = null,
        ?string $search = null
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(48, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ["p.type = ?", "p.status = 'published'", $this->scheduled('p')];
        $params = [$type];

        if ($categorySlug !== null && trim($categorySlug) !== '') {
            $where[] = 'c.slug = ?';
            $params[] = trim($categorySlug);
        }

        if ($search !== null && trim($search) !== '') {
            $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.body LIKE ?)';
            $term = '%' . trim($search) . '%';
            array_push($params, $term, $term, $term);
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $order = $type === 'agenda'
            ? 'COALESCE(p.event_start, p.published_at, p.created_at) ASC'
            : 'COALESCE(p.published_at, p.created_at) DESC';

        $count = $this->db->prepare(
            "SELECT COUNT(*) FROM posts p LEFT JOIN post_categories c ON c.id = p.category_id {$whereSql}"
        );
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM posts p
                LEFT JOIN post_categories c ON c.id = p.category_id
                {$whereSql}
                ORDER BY {$order}, p.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function latest(string $type, int $limit = 6): array
    {
        $limit = max(1, min(24, $limit));
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM posts p
             LEFT JOIN post_categories c ON c.id = p.category_id
             WHERE p.type = ? AND p.status = 'published'
               AND " . $this->scheduled('p') . "
             ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
             LIMIT {$limit}"
        );
        $stmt->execute([$type]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function featured(int $limit = 3): array
    {
        $limit = max(1, min(12, $limit));
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM posts p
             LEFT JOIN post_categories c ON c.id = p.category_id
             WHERE p.status = 'published' AND p.is_featured = 1
               AND " . $this->scheduled('p') . "
             ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
             LIMIT {$limit}"
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function upcomingAgenda(int $limit = 4): array
    {
        $limit = max(1, min(24, $limit));
        $stmt = $this->db->prepare(
            "SELECT p.* FROM posts p
             WHERE p.type = 'agenda' AND p.status = 'published'
               AND " . $this->scheduled('p') . "
               AND COALESCE(p.event_end, p.event_start) >= CURDATE()
             ORDER BY COALESCE(p.event_start, p.published_at) ASC, p.id ASC
             LIMIT {$limit}"
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function search(string $term, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM posts p
             LEFT JOIN post_categories c ON c.id = p.category_id
             WHERE p.status = 'published'
               AND " . $this->scheduled('p') . "
               AND (p.title LIKE ? OR p.excerpt LIKE ? OR p.body LIKE ?)
             ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
             LIMIT {$limit}"
        );
        $like = '%' . trim($term) . '%';
        $stmt->execute([$like, $like, $like]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findBySlug(string $type, string $slug): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM posts p
             LEFT JOIN post_categories c ON c.id = p.category_id
             WHERE p.type = ? AND p.slug = ? AND p.status = 'published'
               AND " . $this->scheduled('p') . "
             LIMIT 1"
        );
        $stmt->execute([$type, $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public function related(array $post, int $limit = 3): array
    {
        $limit = max(1, min(12, $limit));
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM posts p
             LEFT JOIN post_categories c ON c.id = p.category_id
             WHERE p.type = ? AND p.status = 'published' AND p.id <> ?
             ORDER BY (p.category_id <=> ?) DESC, COALESCE(p.published_at, p.created_at) DESC
             LIMIT {$limit}"
        );
        $stmt->execute([(string)$post['type'], (int)$post['id'], $post['category_id'] ?? null]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function galleryAlbums(int $limit = 24): array
    {
        return $this->latest('gallery', $limit);
    }

    public function paginateAdmin(
        string $type,
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null,
        ?int $categoryId = null
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['p.type = ?'];
        $params = [$type];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(p.title LIKE ? OR p.slug LIKE ?)';
            $term = '%' . trim($search) . '%';
            array_push($params, $term, $term);
        }

        if ($status !== null && in_array($status, ['draft', 'published', 'archived'], true)) {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }

        if ($categoryId !== null && $categoryId > 0) {
            $where[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $count = $this->db->prepare("SELECT COUNT(*) FROM posts p {$whereSql}");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $sql = "SELECT p.*, c.name AS category_name
                FROM posts p
                LEFT JOIN post_categories c ON c.id = p.category_id
                {$whereSql}
                ORDER BY p.updated_at DESC, p.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM posts WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO posts
                (type, category_id, slug, title, excerpt, body, cover_path, cover_alt, status,
                 published_at, event_start, event_end, location, is_featured, author_id,
                 meta_title, meta_description, og_path)
             VALUES
                (:type, :category_id, :slug, :title, :excerpt, :body, :cover_path, :cover_alt, :status,
                 :published_at, :event_start, :event_end, :location, :is_featured, :author_id,
                 :meta_title, :meta_description, :og_path)'
        );
        $stmt->execute($this->bind($data));

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE posts SET
                type = :type, category_id = :category_id, slug = :slug, title = :title,
                excerpt = :excerpt, body = :body, cover_path = :cover_path, cover_alt = :cover_alt,
                status = :status, published_at = :published_at, event_start = :event_start,
                event_end = :event_end, location = :location, is_featured = :is_featured,
                author_id = :author_id, meta_title = :meta_title, meta_description = :meta_description,
                og_path = :og_path
             WHERE id = :id'
        );
        $stmt->execute($this->bind($data));
    }

    public function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['draft', 'published', 'archived'], true)) {
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE posts SET status = ?, published_at = CASE
                WHEN ? = \'published\' AND published_at IS NULL THEN NOW()
                ELSE published_at END
             WHERE id = ?'
        );
        $stmt->execute([$status, $status, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM posts WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function slugExists(string $type, string $slug, ?int $exceptId = null): bool
    {
        if ($exceptId !== null) {
            $stmt = $this->db->prepare('SELECT 1 FROM posts WHERE type = ? AND slug = ? AND id <> ? LIMIT 1');
            $stmt->execute([$type, $slug, $exceptId]);
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM posts WHERE type = ? AND slug = ? LIMIT 1');
            $stmt->execute([$type, $slug]);
        }

        return (bool)$stmt->fetchColumn();
    }

    /**
     * Konten hanya tampil di situs publik setelah waktu terbitnya tiba.
     * published_at NULL tetap dianggap terbit (data lama).
     */
    private function scheduled(string $alias = 'p'): string
    {
        return "({$alias}.published_at IS NULL OR {$alias}.published_at <= NOW())";
    }

    private function bind(array $data): array
    {
        return [
            'type' => (string)$data['type'],
            'category_id' => $data['category_id'] ?? null,
            'slug' => (string)$data['slug'],
            'title' => (string)$data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'] ?? null,
            'cover_path' => $data['cover_path'] ?? null,
            'cover_alt' => $data['cover_alt'] ?? null,
            'status' => (string)($data['status'] ?? 'draft'),
            'published_at' => $data['published_at'] ?? null,
            'event_start' => $data['event_start'] ?? null,
            'event_end' => $data['event_end'] ?? null,
            'location' => $data['location'] ?? null,
            'is_featured' => (int)($data['is_featured'] ?? 0),
            'author_id' => $data['author_id'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'og_path' => $data['og_path'] ?? null,
        ];
    }
}
