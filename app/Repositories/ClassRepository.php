<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ClassRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
        ?int $majorId = null,
        ?string $academicYear = null,
        ?int $isActive = null
    ): array {
        $offset = max(0, ($page - 1) * $perPage);
        $where = [];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $where[] = 'c.name LIKE ?';
            $params[] = '%' . trim($search) . '%';
        }

        if ($majorId !== null && $majorId > 0) {
            $where[] = 'c.major_id = ?';
            $params[] = $majorId;
        }

        if ($academicYear !== null && trim($academicYear) !== '') {
            $where[] = 'c.academic_year = ?';
            $params[] = trim($academicYear);
        }

        if ($isActive !== null) {
            $where[] = 'c.is_active = ?';
            $params[] = $isActive;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM classes c {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT c.id, c.name, c.academic_year, c.grade_level, c.is_active, c.major_id, c.homeroom_teacher_id,
            m.code AS major_code, m.name AS major_name,
            (SELECT u.full_name FROM users u JOIN teachers t ON t.id = c.homeroom_teacher_id WHERE t.user_id = u.id) AS homeroom_name,
            (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS students_count
            FROM classes c
            LEFT JOIN majors m ON m.id = c.major_id
            {$whereClause}
            ORDER BY c.academic_year DESC, c.grade_level ASC, c.name ASC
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
        $stmt = $this->db->prepare("SELECT c.*, m.code AS major_code, m.name AS major_name 
            FROM classes c 
            LEFT JOIN majors m ON m.id = c.major_id 
            WHERE c.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByNameAndYear(string $name, string $academicYear, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT id, name, academic_year FROM classes WHERE name = ? AND academic_year = ?';
        $params = [trim($name), trim($academicYear)];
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
        $stmt = $this->db->prepare("INSERT INTO classes (major_id, homeroom_teacher_id, name, academic_year, grade_level, is_active)
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            !empty($data['major_id']) ? (int)$data['major_id'] : null,
            !empty($data['homeroom_teacher_id']) ? (int)$data['homeroom_teacher_id'] : null,
            trim((string)$data['name']),
            trim((string)$data['academic_year']),
            (int)$data['grade_level'],
            (int)($data['is_active'] ?? 1),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("UPDATE classes
            SET major_id = ?, homeroom_teacher_id = ?, name = ?, academic_year = ?, grade_level = ?, is_active = ?
            WHERE id = ?");
        return $stmt->execute([
            !empty($data['major_id']) ? (int)$data['major_id'] : null,
            !empty($data['homeroom_teacher_id']) ? (int)$data['homeroom_teacher_id'] : null,
            trim((string)$data['name']),
            trim((string)$data['academic_year']),
            (int)$data['grade_level'],
            (int)($data['is_active'] ?? 1),
            $id,
        ]);
    }

    public function toggleStatus(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE classes SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function studentCount(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM students WHERE class_id = ?');
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    public function examAssignmentCount(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM exam_classes WHERE class_id = ?');
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * @return array<string, int>
     */
    public function dependencyCounts(int $id): array
    {
        $checks = [
            'students' => 'SELECT COUNT(*) FROM students WHERE class_id = ?',
            'exam_assignments' => 'SELECT COUNT(*) FROM exam_classes WHERE class_id = ?',
            'questions' => 'SELECT COUNT(*) FROM questions WHERE class_id = ?',
            'subjects' => 'SELECT COUNT(*) FROM subjects WHERE class_id = ?',
        ];
        $counts = [];
        foreach ($checks as $key => $sql) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $counts[$key] = (int)$stmt->fetchColumn();
        }
        return $counts;
    }

    /**
     * @return string[]
     */
    public function dependencyReasons(int $id): array
    {
        $counts = $this->dependencyCounts($id);
        $reasons = [];
        if (($counts['students'] ?? 0) > 0) {
            $reasons[] = $counts['students'] . ' siswa';
        }
        if (($counts['exam_assignments'] ?? 0) > 0) {
            $reasons[] = $counts['exam_assignments'] . ' penugasan ujian';
        }
        if (($counts['questions'] ?? 0) > 0) {
            $reasons[] = $counts['questions'] . ' butir soal';
        }
        if (($counts['subjects'] ?? 0) > 0) {
            $reasons[] = $counts['subjects'] . ' mata pelajaran terikat';
        }
        return $reasons;
    }

    public function delete(int $id): bool
    {
        return Database::transaction(function (PDO $pdo) use ($id): bool {
            $stmt = $pdo->prepare('SELECT id FROM classes WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            if (!$stmt->fetchColumn()) {
                return false;
            }
            $reasons = $this->dependencyReasons($id);
            if ($reasons !== []) {
                throw new \App\Core\HttpException(422, 'Kelas masih memiliki data terkait dan tidak dapat dihapus.');
            }
            $del = $pdo->prepare('DELETE FROM classes WHERE id = ?');
            return $del->execute([$id]);
        });
    }

    public function allActive(): array
    {
        return $this->db->query("SELECT c.id, c.name, c.grade_level, c.academic_year, m.code AS major_code, m.name AS major_name
            FROM classes c 
            LEFT JOIN majors m ON m.id = c.major_id 
            WHERE c.is_active = 1 
            ORDER BY c.grade_level ASC, c.name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAcademicYears(): array
    {
        return $this->db->query("SELECT DISTINCT academic_year FROM classes ORDER BY academic_year DESC")->fetchAll(PDO::FETCH_COLUMN);
    }
}

