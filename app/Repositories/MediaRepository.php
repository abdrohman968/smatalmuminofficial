<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class MediaRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(int $page = 1, int $perPage = 24, ?string $folder = null, ?string $search = null): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if ($folder !== null && trim($folder) !== '') {
            $where[] = 'folder = ?';
            $params[] = trim($folder);
        }

        if ($search !== null && trim($search) !== '') {
            $term = trim((string)preg_replace('/[+\-><()~*"@]+/', ' ', $search));
            if ($term !== '') {
                $where[] = 'MATCH(filename, alt, caption) AGAINST (? IN BOOLEAN MODE)';
                $params[] = $term . '*';
            }
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare("SELECT COUNT(*) FROM media {$whereSql}");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $sql = "SELECT * FROM media {$whereSql} ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}";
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
        $stmt = $this->db->prepare('SELECT * FROM media WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findByPath(string $path): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM media WHERE path = ? LIMIT 1');
        $stmt->execute([$path]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO media (path, filename, mime, width, height, bytes, alt, caption, credit, folder, created_by)
             VALUES (:path, :filename, :mime, :width, :height, :bytes, :alt, :caption, :credit, :folder, :created_by)'
        );
        $stmt->execute([
            'path' => (string)$data['path'],
            'filename' => (string)$data['filename'],
            'mime' => (string)$data['mime'],
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,
            'bytes' => $data['bytes'] ?? null,
            'alt' => $data['alt'] ?? null,
            'caption' => $data['caption'] ?? null,
            'credit' => $data['credit'] ?? null,
            'folder' => (string)($data['folder'] ?? 'umum'),
            'created_by' => $data['created_by'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateMeta(int $id, array $data): void
    {
        $stmt = $this->db->prepare('UPDATE media SET alt = ?, caption = ?, credit = ? WHERE id = ?');
        $stmt->execute([
            $data['alt'] ?? null,
            $data['caption'] ?? null,
            $data['credit'] ?? null,
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM media WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function deleteByPath(string $path): void
    {
        $path = trim($path);
        if ($path === '') {
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM media WHERE path = ?');
        $stmt->execute([$path]);
    }

    /**
     * Hitung berapa halaman/konten yang masih memakai berkas media ini,
     * baik sebagai gambar utama/sampul maupun di dalam isi rich text.
     */
    public function usageCount(string $path): int
    {
        $path = trim($path);
        if ($path === '') {
            return 0;
        }

        $like = '%' . addcslashes($path, '%_\\') . '%';

        $pageStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM pages
             WHERE hero_path = ? OR og_path = ? OR body LIKE ?'
        );
        $pageStmt->execute([$path, $path, $like]);

        $postStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM posts
             WHERE cover_path = ? OR og_path = ? OR body LIKE ?'
        );
        $postStmt->execute([$path, $path, $like]);

        return (int)$pageStmt->fetchColumn() + (int)$postStmt->fetchColumn();
    }

    /**
     * @param array<int, string> $paths
     * @return array<string, int>
     */
    public function usageMap(array $paths): array
    {
        $paths = array_values(array_unique(array_filter(
            array_map(static fn($path): string => trim((string)$path), $paths),
            static fn(string $path): bool => $path !== ''
        )));
        if ($paths === []) {
            return [];
        }

        $map = array_fill_keys($paths, 0);
        $pathList = implode(' UNION ALL ', array_fill(0, count($paths), 'SELECT ? AS path'));

        $pageSql = "SELECT paths.path, COUNT(p.id) AS c
                    FROM ({$pathList}) paths
                    LEFT JOIN pages p
                      ON p.hero_path = paths.path
                      OR p.og_path = paths.path
                      OR p.body LIKE CONCAT('%', paths.path, '%')
                    GROUP BY paths.path";
        $pageStmt = $this->db->prepare($pageSql);
        $pageStmt->execute($paths);
        foreach ($pageStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(string)$row['path']] = (int)$row['c'];
        }

        $postSql = "SELECT paths.path, COUNT(p.id) AS c
                    FROM ({$pathList}) paths
                    LEFT JOIN posts p
                      ON p.cover_path = paths.path
                      OR p.og_path = paths.path
                      OR p.body LIKE CONCAT('%', paths.path, '%')
                    GROUP BY paths.path";
        $postStmt = $this->db->prepare($postSql);
        $postStmt->execute($paths);
        foreach ($postStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(string)$row['path']] += (int)$row['c'];
        }

        return $map;
    }

    /** @return array<int, string> */
    public function folders(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT folder FROM media ORDER BY folder ASC');

        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function count(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM media')->fetchColumn();
    }
}
