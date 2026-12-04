<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use App\Core\Crypto;
use App\Core\Database;

final class StudentRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
        ?int $classId = null,
        ?int $isActive = null,
        ?int $majorId = null
    ): array {
        $offset = max(0, ($page - 1) * $perPage);
        $where = ["u.role = 'student'"];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR s.student_number LIKE ? OR s.nisn LIKE ?)';
            $searchTerm = '%' . trim($search) . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if ($classId !== null && $classId > 0) {
            $where[] = 's.class_id = ?';
            $params[] = $classId;
        }

        if ($isActive !== null) {
            $where[] = 'u.is_active = ?';
            $params[] = $isActive;
        }

        if ($majorId !== null && $majorId > 0) {
            $where[] = 'c.major_id = ?';
            $params[] = $majorId;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM students s JOIN users u ON u.id = s.user_id LEFT JOIN classes c ON c.id = s.class_id {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT s.id, s.user_id, s.class_id, s.student_number, s.nisn, s.gender,
            u.username, u.email, u.full_name, u.is_active, u.last_login_at, u.password_recovery,
            c.name AS class_name, c.academic_year,
            m.id AS major_id, m.name AS major_name, m.code AS major_code,
            (SELECT COUNT(*) FROM exam_sessions es WHERE es.student_id = s.id) AS exam_sessions_count
            FROM students s
            JOIN users u ON u.id = s.user_id
            LEFT JOIN classes c ON c.id = s.class_id
            LEFT JOIN majors m ON m.id = c.major_id
            {$whereClause}
            ORDER BY c.name ASC, s.student_number ASC, u.full_name ASC
            LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as &$row) {
            $row['password_plain'] = Crypto::decrypt($row['password_recovery'] ?? null);
            unset($row['password_recovery']);
        }
        unset($row);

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
        $stmt = $this->db->prepare("SELECT s.id, s.user_id, s.class_id, s.student_number, s.nisn, s.gender,
            u.username, u.email, u.full_name, u.is_active, u.last_login_at,
            c.name AS class_name, c.academic_year
            FROM students s
            JOIN users u ON u.id = s.user_id
            LEFT JOIN classes c ON c.id = s.class_id
            WHERE s.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByStudentNumber(string $nis, ?int $excludeStudentId = null): ?array
    {
        $sql = 'SELECT id, user_id, student_number FROM students WHERE student_number = ?';
        $params = [trim($nis)];
        if ($excludeStudentId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeStudentId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByNisn(string $nisn, ?int $excludeStudentId = null): ?array
    {
        $sql = 'SELECT id, user_id, nisn FROM students WHERE nisn = ?';
        $params = [trim($nisn)];
        if ($excludeStudentId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeStudentId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByUsername(string $username, ?int $excludeUserId = null): ?array
    {
        $sql = 'SELECT id, username FROM users WHERE username = ?';
        $params = [trim($username)];
        if ($excludeUserId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeUserId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $userData, array $studentData): int
    {
        return Database::transaction(function (PDO $pdo) use ($userData, $studentData) {
            $stmtUser = $pdo->prepare("INSERT INTO users (username, email, password_hash, password_recovery, full_name, role, is_active)
                VALUES (?, ?, ?, ?, ?, 'student', ?)");
            $stmtUser->execute([
                trim((string)$userData['username']),
                !empty($userData['email']) ? trim((string)$userData['email']) : null,
                password_hash((string)$userData['password'], PASSWORD_DEFAULT),
                Crypto::encrypt((string)$userData['password']),
                trim((string)$userData['full_name']),
                (int)($userData['is_active'] ?? 1),
            ]);
            $userId = (int)$pdo->lastInsertId();

            $stmtStudent = $pdo->prepare("INSERT INTO students (user_id, class_id, student_number, nisn, gender)
                VALUES (?, ?, ?, ?, ?)");
            $stmtStudent->execute([
                $userId,
                !empty($studentData['class_id']) ? (int)$studentData['class_id'] : null,
                trim((string)$studentData['student_number']),
                !empty($studentData['nisn']) ? trim((string)$studentData['nisn']) : null,
                !empty($studentData['gender']) ? strtoupper(trim((string)$studentData['gender'])) : null,
            ]);
            return (int)$pdo->lastInsertId();
        });
    }

    public function update(int $studentId, array $userData, array $studentData): bool
    {
        return Database::transaction(function (PDO $pdo) use ($studentId, $userData, $studentData) {
            $student = $this->find($studentId);
            if (!$student) {
                return false;
            }

            $stmtUser = $pdo->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, is_active = ? WHERE id = ?");
            $stmtUser->execute([
                trim((string)$userData['username']),
                !empty($userData['email']) ? trim((string)$userData['email']) : null,
                trim((string)$userData['full_name']),
                (int)($userData['is_active'] ?? 1),
                $student['user_id'],
            ]);

            $stmtStudent = $pdo->prepare("UPDATE students SET class_id = ?, student_number = ?, nisn = ?, gender = ? WHERE id = ?");
            $stmtStudent->execute([
                !empty($studentData['class_id']) ? (int)$studentData['class_id'] : null,
                trim((string)$studentData['student_number']),
                !empty($studentData['nisn']) ? trim((string)$studentData['nisn']) : null,
                !empty($studentData['gender']) ? strtoupper(trim((string)$studentData['gender'])) : null,
                $studentId,
            ]);
            return true;
        });
    }

    public function resetPassword(int $userId, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ?, password_recovery = ? WHERE id = ?");
        return $stmt->execute([$hash, Crypto::encrypt($newPassword), $userId]);
    }

    public function toggleStatus(int $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?");
        return $stmt->execute([$userId]);
    }

    /**
     * @return array<string, int>
     */
    private function tableExists(string $table): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1');
        $stmt->execute([$table]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * @return array<string, int>
     */
    public function dependencyCounts(int $studentId): array
    {
        $counts = [];
        $queries = [
            'exam_sessions' => 'SELECT COUNT(*) FROM exam_sessions WHERE student_id = ?',
            'attendance' => 'SELECT COUNT(*) FROM attendance WHERE student_id = ?',
            'ppdb_acceptance' => 'SELECT COUNT(*) FROM ppdb_registrants WHERE accepted_student_id = ?',
        ];

        foreach ($queries as $key => $sql) {
            if ($key === 'ppdb_acceptance' && !$this->tableExists('ppdb_registrants')) {
                $counts[$key] = 0;
                continue;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$studentId]);
            $counts[$key] = (int)$stmt->fetchColumn();
        }

        return $counts;
    }

    /**
     * @return string[]
     */
    public function dependencyReasons(int $studentId): array
    {
        $counts = $this->dependencyCounts($studentId);
        $reasons = [];
        if (($counts['exam_sessions'] ?? 0) > 0) {
            $reasons[] = $counts['exam_sessions'] . ' sesi ujian';
        }
        if (($counts['attendance'] ?? 0) > 0) {
            $reasons[] = $counts['attendance'] . ' data kehadiran';
        }
        if (($counts['ppdb_acceptance'] ?? 0) > 0) {
            $reasons[] = $counts['ppdb_acceptance'] . ' riwayat penerimaan PPDB';
        }

        return $reasons;
    }

    public function delete(int $studentId): bool
    {
        try {
            return Database::transaction(function (PDO $pdo) use ($studentId): bool {
                $stmt = $pdo->prepare('SELECT id, user_id FROM students WHERE id = ? FOR UPDATE');
                $stmt->execute([$studentId]);
                $student = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$student) {
                    return false;
                }

                $reasons = $this->dependencyReasons($studentId);
                if ($reasons !== []) {
                    throw new \App\Core\HttpException(422, 'Siswa masih memiliki data terkait dan tidak dapat dihapus. Nonaktifkan akun siswa sebagai gantinya agar riwayat tetap aman.');
                }

                $pdo->prepare('DELETE FROM students WHERE id = ?')->execute([$studentId]);
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$student['user_id']]);
                return true;
            });
        } catch (\PDOException $e) {
            throw new \App\Core\HttpException(422, 'Siswa tidak dapat dihapus karena masih direferensikan oleh data lain. Nonaktifkan akun siswa sebagai gantinya agar riwayat tetap aman.');
        }
    }

    public function getPasswordRecovery(int $userId): ?string
    {
        $stmt = $this->db->prepare('SELECT password_recovery FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || $row['password_recovery'] === null) {
            return null;
        }
        return Crypto::decrypt($row['password_recovery']);
    }
}

