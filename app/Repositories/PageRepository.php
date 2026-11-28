<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PageRepository
{
    public function __construct(private PDO $db) {}

    public function findByPath(string $path): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM pages WHERE path = ? AND status = 'published'
               AND (published_at IS NULL OR published_at <= NOW()) LIMIT 1"
        );
        $stmt->execute([$path]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findByPathAny(string $path): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM pages WHERE path = ? LIMIT 1');
        $stmt->execute([$path]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM pages WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public function nav(): array
    {
        $stmt = $this->db->query(
            "SELECT id, parent_id, path, title, subtitle, sort_order
             FROM pages
             WHERE status = 'published' AND show_in_nav = 1
               AND (published_at IS NULL OR published_at <= NOW())
             ORDER BY sort_order ASC, title ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function navByPrefix(string $prefix): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, parent_id, path, title, subtitle, sort_order
             FROM pages
             WHERE status = 'published' AND show_in_nav = 1 AND path LIKE ?
               AND (published_at IS NULL OR published_at <= NOW())
             ORDER BY sort_order ASC, title ASC"
        );
        $stmt->execute([rtrim($prefix, '/') . '/%']);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function publishedChildren(string $prefix): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM pages
             WHERE status = 'published' AND path LIKE ? AND path <> ?
               AND (published_at IS NULL OR published_at <= NOW())
             ORDER BY sort_order ASC, title ASC"
        );
        $stmt->execute([rtrim($prefix, '/') . '/%', $prefix]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function paginate(int $page = 1, int $perPage = 15, ?string $search = null, ?string $status = null): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(title LIKE ? OR path LIKE ?)';
            $term = '%' . trim($search) . '%';
            $params[] = $term;
            $params[] = $term;
        }

        if ($status !== null && in_array($status, ['draft', 'published', 'archived'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare("SELECT COUNT(*) FROM pages {$whereSql}");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $sql = "SELECT * FROM pages {$whereSql} ORDER BY sort_order ASC, updated_at DESC LIMIT {$perPage} OFFSET {$offset}";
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
    public function search(string $term, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $this->db->prepare(
            "SELECT id, path, title, subtitle, body
             FROM pages
             WHERE status = 'published' AND (title LIKE ? OR subtitle LIKE ? OR body LIKE ?)
               AND (published_at IS NULL OR published_at <= NOW())
             ORDER BY sort_order ASC, title ASC
             LIMIT {$limit}"
        );
        $like = '%' . trim($term) . '%';
        $stmt->execute([$like, $like, $like]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function allForParent(?int $excludeId = null): array
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT id, title, path FROM pages WHERE id <> ? ORDER BY path ASC');
            $stmt->execute([$excludeId]);
        } else {
            $stmt = $this->db->query('SELECT id, title, path FROM pages ORDER BY path ASC');
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO pages
                (parent_id, path, slug, title, subtitle, body, hero_path, hero_alt, template, status,
                 show_in_nav, sort_order, published_at, meta_title, meta_description, og_path,
                 created_by, updated_by)
             VALUES
                (:parent_id, :path, :slug, :title, :subtitle, :body, :hero_path, :hero_alt, :template, :status,
                 :show_in_nav, :sort_order, :published_at, :meta_title, :meta_description, :og_path,
                 :created_by, :updated_by)'
        );
        $stmt->execute($this->bind($data));

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE pages SET
                parent_id = :parent_id, path = :path, slug = :slug, title = :title, subtitle = :subtitle,
                body = :body, hero_path = :hero_path, hero_alt = :hero_alt, template = :template,
                status = :status, show_in_nav = :show_in_nav, sort_order = :sort_order,
                published_at = :published_at, meta_title = :meta_title,
                meta_description = :meta_description, og_path = :og_path, updated_by = :updated_by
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
            'UPDATE pages SET status = ?, published_at = CASE
                WHEN ? = \'published\' AND published_at IS NULL THEN NOW()
                ELSE published_at END
             WHERE id = ?'
        );
        $stmt->execute([$status, $status, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM pages WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function pathExists(string $path, ?int $exceptId = null): bool
    {
        if ($exceptId !== null) {
            $stmt = $this->db->prepare('SELECT 1 FROM pages WHERE path = ? AND id <> ? LIMIT 1');
            $stmt->execute([$path, $exceptId]);
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM pages WHERE path = ? LIMIT 1');
            $stmt->execute([$path]);
        }

        return (bool)$stmt->fetchColumn();
    }

    /**
     * Apakah $nodeId berada di bawah $ancestorId pada hierarki halaman?
     * Dipakai untuk mencegah siklus induk (A -> B -> A).
     */
    public function isDescendantOf(int $nodeId, int $ancestorId): bool
    {
        $current = $nodeId;
        $guard = 0;

        while ($current > 0 && $guard < 50) {
            $stmt = $this->db->prepare('SELECT parent_id FROM pages WHERE id = ? LIMIT 1');
            $stmt->execute([$current]);
            $parent = $stmt->fetchColumn();

            if ($parent === false || $parent === null) {
                return false;
            }

            $parentId = (int)$parent;
            if ($parentId === $ancestorId) {
                return true;
            }

            $current = $parentId;
            $guard++;
        }

        return false;
    }

    private function bind(array $data): array
    {
        return [
            'parent_id' => $data['parent_id'] ?? null,
            'path' => (string)$data['path'],
            'slug' => (string)$data['slug'],
            'title' => (string)$data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'body' => $data['body'] ?? null,
            'hero_path' => $data['hero_path'] ?? null,
            'hero_alt' => $data['hero_alt'] ?? null,
            'template' => (string)($data['template'] ?? 'default'),
            'status' => (string)($data['status'] ?? 'draft'),
            'show_in_nav' => (int)($data['show_in_nav'] ?? 0),
            'sort_order' => (int)($data['sort_order'] ?? 0),
            'published_at' => $data['published_at'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'og_path' => $data['og_path'] ?? null,
            'created_by' => $data['created_by'] ?? null,
            'updated_by' => $data['updated_by'] ?? null,
        ];
    }
}
