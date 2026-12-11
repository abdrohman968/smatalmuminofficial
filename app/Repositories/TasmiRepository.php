<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Data modul Tasmi': setoran hafalan dan jadwal/ujian tasmi'.
 *
 * Repository ini sengaja tidak menyimpan aturan otorisasi; controller yang
 * memutuskan siapa boleh melihat/mengubah, lalu memakai filter di sini.
 */
final class TasmiRepository
{
    public function __construct(private PDO $db) {}

    // ---------------------------------------------------------------------
    // Pilihan form
    // ---------------------------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public function activeStudents(?string $search = null, int $limit = 3000): array
    {
        $where = ["u.role = 'student'", 'u.is_active = 1'];
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $where[] = '(u.full_name LIKE ? OR s.student_number LIKE ? OR s.nisn LIKE ?)';
            array_push($params, $term, $term, $term);
        }

        $limit = max(1, min($limit, 5000));
        $sql = "SELECT s.id, s.student_number, s.class_id, u.full_name, c.name AS class_name
                FROM students s
                JOIN users u ON u.id = s.user_id
                LEFT JOIN classes c ON c.id = s.class_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.name ASC, u.full_name ASC
                LIMIT {$limit}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Siswa aktif yang belum memiliki pendaftaran pada sebuah jadwal ujian.
     * Bila jadwal punya kelas, daftar dibatasi ke kelas itu; bila tidak,
     * dipakai $classIds (null = semua kelas).
     *
     * @param array<int,int>|null $classIds
     * @return array{total:int, data:array<int, array<string, mixed>>}
     */
    public function unregisteredStudentsForSchedule(
        int $scheduleId,
        ?int $scheduleClassId,
        ?array $classIds,
        string $search = '',
        int $limit = 100
    ): array {
        $where = ["u.role = 'student'", 'u.is_active = 1', 'r.id IS NULL'];
        $params = [$scheduleId];

        if ($scheduleClassId !== null) {
            $where[] = 's.class_id = ?';
            $params[] = $scheduleClassId;
        } elseif ($classIds !== null) {
            $ids = array_values(array_filter(array_map('intval', $classIds)));
            if ($ids === []) {
                return ['total' => 0, 'data' => []];
            }
            $where[] = 's.class_id IN (' . implode(',', $ids) . ')';
        }

        $search = trim($search);
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(u.full_name LIKE ? OR s.student_number LIKE ? OR s.nisn LIKE ?)';
            array_push($params, $term, $term, $term);
        }

        $from = "FROM students s
                 JOIN users u ON u.id = s.user_id
                 LEFT JOIN classes c ON c.id = s.class_id
                 LEFT JOIN tasmi_registrations r ON r.schedule_id = ? AND r.student_id = s.id
                 WHERE " . implode(' AND ', $where);

        $countStmt = $this->db->prepare('SELECT COUNT(*) ' . $from);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $limit = max(1, min($limit, 500));
        $stmt = $this->db->prepare(
            'SELECT s.id, s.student_number, s.nisn, s.class_id, u.full_name, c.name AS class_name '
            . $from
            . ' ORDER BY c.name ASC, u.full_name ASC LIMIT ' . $limit
        );
        $stmt->execute($params);

        return ['total' => $total, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    /** @return array<int, array<string, mixed>> */
    public function classes(): array
    {
        return $this->db->query(
            'SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function teachers(): array
    {
        return $this->db->query(
            'SELECT t.id, u.full_name
             FROM teachers t
             JOIN users u ON u.id = t.user_id
             WHERE u.is_active = 1
             ORDER BY u.full_name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findStudent(int $studentId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT s.id, s.user_id, s.student_number, s.class_id, u.full_name, u.is_active, c.name AS class_name
             FROM students s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = s.class_id
             WHERE s.id = ?
             LIMIT 1"
        );
        $stmt->execute([$studentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findStudentByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.id, s.user_id, s.student_number, s.class_id, u.full_name, c.name AS class_name
             FROM students s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = s.class_id
             WHERE s.user_id = ?
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findTeacherIdByUserId(int $userId): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM teachers WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int)$id;
    }

    public function classExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM classes WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);

        return (bool)$stmt->fetchColumn();
    }

    /** @return array<int, int> */
    public function homeroomClassIds(int $teacherId): array
    {
        $stmt = $this->db->prepare('SELECT id FROM classes WHERE homeroom_teacher_id = ? ORDER BY id');
        $stmt->execute([$teacherId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function teacherExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM teachers WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);

        return (bool)$stmt->fetchColumn();
    }

    // ---------------------------------------------------------------------
    // Setoran
    // ---------------------------------------------------------------------

    /**
     * @param array{search?:string, class_id?:int|null, status?:string, type?:string, schedule_id?:int|null, from?:string, to?:string, student_id?:int|null} $filters
     * @return array{data:array<int, array<string, mixed>>, total:int, page:int, per_page:int, total_pages:int}
     */
    public function paginateRecords(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $page = max(1, $page);
        $perPage = max(1, min($perPage, 100));
        $offset = ($page - 1) * $perPage;

        [$where, $params] = $this->recordWhere($filters);
        $whereClause = 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM tasmi_records r
             JOIN students s ON s.id = r.student_id
             JOIN users u ON u.id = s.user_id
             {$whereClause}"
        );
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT r.*, u.full_name AS student_name, s.student_number, s.class_id,
                       c.name AS class_name, tu.full_name AS teacher_name,
                       vu.full_name AS verifier_name, sc.title AS schedule_title
                FROM tasmi_records r
                JOIN students s ON s.id = r.student_id
                JOIN users u ON u.id = s.user_id
                LEFT JOIN classes c ON c.id = s.class_id
                LEFT JOIN teachers t ON t.id = r.teacher_id
                LEFT JOIN users tu ON tu.id = t.user_id
                LEFT JOIN users vu ON vu.id = r.verified_by
                LEFT JOIN tasmi_schedules sc ON sc.id = r.schedule_id
                {$whereClause}
                ORDER BY (r.status = 'pending') DESC, r.submitted_at DESC, r.id DESC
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

    public function findRecord(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, u.full_name AS student_name, s.student_number, s.class_id,
                    c.name AS class_name, s.user_id AS student_user_id,
                    t.user_id AS teacher_user_id, tu.full_name AS teacher_name,
                    vu.full_name AS verifier_name, sc.title AS schedule_title
             FROM tasmi_records r
             JOIN students s ON s.id = r.student_id
             JOIN users u ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = s.class_id
             LEFT JOIN teachers t ON t.id = r.teacher_id
             LEFT JOIN users tu ON tu.id = t.user_id
             LEFT JOIN users vu ON vu.id = r.verified_by
             LEFT JOIN tasmi_schedules sc ON sc.id = r.schedule_id
             WHERE r.id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @param array<string, mixed> $data */
    public function createRecord(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO tasmi_records
                (student_id, schedule_id, teacher_id, created_by, source, type,
                 surah_number, surah_name, ayah_start, ayah_end, juz,
                 score, predicate, notes, verification_note, status, submitted_at, verified_by, verified_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int)$data['student_id'],
            !empty($data['schedule_id']) ? (int)$data['schedule_id'] : null,
            !empty($data['teacher_id']) ? (int)$data['teacher_id'] : null,
            !empty($data['created_by']) ? (int)$data['created_by'] : null,
            (string)($data['source'] ?? 'guru'),
            (string)($data['type'] ?? 'setoran'),
            (int)$data['surah_number'],
            (string)$data['surah_name'],
            (int)$data['ayah_start'],
            (int)$data['ayah_end'],
            (int)$data['juz'],
            $data['score'] !== null && $data['score'] !== '' ? (float)$data['score'] : null,
            $data['predicate'] ?? null,
            $data['notes'] ?? null,
            $data['verification_note'] ?? null,
            (string)($data['status'] ?? 'pending'),
            (string)$data['submitted_at'],
            !empty($data['verified_by']) ? (int)$data['verified_by'] : null,
            $data['verified_at'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function updateRecordVerification(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tasmi_records
             SET status = ?, score = ?, predicate = ?, notes = ?, verification_note = ?,
                 teacher_id = COALESCE(?, teacher_id), verified_by = ?, verified_at = NOW()
             WHERE id = ?'
        );

        return $stmt->execute([
            (string)$data['status'],
            $data['score'] !== null && $data['score'] !== '' ? (float)$data['score'] : null,
            $data['predicate'] ?? null,
            $data['notes'] ?? null,
            $data['verification_note'] ?? null,
            !empty($data['teacher_id']) ? (int)$data['teacher_id'] : null,
            (int)$data['verified_by'],
            $id,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function updateRecord(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tasmi_records
             SET student_id = ?, schedule_id = ?, teacher_id = COALESCE(?, teacher_id),
                 type = ?, surah_number = ?, surah_name = ?, ayah_start = ?, ayah_end = ?, juz = ?,
                 score = ?, predicate = ?, notes = ?, submitted_at = ?
             WHERE id = ?'
        );

        return $stmt->execute([
            (int)$data['student_id'],
            !empty($data['schedule_id']) ? (int)$data['schedule_id'] : null,
            !empty($data['teacher_id']) ? (int)$data['teacher_id'] : null,
            (string)$data['type'],
            (int)$data['surah_number'],
            (string)$data['surah_name'],
            (int)$data['ayah_start'],
            (int)$data['ayah_end'],
            (int)$data['juz'],
            $data['score'] !== null && $data['score'] !== '' ? (float)$data['score'] : null,
            $data['predicate'] ?? null,
            $data['notes'] ?? null,
            (string)$data['submitted_at'],
            $id,
        ]);
    }

    public function deleteRecord(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tasmi_records WHERE id = ?');

        return $stmt->execute([$id]);
    }

    /** @return array{verified:int, pending:int, rejected:int, juz_count:int, last_verified:?string} */
    public function summaryForStudent(int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) AS verified,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
                COUNT(DISTINCT CASE WHEN status = 'verified' THEN juz END) AS juz_count,
                MAX(CASE WHEN status = 'verified' THEN submitted_at END) AS last_verified
             FROM tasmi_records WHERE student_id = ?"
        );
        $stmt->execute([$studentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'verified' => (int)($row['verified'] ?? 0),
            'pending' => (int)($row['pending'] ?? 0),
            'rejected' => (int)($row['rejected'] ?? 0),
            'juz_count' => (int)($row['juz_count'] ?? 0),
            'last_verified' => $row['last_verified'] ?? null,
        ];
    }

    /**
     * Jumlah setoran berstatus pending (menunggu verifikasi), opsional
     * dibatasi ke kelas tertentu agar cocok dengan lingkup guru.
     *
     * @param array<int,int>|null $classIds
     */
    public function pendingCount(?array $classIds = null): int
    {
        $where = ["r.status = 'pending'"];
        if ($classIds !== null) {
            $ids = array_values(array_filter(array_map('intval', $classIds)));
            if ($ids === []) {
                return 0;
            }
            $where[] = 's.class_id IN (' . implode(',', $ids) . ')';
        }

        $stmt = $this->db->query(
            'SELECT COUNT(*) FROM tasmi_records r
             JOIN students s ON s.id = r.student_id
             WHERE ' . implode(' AND ', $where)
        );

        return (int)$stmt->fetchColumn();
    }

    /**
     * Jumlah setoran terverifikasi per juz (1-30) untuk siswa.
     *
     * @return array<int, int>
     */
    public function juzProgressForStudent(int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT juz, COUNT(*) AS total
             FROM tasmi_records
             WHERE student_id = ? AND status = 'verified'
             GROUP BY juz"
        );
        $stmt->execute([$studentId]);

        $progress = array_fill(1, 30, 0);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $juz = (int)$row['juz'];
            if ($juz >= 1 && $juz <= 30) {
                $progress[$juz] = (int)$row['total'];
            }
        }

        return $progress;
    }

    /** @return array<int, array<string, mixed>> */
    public function recentForStudent(int $studentId, int $limit = 20): array
    {
        $limit = max(1, min($limit, 100));
        $stmt = $this->db->prepare(
            "SELECT r.*, tu.full_name AS teacher_name, vu.full_name AS verifier_name,
                    sc.title AS schedule_title
             FROM tasmi_records r
             LEFT JOIN teachers t ON t.id = r.teacher_id
             LEFT JOIN users tu ON tu.id = t.user_id
             LEFT JOIN users vu ON vu.id = r.verified_by
             LEFT JOIN tasmi_schedules sc ON sc.id = r.schedule_id
             WHERE r.student_id = ?
             ORDER BY r.submitted_at DESC, r.id DESC
             LIMIT {$limit}"
        );
        $stmt->execute([$studentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array{verified:int, students:int, juz:int, surah:int} */
    public function publicStats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS verified,
                    COUNT(DISTINCT student_id) AS students,
                    COUNT(DISTINCT juz) AS juz,
                    COUNT(DISTINCT surah_number) AS surah
             FROM tasmi_records WHERE status = 'verified'"
        )->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'verified' => (int)($row['verified'] ?? 0),
            'students' => (int)($row['students'] ?? 0),
            'juz' => (int)($row['juz'] ?? 0),
            'surah' => (int)($row['surah'] ?? 0),
        ];
    }

    // ---------------------------------------------------------------------
    // Jadwal / ujian tasmi'
    // ---------------------------------------------------------------------

    /**
     * @param array{status?:string, type?:string, search?:string} $filters
     * @return array{data:array<int, array<string, mixed>>, total:int, page:int, per_page:int, total_pages:int}
     */
    public function paginateSchedules(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $page = max(1, $page);
        $perPage = max(1, min($perPage, 100));
        $offset = ($page - 1) * $perPage;

        $where = ['1 = 1'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'sc.status = ?';
            $params[] = (string)$filters['status'];
        }
        if (!empty($filters['type'])) {
            $where[] = 'sc.type = ?';
            $params[] = (string)$filters['type'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(sc.title LIKE ? OR sc.location LIKE ?)';
            $term = '%' . trim((string)$filters['search']) . '%';
            array_push($params, $term, $term);
        }
        $whereClause = 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM tasmi_schedules sc {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT sc.*, c.name AS class_name, tu.full_name AS examiner_name,
                       (SELECT COUNT(*) FROM tasmi_schedule_evaluators e WHERE e.schedule_id = sc.id) AS evaluator_count,
                       (SELECT GROUP_CONCAT(u2.full_name ORDER BY u2.full_name SEPARATOR ', ')
                          FROM tasmi_schedule_evaluators e2
                          JOIN teachers t2 ON t2.id = e2.teacher_id
                          JOIN users u2 ON u2.id = t2.user_id
                         WHERE e2.schedule_id = sc.id) AS evaluator_names,
                       (SELECT COUNT(*) FROM tasmi_records r WHERE r.schedule_id = sc.id) AS records_count
                FROM tasmi_schedules sc
                LEFT JOIN classes c ON c.id = sc.class_id
                LEFT JOIN teachers t ON t.id = sc.examiner_teacher_id
                LEFT JOIN users tu ON tu.id = t.user_id
                {$whereClause}
                ORDER BY sc.scheduled_at DESC, sc.id DESC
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

    public function findSchedule(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT sc.*, c.name AS class_name, tu.full_name AS examiner_name
             FROM tasmi_schedules sc
             LEFT JOIN classes c ON c.id = sc.class_id
             LEFT JOIN teachers t ON t.id = sc.examiner_teacher_id
             LEFT JOIN users tu ON tu.id = t.user_id
             WHERE sc.id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @param array<string, mixed> $data */
    public function createSchedule(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tasmi_schedules
                (title, type, scheduled_at, location, class_id, examiner_teacher_id, is_public, status, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (string)$data['title'],
            (string)($data['type'] ?? 'tasmi'),
            (string)$data['scheduled_at'],
            $data['location'] ?? null,
            !empty($data['class_id']) ? (int)$data['class_id'] : null,
            !empty($data['examiner_teacher_id']) ? (int)$data['examiner_teacher_id'] : null,
            (int)($data['is_public'] ?? 0),
            (string)($data['status'] ?? 'draft'),
            $data['notes'] ?? null,
            !empty($data['created_by']) ? (int)$data['created_by'] : null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function updateSchedule(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tasmi_schedules
             SET title = ?, type = ?, scheduled_at = ?, location = ?, class_id = ?,
                 examiner_teacher_id = ?, is_public = ?, status = ?, notes = ?
             WHERE id = ?'
        );

        return $stmt->execute([
            (string)$data['title'],
            (string)($data['type'] ?? 'tasmi'),
            (string)$data['scheduled_at'],
            $data['location'] ?? null,
            !empty($data['class_id']) ? (int)$data['class_id'] : null,
            !empty($data['examiner_teacher_id']) ? (int)$data['examiner_teacher_id'] : null,
            (int)($data['is_public'] ?? 0),
            (string)($data['status'] ?? 'draft'),
            $data['notes'] ?? null,
            $id,
        ]);
    }

    public function deleteSchedule(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tasmi_schedules WHERE id = ?');

        return $stmt->execute([$id]);
    }

    /** @return array<int, array<string, mixed>> */
    public function publicSchedules(int $limit = 6): array
    {
        $limit = max(1, min($limit, 24));
        $stmt = $this->db->prepare(
            "SELECT sc.*, c.name AS class_name, tu.full_name AS examiner_name,
                    (SELECT GROUP_CONCAT(u2.full_name ORDER BY u2.full_name SEPARATOR ', ')
                       FROM tasmi_schedule_evaluators e2
                       JOIN teachers t2 ON t2.id = e2.teacher_id
                       JOIN users u2 ON u2.id = t2.user_id
                      WHERE e2.schedule_id = sc.id) AS evaluator_names
             FROM tasmi_schedules sc
             LEFT JOIN classes c ON c.id = sc.class_id
             LEFT JOIN teachers t ON t.id = sc.examiner_teacher_id
             LEFT JOIN users tu ON tu.id = t.user_id
             WHERE sc.is_public = 1
               AND sc.status = 'published'
               AND sc.scheduled_at >= NOW()
             ORDER BY sc.scheduled_at ASC
             LIMIT {$limit}"
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Jadwal tasmi/ujian terbit yang belum lewat untuk kelas siswa (termasuk
     * jadwal umum tanpa kelas). Dipakai pada dashboard siswa.
     *
     * @return array<int, array<string, mixed>>
     */
    public function upcomingForStudent(?int $classId, int $limit = 5, ?string $type = null): array
    {
        $limit = max(1, min($limit, 20));
        $where = "sc.status = 'published' AND sc.scheduled_at >= NOW()";
        $params = [];
        if ($type !== null && $type !== '') {
            $where .= ' AND sc.type = ?';
            $params[] = $type;
        }
        if ($classId !== null && $classId > 0) {
            $where .= ' AND (sc.class_id IS NULL OR sc.class_id = ?)';
            $params[] = $classId;
        } else {
            $where .= ' AND sc.class_id IS NULL';
        }

        $stmt = $this->db->prepare(
            "SELECT sc.*, c.name AS class_name, tu.full_name AS examiner_name
             FROM tasmi_schedules sc
             LEFT JOIN classes c ON c.id = sc.class_id
             LEFT JOIN teachers t ON t.id = sc.examiner_teacher_id
             LEFT JOIN users tu ON tu.id = t.user_id
             WHERE {$where}
             ORDER BY sc.scheduled_at ASC
             LIMIT {$limit}"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ---------------------------------------------------------------------
    // Ujian Tasmi': hari pelaksanaan (slot berkuota) & pendaftaran siswa
    // ---------------------------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public function examSlots(int $scheduleId): array
    {
        $stmt = $this->db->prepare(
            'SELECT sc.*,
                    (SELECT COUNT(*) FROM tasmi_registrations r
                     WHERE r.slot_id = sc.id AND r.attendance NOT IN (\'absent\', \'cancelled\')) AS registered,
                    (SELECT COUNT(*) FROM tasmi_registrations r2 WHERE r2.slot_id = sc.id) AS total_registrations
             FROM tasmi_exam_slots sc
             WHERE sc.schedule_id = ?
             ORDER BY sc.scheduled_at ASC'
        );
        $stmt->execute([$scheduleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findSlot(int $slotId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM tasmi_exam_slots WHERE id = ? LIMIT 1');
        $stmt->execute([$slotId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @param array{scheduled_at:string, quota:int, location:?string} $data */
    public function createSlot(int $scheduleId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tasmi_exam_slots (schedule_id, scheduled_at, quota, location) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $scheduleId,
            (string)$data['scheduled_at'],
            max(0, (int)$data['quota']),
            $data['location'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function deleteSlot(int $slotId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tasmi_exam_slots WHERE id = ?');

        return $stmt->execute([$slotId]);
    }

    public function slotRegistrationCount(int $slotId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tasmi_registrations WHERE slot_id = ?');
        $stmt->execute([$slotId]);

        return (int)$stmt->fetchColumn();
    }

    /** @return array<int, int> */
    public function slotRegistrantUserIds(int $slotId): array
    {
        $stmt = $this->db->prepare(
            'SELECT DISTINCT s.user_id
             FROM tasmi_registrations r
             JOIN students s ON s.id = r.student_id
             WHERE r.slot_id = ?'
        );
        $stmt->execute([$slotId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Guru penilai pada sebuah jadwal beserta pemakaian kuotanya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function scheduleEvaluators(int $scheduleId): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.*, u.full_name AS teacher_name,
                    (SELECT COUNT(*) FROM tasmi_registrations r
                     WHERE r.evaluator_id = e.id
                       AND r.attendance NOT IN ('absent', 'cancelled')) AS registered,
                    (SELECT COUNT(*) FROM tasmi_registrations r2 WHERE r2.evaluator_id = e.id) AS total_registrations
             FROM tasmi_schedule_evaluators e
             JOIN teachers t ON t.id = e.teacher_id
             JOIN users u ON u.id = t.user_id
             WHERE e.schedule_id = ?
             ORDER BY u.full_name ASC, e.id ASC"
        );
        $stmt->execute([$scheduleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findEvaluator(int $evaluatorId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT e.*, u.full_name AS teacher_name
             FROM tasmi_schedule_evaluators e
             JOIN teachers t ON t.id = e.teacher_id
             JOIN users u ON u.id = t.user_id
             WHERE e.id = ?
             LIMIT 1'
        );
        $stmt->execute([$evaluatorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function createOrUpdateEvaluator(int $scheduleId, int $teacherId, int $quota): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tasmi_schedule_evaluators (schedule_id, teacher_id, quota)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quota = VALUES(quota), updated_at = NOW(), id = LAST_INSERT_ID(id)'
        );
        $stmt->execute([$scheduleId, $teacherId, max(0, $quota)]);

        return (int)$this->db->lastInsertId();
    }

    public function updateEvaluatorQuota(int $evaluatorId, int $quota): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tasmi_schedule_evaluators SET quota = ?, updated_at = NOW() WHERE id = ?'
        );

        return $stmt->execute([max(0, $quota), $evaluatorId]);
    }

    public function deleteEvaluator(int $evaluatorId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tasmi_schedule_evaluators WHERE id = ?');

        return $stmt->execute([$evaluatorId]);
    }

    public function evaluatorRegistrationCount(int $evaluatorId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tasmi_registrations WHERE evaluator_id = ?');
        $stmt->execute([$evaluatorId]);

        return (int)$stmt->fetchColumn();
    }

    /** @return array<int, int> */
    public function evaluatorRegistrantUserIds(int $evaluatorId): array
    {
        $stmt = $this->db->prepare(
            'SELECT DISTINCT s.user_id
             FROM tasmi_registrations r
             JOIN students s ON s.id = r.student_id
             WHERE r.evaluator_id = ?'
        );
        $stmt->execute([$evaluatorId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function deleteRegistrationsForEvaluator(int $evaluatorId): int
    {
        $stmt = $this->db->prepare('DELETE FROM tasmi_registrations WHERE evaluator_id = ?');
        $stmt->execute([$evaluatorId]);

        return $stmt->rowCount();
    }

    /**
     * Peserta ujian pada sebuah jadwal, dengan filter opsional:
     * q (nama/NISN/no. induk), attendance, graded ('1' sudah dinilai, '0' belum).
     *
     * @param array{q?:string, attendance?:string, graded?:string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function registrationsForSchedule(int $scheduleId, array $filters = []): array
    {
        $where = ['r.schedule_id = ?'];
        $params = [$scheduleId];

        $search = trim((string)($filters['q'] ?? ''));
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(u.full_name LIKE ? OR s.student_number LIKE ? OR s.nisn LIKE ?)';
            array_push($params, $term, $term, $term);
        }

        $attendance = (string)($filters['attendance'] ?? '');
        if (in_array($attendance, ['pending', 'present', 'absent', 'cancelled'], true)) {
            $where[] = 'r.attendance = ?';
            $params[] = $attendance;
        }

        $graded = (string)($filters['graded'] ?? '');
        if ($graded === '1') {
            $where[] = "r.status = 'graded'";
        } elseif ($graded === '0') {
            $where[] = "r.status <> 'graded'";
        }

        $stmt = $this->db->prepare(
            "SELECT r.*, s.student_number, u.full_name AS student_name, c.name AS class_name,
                    sc.scheduled_at AS slot_at, sc.location AS slot_location, sc.quota AS slot_quota,
                    gu.full_name AS grader_name, eu.full_name AS evaluator_name
             FROM tasmi_registrations r
             JOIN students s ON s.id = r.student_id
             JOIN users u ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = s.class_id
             LEFT JOIN tasmi_exam_slots sc ON sc.id = r.slot_id
             LEFT JOIN users gu ON gu.id = r.graded_by
             LEFT JOIN tasmi_schedule_evaluators ev ON ev.id = r.evaluator_id
             LEFT JOIN teachers et ON et.id = ev.teacher_id
             LEFT JOIN users eu ON eu.id = et.user_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY sc.scheduled_at ASC, u.full_name ASC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrationCountForSchedule(int $scheduleId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tasmi_registrations WHERE schedule_id = ?');
        $stmt->execute([$scheduleId]);

        return (int)$stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function registrationsForStudent(int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, sc.scheduled_at AS slot_at, sc.location AS slot_location,
                    sch.title AS schedule_title, eu.full_name AS evaluator_name
             FROM tasmi_registrations r
             JOIN tasmi_exam_slots sc ON sc.id = r.slot_id
             JOIN tasmi_schedules sch ON sch.id = r.schedule_id
             LEFT JOIN tasmi_schedule_evaluators ev ON ev.id = r.evaluator_id
             LEFT JOIN teachers et ON et.id = ev.teacher_id
             LEFT JOIN users eu ON eu.id = et.user_id
             WHERE r.student_id = ?
             ORDER BY sc.scheduled_at DESC, r.id DESC"
        );
        $stmt->execute([$studentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findRegistration(int $scheduleId, int $studentId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM tasmi_registrations WHERE schedule_id = ? AND student_id = ? LIMIT 1'
        );
        $stmt->execute([$scheduleId, $studentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findRegistrationById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, u.full_name AS student_name, s.student_number, s.class_id, s.user_id AS student_user_id, c.name AS class_name,
                    sc.scheduled_at AS slot_at, sc.location AS slot_location, sch.title AS schedule_title,
                    gu.full_name AS grader_name, eu.full_name AS evaluator_name, eu.id AS evaluator_user_id
             FROM tasmi_registrations r
             JOIN students s ON s.id = r.student_id
             JOIN users u ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = s.class_id
             LEFT JOIN tasmi_exam_slots sc ON sc.id = r.slot_id
             JOIN tasmi_schedules sch ON sch.id = r.schedule_id
             LEFT JOIN users gu ON gu.id = r.graded_by
             LEFT JOIN tasmi_schedule_evaluators ev ON ev.id = r.evaluator_id
             LEFT JOIN teachers et ON et.id = ev.teacher_id
             LEFT JOIN users eu ON eu.id = et.user_id
             WHERE r.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Jadwal ujian Tasmi' terbit yang punya hari pelaksanaan mendatang, untuk
     * kelas siswa (termasuk jadwal umum tanpa kelas).
     *
     * @return array<int, array<string, mixed>>
     */
    public function examSchedulesForStudent(?int $classId, int $limit = 10): array
    {
        $limit = max(1, min($limit, 30));
        $where = "sch.type = 'ujian' AND sch.status = 'published'";
        $params = [];
        if ($classId !== null && $classId > 0) {
            $where .= ' AND (sch.class_id IS NULL OR sch.class_id = ?)';
            $params[] = $classId;
        } else {
            $where .= ' AND sch.class_id IS NULL';
        }

        $stmt = $this->db->prepare(
            "SELECT sch.*, c.name AS class_name, tu.full_name AS examiner_name,
                    (SELECT GROUP_CONCAT(u2.full_name ORDER BY u2.full_name SEPARATOR ', ')
                       FROM tasmi_schedule_evaluators e2
                       JOIN teachers t2 ON t2.id = e2.teacher_id
                       JOIN users u2 ON u2.id = t2.user_id
                      WHERE e2.schedule_id = sch.id) AS evaluator_names
             FROM tasmi_schedules sch
             LEFT JOIN classes c ON c.id = sch.class_id
             LEFT JOIN teachers t ON t.id = sch.examiner_teacher_id
             LEFT JOIN users tu ON tu.id = t.user_id
             WHERE {$where}
             ORDER BY sch.scheduled_at ASC
             LIMIT {$limit}"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Daftarkan siswa pada satu hari ujian dengan pemeriksaan kuota atomik.
     * Bila jadwal punya guru penilai, siswa wajib memilih satu dan kuotanya
     * ikut diperiksa. Melempar RuntimeException dengan pesan ramah bila tidak
     * memenuhi syarat.
     *
     * @param array{schedule_id:int, slot_id:int, student_id:int, juz:int, evaluator_id?:int} $data
     */
    public function registerStudent(array $data): int
    {
        $scheduleId = (int)$data['schedule_id'];
        $slotId = (int)$data['slot_id'];
        $studentId = (int)$data['student_id'];
        $juz = (int)$data['juz'];
        $evaluatorId = (int)($data['evaluator_id'] ?? 0);

        $this->db->beginTransaction();
        try {
            if ($slotId <= 0) {
                // Jadwal terbit tanpa hari khusus: pakai tanggal jadwal sebagai hari default.
                $schStmt = $this->db->prepare('SELECT * FROM tasmi_schedules WHERE id = ? FOR UPDATE');
                $schStmt->execute([$scheduleId]);
                $schedule = $schStmt->fetch(PDO::FETCH_ASSOC);
                if (!$schedule) {
                    throw new \RuntimeException('Jadwal ujian tidak ditemukan.');
                }
                $find = $this->db->prepare(
                    'SELECT id FROM tasmi_exam_slots WHERE schedule_id = ? AND scheduled_at = ? ORDER BY id ASC LIMIT 1'
                );
                $find->execute([$scheduleId, (string)$schedule['scheduled_at']]);
                $existingSlot = $find->fetchColumn();
                if ($existingSlot) {
                    $slotId = (int)$existingSlot;
                } else {
                    $ins = $this->db->prepare(
                        'INSERT INTO tasmi_exam_slots (schedule_id, scheduled_at, quota, location) VALUES (?, ?, 0, ?)'
                    );
                    $ins->execute([$scheduleId, (string)$schedule['scheduled_at'], $schedule['location'] ?? null]);
                    $slotId = (int)$this->db->lastInsertId();
                }
            }

            $slotStmt = $this->db->prepare(
                'SELECT * FROM tasmi_exam_slots WHERE id = ? AND schedule_id = ? FOR UPDATE'
            );
            $slotStmt->execute([$slotId, $scheduleId]);
            $slot = $slotStmt->fetch(PDO::FETCH_ASSOC);
            if (!$slot) {
                throw new \RuntimeException('Hari ujian tidak ditemukan pada jadwal ini.');
            }
            if (strtotime((string)$slot['scheduled_at']) < time()) {
                throw new \RuntimeException('Hari ujian yang dipilih sudah lewat.');
            }

            $existing = $this->db->prepare(
                'SELECT id FROM tasmi_registrations WHERE schedule_id = ? AND student_id = ? LIMIT 1'
            );
            $existing->execute([$scheduleId, $studentId]);
            if ($existing->fetchColumn()) {
                throw new \RuntimeException('Anda sudah terdaftar pada jadwal ujian ini.');
            }

            $countStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM tasmi_registrations
                 WHERE slot_id = ? AND attendance NOT IN ('absent', 'cancelled')"
            );
            $countStmt->execute([$slotId]);
            $count = (int)$countStmt->fetchColumn();
            $quota = (int)$slot['quota'];
            if ($quota > 0 && $count >= $quota) {
                throw new \RuntimeException('Kuota hari yang dipilih sudah penuh. Silakan pilih hari lain.');
            }

            $evaluatorRow = null;
            if ($evaluatorId > 0) {
                $evalStmt = $this->db->prepare(
                    'SELECT * FROM tasmi_schedule_evaluators WHERE id = ? AND schedule_id = ? FOR UPDATE'
                );
                $evalStmt->execute([$evaluatorId, $scheduleId]);
                $evaluatorRow = $evalStmt->fetch(PDO::FETCH_ASSOC);
                if (!$evaluatorRow) {
                    throw new \RuntimeException('Guru penilai yang dipilih tidak terdaftar pada jadwal ini.');
                }
            } else {
                $hasEval = $this->db->prepare(
                    'SELECT COUNT(*) FROM tasmi_schedule_evaluators WHERE schedule_id = ?'
                );
                $hasEval->execute([$scheduleId]);
                if ((int)$hasEval->fetchColumn() > 0) {
                    throw new \RuntimeException('Pilih guru penilai terlebih dahulu.');
                }
            }

            if ($evaluatorRow !== null) {
                $evalCountStmt = $this->db->prepare(
                    "SELECT COUNT(*) FROM tasmi_registrations
                     WHERE evaluator_id = ? AND attendance NOT IN ('absent', 'cancelled')"
                );
                $evalCountStmt->execute([$evaluatorId]);
                $evalCount = (int)$evalCountStmt->fetchColumn();
                $evalQuota = (int)$evaluatorRow['quota'];
                if ($evalQuota > 0 && $evalCount >= $evalQuota) {
                    throw new \RuntimeException('Kuota guru penilai yang dipilih sudah penuh. Silakan pilih guru penilai lain.');
                }
            }

            $ins = $this->db->prepare(
                "INSERT INTO tasmi_registrations (schedule_id, slot_id, evaluator_id, student_id, juz, status)
                 VALUES (?, ?, ?, ?, ?, 'registered')"
            );
            $ins->execute([
                $scheduleId,
                $slotId,
                $evaluatorRow !== null ? $evaluatorId : null,
                $studentId,
                $juz,
            ]);
            $id = (int)$this->db->lastInsertId();

            $this->db->commit();

            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancelRegistration(int $id, int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM tasmi_registrations WHERE id = ? AND student_id = ? AND status = 'registered'"
        );
        $stmt->execute([$id, $studentId]);

        return $stmt->rowCount() > 0;
    }

    public function markAttendance(int $id, string $attendance): bool
    {
        if (!in_array($attendance, ['pending', 'present', 'absent', 'cancelled'], true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE tasmi_registrations SET attendance = ?, updated_at = NOW() WHERE id = ?'
        );

        return $stmt->execute([$attendance, $id]);
    }

    /**
     * @param array{score:float, attitude_score:?float, predicate:?string, notes:?string, graded_by:int, rubric?:array<string, float|null>} $data
     */
    public function gradeRegistration(int $id, array $data): bool
    {
        $rubric = $data['rubric'] ?? [];
        $columns = '';
        $params = [];
        foreach (\App\Support\TasmiRubric::columns() as $key => $column) {
            $columns .= ', ' . $column . ' = ?';
            $value = $rubric[$key] ?? null;
            $params[] = $value !== null && $value !== '' ? (float)$value : null;
        }

        $stmt = $this->db->prepare(
            "UPDATE tasmi_registrations
             SET status = 'graded', score = ?, attitude_score = ?, predicate = ?, notes = ?,
                 graded_by = ?, graded_at = NOW()" . $columns . '
             WHERE id = ?'
        );

        $params = array_merge([
            (float)$data['score'],
            $data['attitude_score'] !== null && $data['attitude_score'] !== '' ? (float)$data['attitude_score'] : null,
            $data['predicate'] ?? null,
            $data['notes'] ?? null,
            (int)$data['graded_by'],
        ], $params, [$id]);

        return $stmt->execute($params);
    }

    // ---------------------------------------------------------------------
    // Laporan / rekap Tasmi'
    // ---------------------------------------------------------------------

    /**
     * Rekap per siswa (dengan paginasi).
     *
     * @param array{class_id?:int|null, from?:string, to?:string} $filters
     * @return array{data:array<int, array<string, mixed>>, total:int, page:int, per_page:int, total_pages:int}
     */
    public function reportStudents(array $filters, int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $perPage = max(1, min($perPage, 100));
        $offset = ($page - 1) * $perPage;

        [$where, $params] = $this->reportStudentWhere($filters);

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM students s JOIN users u ON u.id = s.user_id {$where}"
        );
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT s.id AS student_id, s.student_number, s.class_id,
                    u.full_name AS student_name, c.name AS class_name
             FROM students s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = s.class_id
             {$where}
             ORDER BY c.name ASC, u.full_name ASC, s.id ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->attachReportAggregates($rows, $filters);

        return [
            'data' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ];
    }

    /**
     * Seluruh baris rekap (tanpa paginasi) untuk ekspor.
     *
     * @param array{class_id?:int|null, from?:string, to?:string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function reportStudentsAll(array $filters, int $limit = 5000): array
    {
        $limit = max(1, min($limit, 20000));
        [$where, $params] = $this->reportStudentWhere($filters);

        $stmt = $this->db->prepare(
            "SELECT s.id AS student_id, s.student_number, s.class_id,
                    u.full_name AS student_name, c.name AS class_name
             FROM students s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = s.class_id
             {$where}
             ORDER BY c.name ASC, u.full_name ASC, s.id ASC
             LIMIT {$limit}"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->attachReportAggregates($rows, $filters);

        return $rows;
    }

    /** @return array{students:int, verified:int, pending:int, rejected:int, juz:int, graded:int} */
    public function reportSummary(array $filters): array
    {
        [$where, $params] = $this->reportStudentWhere($filters);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM students s JOIN users u ON u.id = s.user_id {$where}");
        $stmt->execute($params);
        $students = (int)$stmt->fetchColumn();

        $dateSql = '';
        $recordParams = $params;
        if (!empty($filters['from'])) {
            $dateSql .= ' AND r.submitted_at >= ?';
            $recordParams[] = (string)$filters['from'];
        }
        if (!empty($filters['to'])) {
            $dateSql .= ' AND r.submitted_at <= ?';
            $recordParams[] = (string)$filters['to'];
        }

        $aggStmt = $this->db->prepare(
            "SELECT SUM(r.status = 'verified') AS verified,
                    SUM(r.status = 'pending') AS pending,
                    SUM(r.status = 'rejected') AS rejected,
                    COUNT(DISTINCT CASE WHEN r.status = 'verified' THEN r.juz END) AS juz
             FROM tasmi_records r
             JOIN students s ON s.id = r.student_id
             JOIN users u ON u.id = s.user_id
             {$where}{$dateSql}"
        );
        $aggStmt->execute($recordParams);
        $agg = $aggStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $gradeStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM tasmi_registrations reg
             JOIN students s ON s.id = reg.student_id
             JOIN users u ON u.id = s.user_id
             {$where} AND reg.status = 'graded'"
        );
        $gradeStmt->execute($params);
        $graded = (int)$gradeStmt->fetchColumn();

        return [
            'students' => $students,
            'verified' => (int)($agg['verified'] ?? 0),
            'pending' => (int)($agg['pending'] ?? 0),
            'rejected' => (int)($agg['rejected'] ?? 0),
            'juz' => (int)($agg['juz'] ?? 0),
            'graded' => $graded,
        ];
    }

    /** @return array{0:array<int, string>, 1:array<int, mixed>} */
    private function reportStudentWhere(array $filters): array
    {
        $where = ["u.role = 'student'", 'u.is_active = 1'];
        $params = [];
        if (!empty($filters['class_id'])) {
            $where[] = 's.class_id = ?';
            $params[] = (int)$filters['class_id'];
        }
        if (!empty($filters['class_ids']) && is_array($filters['class_ids'])) {
            $ids = array_values(array_filter(array_map('intval', $filters['class_ids'])));
            if ($ids !== []) {
                $where[] = 's.class_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
                foreach ($ids as $id) {
                    $params[] = $id;
                }
            }
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    /**
     * Lampirkan agregat setoran & ujian ke tiap baris siswa (berdasarkan id siswa).
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, mixed> $filters
     */
    private function attachReportAggregates(array &$rows, array $filters): void
    {
        if ($rows === []) {
            return;
        }

        $ids = array_map(static fn (array $r): int => (int)$r['student_id'], $rows);
        $in = implode(',', array_fill(0, count($ids), '?'));

        $recordSql = "SELECT r.student_id,
                             SUM(r.status = 'verified') AS verified_setoran,
                             SUM(r.status = 'pending') AS pending_setoran,
                             SUM(r.status = 'rejected') AS rejected_setoran,
                             COUNT(DISTINCT CASE WHEN r.status = 'verified' THEN r.juz END) AS juz_count,
                             AVG(CASE WHEN r.status = 'verified' THEN r.score END) AS avg_setoran_score
                      FROM tasmi_records r
                      WHERE r.student_id IN ({$in})";
        $recordParams = $ids;
        if (!empty($filters['from'])) {
            $recordSql .= ' AND r.submitted_at >= ?';
            $recordParams[] = (string)$filters['from'];
        }
        if (!empty($filters['to'])) {
            $recordSql .= ' AND r.submitted_at <= ?';
            $recordParams[] = (string)$filters['to'];
        }
        $recordSql .= ' GROUP BY r.student_id';
        $recordStmt = $this->db->prepare($recordSql);
        $recordStmt->execute($recordParams);
        $setoran = [];
        foreach ($recordStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $setoran[(int)$row['student_id']] = $row;
        }

        $gradeStmt = $this->db->prepare(
            "SELECT reg.student_id,
                    SUM(reg.status = 'graded') AS graded_exams,
                    SUM(reg.attendance = 'present') AS present_exams,
                    SUM(reg.attendance = 'absent') AS absent_exams,
                    AVG(CASE WHEN reg.status = 'graded' THEN reg.score END) AS avg_exam_score,
                    AVG(CASE WHEN reg.status = 'graded' THEN reg.attitude_score END) AS avg_attitude_score
             FROM tasmi_registrations reg
             WHERE reg.student_id IN ({$in})
             GROUP BY reg.student_id"
        );
        $gradeStmt->execute($ids);
        $exams = [];
        foreach ($gradeStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $exams[(int)$row['student_id']] = $row;
        }

        foreach ($rows as &$row) {
            $id = (int)$row['student_id'];
            $s = $setoran[$id] ?? [];
            $e = $exams[$id] ?? [];
            $row['verified_setoran'] = (int)($s['verified_setoran'] ?? 0);
            $row['pending_setoran'] = (int)($s['pending_setoran'] ?? 0);
            $row['rejected_setoran'] = (int)($s['rejected_setoran'] ?? 0);
            $row['juz_count'] = (int)($s['juz_count'] ?? 0);
            $row['avg_setoran_score'] = ($s['avg_setoran_score'] ?? null) !== null ? round((float)$s['avg_setoran_score'], 1) : null;
            $row['graded_exams'] = (int)($e['graded_exams'] ?? 0);
            $row['present_exams'] = (int)($e['present_exams'] ?? 0);
            $row['absent_exams'] = (int)($e['absent_exams'] ?? 0);
            $row['avg_exam_score'] = ($e['avg_exam_score'] ?? null) !== null ? round((float)$e['avg_exam_score'], 1) : null;
            $row['avg_attitude_score'] = ($e['avg_attitude_score'] ?? null) !== null ? round((float)$e['avg_attitude_score'], 1) : null;
        }
        unset($row);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0:array<int, string>, 1:array<int, mixed>}
     */
    private function recordWhere(array $filters): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['student_id'])) {
            $where[] = 'r.student_id = ?';
            $params[] = (int)$filters['student_id'];
        }
        if (!empty($filters['class_id'])) {
            $where[] = 's.class_id = ?';
            $params[] = (int)$filters['class_id'];
        }
        if (!empty($filters['class_ids']) && is_array($filters['class_ids'])) {
            $ids = array_values(array_filter(array_map('intval', $filters['class_ids'])));
            if ($ids !== []) {
                $where[] = 's.class_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
                foreach ($ids as $id) {
                    $params[] = $id;
                }
            }
        }
        if (!empty($filters['status'])) {
            $where[] = 'r.status = ?';
            $params[] = (string)$filters['status'];
        }
        if (!empty($filters['type'])) {
            $where[] = 'r.type = ?';
            $params[] = (string)$filters['type'];
        }
        if (!empty($filters['schedule_id'])) {
            $where[] = 'r.schedule_id = ?';
            $params[] = (int)$filters['schedule_id'];
        }
        if (!empty($filters['from'])) {
            $where[] = 'r.submitted_at >= ?';
            $params[] = (string)$filters['from'];
        }
        if (!empty($filters['to'])) {
            $where[] = 'r.submitted_at <= ?';
            $params[] = (string)$filters['to'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(u.full_name LIKE ? OR s.student_number LIKE ? OR r.surah_name LIKE ?)';
            $term = '%' . trim((string)$filters['search']) . '%';
            array_push($params, $term, $term, $term);
        }

        return [$where, $params];
    }
}
