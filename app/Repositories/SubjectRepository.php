<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\SubjectGroup;
use PDO;

final class SubjectRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
        ?int $isActive = null,
        ?int $majorId = null,
        ?int $classId = null,
        ?string $group = null
    ): array {
        $offset = max(0, ($page - 1) * $perPage);
        $where = [];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(s.code LIKE ? OR s.name LIKE ?)';
            $searchTerm = '%' . trim($search) . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if ($isActive !== null) {
            $where[] = 's.is_active = ?';
            $params[] = $isActive;
        }

        if ($majorId !== null && $majorId > 0) {
            $where[] = '(s.major_id = ? OR s.major_id IS NULL)';
            $params[] = $majorId;
        }

        if ($classId !== null && $classId > 0) {
            $where[] = 's.class_id = ?';
            $params[] = $classId;
        }

        if ($group !== null && $group !== '') {
            $where[] = 's.curriculum_group = ?';
            $params[] = SubjectGroup::normalize($group);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM subjects s {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT s.id, s.code, s.name, s.curriculum_group, s.major_id, s.class_id, s.is_active,
            m.name AS major_name, m.code AS major_code,
            c.name AS class_name, c.academic_year,
            (SELECT COUNT(*) FROM questions q WHERE q.subject_id = s.id) AS questions_count,
            (SELECT COUNT(*) FROM exams e WHERE e.subject_id = s.id) AS exams_count
            FROM subjects s
            LEFT JOIN majors m ON m.id = s.major_id
            LEFT JOIN classes c ON c.id = s.class_id
            {$whereClause}
            ORDER BY s.curriculum_group ASC, s.name ASC, s.code ASC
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
            "SELECT s.id, s.code, s.name, s.curriculum_group, s.major_id, s.class_id, s.is_active,
                    m.name AS major_name, c.name AS class_name
             FROM subjects s
             LEFT JOIN majors m ON m.id = s.major_id
             LEFT JOIN classes c ON c.id = s.class_id
             WHERE s.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByCode(string $code, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT id, code, name, curriculum_group, is_active FROM subjects WHERE code = ?';
        $params = [trim($code)];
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
            'INSERT INTO subjects (code, name, curriculum_group, major_id, class_id, is_active) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            strtoupper(trim((string)$data['code'])),
            trim((string)$data['name']),
            SubjectGroup::normalize($data['curriculum_group'] ?? null),
            !empty($data['major_id']) ? (int)$data['major_id'] : null,
            !empty($data['class_id']) ? (int)$data['class_id'] : null,
            (int)($data['is_active'] ?? 1),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE subjects SET code = ?, name = ?, curriculum_group = ?, major_id = ?, class_id = ?, is_active = ? WHERE id = ?'
        );
        return $stmt->execute([
            strtoupper(trim((string)$data['code'])),
            trim((string)$data['name']),
            SubjectGroup::normalize($data['curriculum_group'] ?? null),
            !empty($data['major_id']) ? (int)$data['major_id'] : null,
            !empty($data['class_id']) ? (int)$data['class_id'] : null,
            (int)($data['is_active'] ?? 1),
            $id,
        ]);
    }

    public function toggleStatus(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE subjects SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function usageCounts(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                (SELECT COUNT(*) FROM questions WHERE subject_id = ?) AS questions_count,
                (SELECT COUNT(*) FROM exams WHERE subject_id = ?) AS exams_count,
                (SELECT COUNT(*) FROM teacher_subjects WHERE subject_id = ?) AS teacher_assignments_count'
        );
        $stmt->execute([$id, $id, $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'questions' => (int)($row['questions_count'] ?? 0),
            'exams' => (int)($row['exams_count'] ?? 0),
            'teacher_assignments' => (int)($row['teacher_assignments_count'] ?? 0),
        ];
    }

    /**
     * @return string[]
     */
    public function dependencyReasons(int $id): array
    {
        $counts = $this->usageCounts($id);
        $reasons = [];
        if (($counts['questions'] ?? 0) > 0) {
            $reasons[] = $counts['questions'] . ' butir bank soal';
        }
        if (($counts['exams'] ?? 0) > 0) {
            $reasons[] = $counts['exams'] . ' jadwal ujian';
        }
        if (($counts['teacher_assignments'] ?? 0) > 0) {
            $reasons[] = $counts['teacher_assignments'] . ' penugasan guru';
        }
        return $reasons;
    }

    public function delete(int $id): bool
    {
        return Database::transaction(function (PDO $pdo) use ($id): bool {
            $stmt = $pdo->prepare('SELECT id FROM subjects WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            if (!$stmt->fetchColumn()) {
                return false;
            }
            $reasons = $this->dependencyReasons($id);
            if ($reasons !== []) {
                throw new \App\Core\HttpException(422, 'Mata pelajaran masih memiliki data terkait dan tidak dapat dihapus.');
            }
            $del = $pdo->prepare('DELETE FROM subjects WHERE id = ?');
            return $del->execute([$id]);
        });
    }

    public function allActive(?string $group = null): array
    {
        $params = [];
        $where = 's.is_active = 1';
        if ($group !== null && $group !== '') {
            $where .= ' AND s.curriculum_group = ?';
            $params[] = SubjectGroup::normalize($group);
        }

        $stmt = $this->db->prepare(
            "SELECT s.id, s.code, s.name, s.curriculum_group, s.major_id, s.class_id,
                    m.name AS major_name, c.name AS class_name
             FROM subjects s
             LEFT JOIN majors m ON m.id = s.major_id
             LEFT JOIN classes c ON c.id = s.class_id
             WHERE {$where} ORDER BY s.curriculum_group ASC, s.name ASC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
