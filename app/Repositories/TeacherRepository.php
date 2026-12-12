<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use App\Core\Crypto;
use App\Core\Database;

final class TeacherRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(int $page = 1, int $perPage = 15, ?string $search = null, ?int $isActive = null, ?int $subjectId = null): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $where = ["u.role = 'teacher'"];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR t.employee_number LIKE ? OR u.email LIKE ?)';
            $searchTerm = '%' . trim($search) . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if ($isActive !== null) {
            $where[] = 'u.is_active = ?';
            $params[] = $isActive;
        }

        if ($subjectId !== null && $subjectId > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM teacher_subjects tsf WHERE tsf.teacher_id = t.id AND tsf.subject_id = ?)';
            $params[] = $subjectId;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM teachers t JOIN users u ON u.id = t.user_id {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT t.id, t.user_id, t.employee_number, u.username, u.email, u.full_name, u.is_active, u.last_login_at,
            u.password_recovery,
            (SELECT COUNT(*) FROM questions q
               JOIN subjects s ON s.id = q.subject_id
               JOIN teacher_subjects ts ON ts.subject_id = q.subject_id AND ts.teacher_id = t.id
              WHERE s.is_active = 1) AS questions_count,
            (SELECT GROUP_CONCAT(ts.subject_id ORDER BY ts.subject_id SEPARATOR ',')
               FROM teacher_subjects ts WHERE ts.teacher_id = t.id) AS subject_ids,
            (SELECT GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ', ')
               FROM teacher_subjects ts JOIN subjects s ON s.id = ts.subject_id
              WHERE ts.teacher_id = t.id) AS subject_names
            FROM teachers t
            JOIN users u ON u.id = t.user_id
            {$whereClause}
            ORDER BY u.full_name ASC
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
        $stmt = $this->db->prepare("SELECT t.id, t.user_id, t.employee_number, u.username, u.email, u.full_name, u.is_active, u.last_login_at,
            (SELECT GROUP_CONCAT(ts.subject_id ORDER BY ts.subject_id SEPARATOR ',')
               FROM teacher_subjects ts WHERE ts.teacher_id = t.id) AS subject_ids
            FROM teachers t
            JOIN users u ON u.id = t.user_id
            WHERE t.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Sinkronisasi mapel yang diampu: hapus lalu sisip ulang (id yang valid saja). */
    public function syncSubjects(int $teacherId, array $subjectIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $subjectIds), static fn (int $v): bool => $v > 0)));

        Database::transaction(function (PDO $pdo) use ($teacherId, $ids): void {
            $pdo->prepare('DELETE FROM teacher_subjects WHERE teacher_id = ?')->execute([$teacherId]);
            if ($ids === []) {
                return;
            }
            $in = implode(',', array_fill(0, count($ids), '?'));
            $check = $pdo->prepare("SELECT id FROM subjects WHERE id IN ({$in}) AND is_active = 1");
            $check->execute($ids);
            $valid = array_map('intval', $check->fetchAll(PDO::FETCH_COLUMN));

            $insert = $pdo->prepare('INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)');
            foreach ($valid as $subjectId) {
                $insert->execute([$teacherId, $subjectId]);
            }
        });
    }

    public function findByEmployeeNumber(string $nip, ?int $excludeTeacherId = null): ?array
    {
        $sql = 'SELECT id, user_id, employee_number FROM teachers WHERE employee_number = ?';
        $params = [trim($nip)];
        if ($excludeTeacherId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeTeacherId;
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

    public function create(array $userData, string $employeeNumber): int
    {
        return Database::transaction(function (PDO $pdo) use ($userData, $employeeNumber) {
            $stmtUser = $pdo->prepare("INSERT INTO users (username, email, password_hash, password_recovery, full_name, role, is_active)
                VALUES (?, ?, ?, ?, ?, 'teacher', ?)");
            $stmtUser->execute([
                trim((string)$userData['username']),
                !empty($userData['email']) ? trim((string)$userData['email']) : null,
                password_hash((string)$userData['password'], PASSWORD_DEFAULT),
                Crypto::encrypt((string)$userData['password']),
                trim((string)$userData['full_name']),
                (int)($userData['is_active'] ?? 1),
            ]);
            $userId = (int)$pdo->lastInsertId();

            $stmtTeacher = $pdo->prepare("INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)");
            $stmtTeacher->execute([$userId, trim($employeeNumber)]);
            return (int)$pdo->lastInsertId();
        });
    }

    public function update(int $teacherId, array $userData, string $employeeNumber): bool
    {
        return Database::transaction(function (PDO $pdo) use ($teacherId, $userData, $employeeNumber) {
            $teacher = $this->find($teacherId);
            if (!$teacher) {
                return false;
            }

            $stmtUser = $pdo->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, is_active = ? WHERE id = ?");
            $stmtUser->execute([
                trim((string)$userData['username']),
                !empty($userData['email']) ? trim((string)$userData['email']) : null,
                trim((string)$userData['full_name']),
                (int)($userData['is_active'] ?? 1),
                $teacher['user_id'],
            ]);

            $stmtTeacher = $pdo->prepare("UPDATE teachers SET employee_number = ? WHERE id = ?");
            $stmtTeacher->execute([trim($employeeNumber), $teacherId]);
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

    public function allActive(): array
    {
        return $this->db->query("SELECT t.id, t.employee_number, u.full_name 
            FROM teachers t 
            JOIN users u ON u.id = t.user_id 
            WHERE u.is_active = 1 
            ORDER BY u.full_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, int>
     */
    public function dependencyCounts(int $teacherId, int $userId): array
    {
        $checks = [
            'questions' => ['SELECT COUNT(*) FROM questions WHERE created_by = ?', [$userId]],
            'exams' => ['SELECT COUNT(*) FROM exams WHERE created_by = ?', [$userId]],
            'exam_tokens' => ['SELECT COUNT(*) FROM exam_tokens WHERE created_by = ?', [$userId]],
            'homeroom_classes' => ['SELECT COUNT(*) FROM classes WHERE homeroom_teacher_id = ?', [$teacherId]],
            'teacher_subjects' => ['SELECT COUNT(*) FROM teacher_subjects WHERE teacher_id = ?', [$teacherId]],
        ];

        $counts = [];
        foreach ($checks as $key => [$sql, $params]) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $counts[$key] = (int)$stmt->fetchColumn();
        }

        return $counts;
    }

    /**
     * @return string[]
     */
    public function dependencyReasons(int $teacherId, int $userId): array
    {
        $counts = $this->dependencyCounts($teacherId, $userId);
        $reasons = [];
        if (($counts['questions'] ?? 0) > 0) {
            $reasons[] = $counts['questions'] . ' butir bank soal';
        }
        if (($counts['exams'] ?? 0) > 0) {
            $reasons[] = $counts['exams'] . ' jadwal ujian';
        }
        if (($counts['exam_tokens'] ?? 0) > 0) {
            $reasons[] = $counts['exam_tokens'] . ' token ujian';
        }
        if (($counts['homeroom_classes'] ?? 0) > 0) {
            $reasons[] = 'wali kelas di ' . $counts['homeroom_classes'] . ' kelas';
        }
        if (($counts['teacher_subjects'] ?? 0) > 0) {
            $reasons[] = $counts['teacher_subjects'] . ' penugasan mata pelajaran';
        }

        return $reasons;
    }

    public function delete(int $teacherId): bool
    {
        try {
            return Database::transaction(function (PDO $pdo) use ($teacherId): bool {
                $stmt = $pdo->prepare('SELECT id, user_id FROM teachers WHERE id = ? FOR UPDATE');
                $stmt->execute([$teacherId]);
                $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$teacher) {
                    return false;
                }

                $userId = (int)$teacher['user_id'];
                $reasons = $this->dependencyReasons($teacherId, $userId);
                if ($reasons !== []) {
                    throw new \App\Core\HttpException(422, 'Guru masih memiliki data terkait dan tidak dapat dihapus. Nonaktifkan akun guru sebagai gantinya agar riwayat tetap aman.');
                }

                $pdo->prepare('DELETE FROM teachers WHERE id = ?')->execute([$teacherId]);
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);

                return true;
            });
        } catch (\PDOException $e) {
            throw new \App\Core\HttpException(422, 'Guru tidak dapat dihapus karena masih direferensikan oleh data lain. Nonaktifkan akun guru sebagai gantinya agar riwayat tetap aman.');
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

