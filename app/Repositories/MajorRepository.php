<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class MajorRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(int $page = 1, int $perPage = 15, ?string $search = null, ?int $isActive = null): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $where = [];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(code LIKE ? OR name LIKE ?)';
            $searchTerm = '%' . trim($search) . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if ($isActive !== null) {
            $where[] = 'is_active = ?';
            $params[] = $isActive;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM majors {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT id, code, name, is_active, 
            (SELECT COUNT(*) FROM classes c WHERE c.major_id = majors.id) AS classes_count,
            (SELECT COUNT(*) FROM subjects s WHERE s.major_id = majors.id) AS subjects_count
            FROM majors {$whereClause} 
            ORDER BY code ASC 
            LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, code, name, is_active FROM majors WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByCode(string $code, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT id, code, name, is_active FROM majors WHERE code = ?';
        $params = [$code];
        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare('INSERT INTO majors (code, name, is_active) VALUES (?, ?, ?)');
        $stmt->execute([
            strtoupper(trim((string)$data['code'])),
            trim((string)$data['name']),
            (int)($data['is_active'] ?? 1),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare('UPDATE majors SET code = ?, name = ?, is_active = ? WHERE id = ?');
        return $stmt->execute([
            strtoupper(trim((string)$data['code'])),
            trim((string)$data['name']),
            (int)($data['is_active'] ?? 1),
            $id,
        ]);
    }

    public function toggleStatus(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE majors SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        return $stmt->execute([$id]);
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1');
        $stmt->execute([$table]);
        return (bool)$stmt->fetchColumn();
    }

    public function usageCounts(int $id): array
    {
        $ppdbCount = 0;
        if ($this->tableExists('ppdb_registrants')) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM ppdb_registrants WHERE major_id = ?');
            $stmt->execute([$id]);
            $ppdbCount = (int)$stmt->fetchColumn();
        }

        $stmt = $this->db->prepare(
            'SELECT
                (SELECT COUNT(*) FROM classes WHERE major_id = ?) AS classes_count,
                (SELECT COUNT(*) FROM subjects WHERE major_id = ?) AS subjects_count'
        );
        $stmt->execute([$id, $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'classes' => (int)($row['classes_count'] ?? 0),
            'subjects' => (int)($row['subjects_count'] ?? 0),
            'ppdb_registrations' => $ppdbCount,
        ];
    }

    /**
     * @return string[]
     */
    public function dependencyReasons(int $id): array
    {
        $counts = $this->usageCounts($id);
        $reasons = [];
        if (($counts['classes'] ?? 0) > 0) {
            $reasons[] = $counts['classes'] . ' kelas';
        }
        if (($counts['subjects'] ?? 0) > 0) {
            $reasons[] = $counts['subjects'] . ' mata pelajaran';
        }
        if (($counts['ppdb_registrations'] ?? 0) > 0) {
            $reasons[] = $counts['ppdb_registrations'] . ' pendaftaran PPDB';
        }
        return $reasons;
    }

    public function delete(int $id): bool
    {
        return Database::transaction(function (PDO $pdo) use ($id): bool {
            $stmt = $pdo->prepare('SELECT id FROM majors WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            if (!$stmt->fetchColumn()) {
                return false;
            }
            $reasons = $this->dependencyReasons($id);
            if ($reasons !== []) {
                throw new \App\Core\HttpException(422, 'Jurusan masih memiliki data terkait dan tidak dapat dihapus.');
            }
            $del = $pdo->prepare('DELETE FROM majors WHERE id = ?');
            return $del->execute([$id]);
        });
    }

    public function allActive(): array
    {
        return $this->db->query('SELECT id, code, name FROM majors WHERE is_active = 1 ORDER BY code ASC')->fetchAll(PDO::FETCH_ASSOC);
    }
}

