<?php

declare(strict_types=1);

namespace App\Repositories;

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

    public function usageCounts(int $id): array
    {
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
        ];
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM majors WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function allActive(): array
    {
        return $this->db->query('SELECT id, code, name FROM majors WHERE is_active = 1 ORDER BY code ASC')->fetchAll(PDO::FETCH_ASSOC);
    }
}

