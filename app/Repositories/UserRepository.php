<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
        ?string $role = null,
        ?int $isActive = null
    ): array {
        $offset = max(0, ($page - 1) * $perPage);
        $where = [];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
            $term = '%' . trim($search) . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if ($role !== null && in_array($role, ['admin', 'teacher', 'student'], true)) {
            $where[] = 'u.role = ?';
            $params[] = $role;
        }

        if ($isActive !== null) {
            $where[] = 'u.is_active = ?';
            $params[] = $isActive;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM users u {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT u.id, u.username, u.email, u.full_name, u.role, u.is_active, u.last_login_at, u.created_at,
                       EXISTS(SELECT 1 FROM students s WHERE s.user_id = u.id) AS has_student,
                       EXISTS(SELECT 1 FROM teachers t WHERE t.user_id = u.id) AS has_teacher
                FROM users u
                {$whereClause}
                ORDER BY FIELD(u.role, 'admin', 'teacher', 'student'), u.full_name ASC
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
        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.email, u.full_name, u.role, u.is_active, u.last_login_at, u.created_at,
                    EXISTS(SELECT 1 FROM students s WHERE s.user_id = u.id) AS has_student,
                    EXISTS(SELECT 1 FROM teachers t WHERE t.user_id = u.id) AS has_teacher
             FROM users u
             WHERE u.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByUsername(string $username, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT id, username FROM users WHERE username = ?';
        $params = [trim($username)];
        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByEmail(string $email, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT id, email FROM users WHERE email = ?';
        $params = [trim($email)];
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
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim((string)$data['username']),
            !empty($data['email']) ? trim((string)$data['email']) : null,
            password_hash((string)$data['password'], PASSWORD_DEFAULT),
            trim((string)$data['full_name']),
            (string)$data['role'],
            (int)($data['is_active'] ?? 1),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET username = ?, email = ?, full_name = ?, role = ?, is_active = ? WHERE id = ?'
        );
        return $stmt->execute([
            trim((string)$data['username']),
            !empty($data['email']) ? trim((string)$data['email']) : null,
            trim((string)$data['full_name']),
            (string)$data['role'],
            (int)($data['is_active'] ?? 1),
            $id,
        ]);
    }

    public function resetPassword(int $id, string $newPassword): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        return $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    }

    public function toggleStatus(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        return $stmt->execute([$id]);
    }
}