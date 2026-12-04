<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use App\Core\Database;
use App\Core\HttpException;

final class ExamRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
        ?int $subjectId = null,
        ?string $status = null,
        ?int $createdBy = null,
        ?array $scopedSubjectIds = null
    ): array {
        $offset = max(0, ($page - 1) * $perPage);
        $where = [];
        $params = [];

        if ($scopedSubjectIds !== null) {
            if ($scopedSubjectIds === []) {
                $where[] = '1 = 0';
            } else {
                $in = implode(',', array_fill(0, count($scopedSubjectIds), '?'));
                $where[] = "e.subject_id IN ({$in})";
                $params = $scopedSubjectIds;
            }
        }

        if ($search !== null && trim($search) !== '') {
            $where[] = '(e.title LIKE ? OR s.name LIKE ?)';
            $searchTerm = '%' . trim($search) . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if ($subjectId !== null && $subjectId > 0) {
            $where[] = 'e.subject_id = ?';
            $params[] = $subjectId;
        }

        if ($status !== null && in_array($status, ['draft', 'published', 'archived'], true)) {
            $where[] = 'e.status = ?';
            $params[] = $status;
        }

        if ($createdBy !== null && $createdBy > 0) {
            $where[] = 'e.created_by = ?';
            $params[] = $createdBy;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM exams e JOIN subjects s ON s.id = e.subject_id {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT e.id, e.subject_id, e.created_by, e.title, e.instructions, e.status,
                       e.opens_at, e.closes_at, e.duration_minutes, e.late_tolerance_minutes, e.question_limit,
                       e.randomize_questions, e.randomize_options, e.show_result, e.show_explanation,
                       e.max_tab_warnings, e.created_at, e.updated_at,
                       s.code AS subject_code, s.name AS subject_name,
                       u.full_name AS creator_name,
                       (SELECT COUNT(*) FROM exam_classes ec WHERE ec.exam_id = e.id) AS classes_count,
                       (SELECT COUNT(*) FROM exam_question_pool eqp WHERE eqp.exam_id = e.id) AS questions_count,
                       (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id) AS sessions_count,
                       (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id AND es.status = 'in_progress') AS active_sessions_count,
                       (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id AND es.status IN ('submitted', 'expired')) AS finished_sessions_count,
                       (SELECT GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ')
                          FROM exam_classes ec JOIN classes c ON c.id = ec.class_id
                         WHERE ec.exam_id = e.id) AS class_names,
                       (SELECT GROUP_CONCAT(ec.class_id ORDER BY ec.class_id SEPARATOR ',')
                          FROM exam_classes ec WHERE ec.exam_id = e.id) AS class_ids,
                       (SELECT COUNT(*) FROM exam_tokens t
                         WHERE t.exam_id = e.id AND t.status = 'active'
                         AND (t.expires_at IS NULL OR t.expires_at > NOW())
                            AND (t.usage_limit IS NULL OR t.usage_count < t.usage_limit)) AS usable_tokens_count
                FROM exams e
                JOIN subjects s ON s.id = e.subject_id
                JOIN users u ON u.id = e.created_by
                {$whereClause}
                ORDER BY e.opens_at DESC, e.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as &$row) {
            // GROUP_CONCAT "3,7" menjadi [3, 7] agar mudah dipakai untuk centang kelas peserta
            $row['class_ids'] = array_values(array_filter(array_map('intval', explode(',', (string)($row['class_ids'] ?? '')))));
        }
        unset($row);

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int)ceil($total / max(1, $perPage)),
        ];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT e.*, s.code AS subject_code, s.name AS subject_name, u.full_name AS creator_name,
                    (SELECT COUNT(*) FROM exam_classes ec WHERE ec.exam_id = e.id) AS classes_count,
                    (SELECT COUNT(*) FROM exam_question_pool eqp WHERE eqp.exam_id = e.id) AS questions_count,
                    (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id) AS sessions_count,
                    (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id AND es.status = 'in_progress') AS active_sessions_count,
                    (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id AND es.status IN ('submitted', 'expired')) AS finished_sessions_count,
                    (SELECT COUNT(*) FROM exam_tokens t
                      WHERE t.exam_id = e.id AND t.status = 'active'
                      AND (t.expires_at IS NULL OR t.expires_at > NOW())
                            AND (t.usage_limit IS NULL OR t.usage_count < t.usage_limit)) AS usable_tokens_count
             FROM exams e
             JOIN subjects s ON s.id = e.subject_id
             JOIN users u ON u.id = e.created_by
             WHERE e.id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $exam = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$exam) {
            return null;
        }

        // Attach classes
        $clsStmt = $this->db->prepare(
            "SELECT c.id, c.name, c.academic_year, c.grade_level
             FROM exam_classes ec
             JOIN classes c ON c.id = ec.class_id
             WHERE ec.exam_id = ?
             ORDER BY c.grade_level ASC, c.name ASC"
        );
        $clsStmt->execute([$id]);
        $exam['classes'] = $clsStmt->fetchAll(PDO::FETCH_ASSOC);
        $exam['class_ids'] = array_column($exam['classes'], 'id');

        // Attach pooled questions summary
        $poolStmt = $this->db->prepare(
            "SELECT eqp.question_id, eqp.points, q.question_type, q.question_text, q.difficulty, q.default_points
             FROM exam_question_pool eqp
             JOIN questions q ON q.id = eqp.question_id
             WHERE eqp.exam_id = ?
             ORDER BY eqp.question_id ASC"
        );
        $poolStmt->execute([$id]);
        $exam['pool'] = $poolStmt->fetchAll(PDO::FETCH_ASSOC);
        $exam['pool_question_ids'] = array_column($exam['pool'], 'question_id');

        return $exam;
    }

    /**
     * Peserta ujian (siswa aktif pada kelas yang ditetapkan) beserta status
     * sesi terakhirnya. Dipakai panel "Buka Susulan" di halaman edit ujian.
     *
     * @return array<int, array<string, mixed>>
     */
    public function participants(int $examId): array
    {
        $stmt = $this->db->prepare(
            "SELECT st.id AS student_id, st.student_number, st.nisn, u.full_name,
                    c.id AS class_id, c.name AS class_name, c.grade_level,
                    ls.id AS session_id, ls.status AS session_status,
                    ls.started_at, ls.submitted_at, ls.ends_at,
                    ls.score, ls.max_score, ls.answered_count
             FROM exam_classes ec
             JOIN classes c ON c.id = ec.class_id
             JOIN students st ON st.class_id = ec.class_id
             JOIN users u ON u.id = st.user_id AND u.is_active = 1
             LEFT JOIN exam_sessions ls ON ls.id = (
                 SELECT MAX(s2.id) FROM exam_sessions s2
                 WHERE s2.exam_id = ec.exam_id AND s2.student_id = st.id
             )
             WHERE ec.exam_id = ?
             ORDER BY c.grade_level ASC, c.name ASC, u.full_name ASC"
        );
        $stmt->execute([$examId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data, array $classIds = [], array $questionPool = []): int
    {
        return Database::transaction(function (PDO $db) use ($data, $classIds, $questionPool): int {
            $stmt = $db->prepare(
                "INSERT INTO exams (
                    subject_id, created_by, title, instructions, status,
                    opens_at, closes_at, duration_minutes, late_tolerance_minutes, question_limit,
                    randomize_questions, randomize_options, show_result, show_explanation, max_tab_warnings, proctor_camera,
                    max_attempts, is_practice
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $data['subject_id'],
                $data['created_by'],
                $data['title'],
                $data['instructions'] ?? null,
                $data['status'] ?? 'draft',
                $data['opens_at'],
                $data['closes_at'],
                $data['duration_minutes'],
                max(0, (int)($data['late_tolerance_minutes'] ?? 15)),
                $data['question_limit'] ?? null,
                $data['randomize_questions'] ?? 1,
                $data['randomize_options'] ?? 1,
                $data['show_result'] ?? 0,
                $data['show_explanation'] ?? 0,
                $data['max_tab_warnings'] ?? 3,
                $data['proctor_camera'] ?? 0,
                $data['max_attempts'] ?? 1,
                $data['is_practice'] ?? 0,
            ]);

            $examId = (int)$db->lastInsertId();

            if (!empty($classIds)) {
                $clsStmt = $db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)");
                foreach ($classIds as $cid) {
                    $clsStmt->execute([$examId, (int)$cid]);
                }
            }

            if (!empty($questionPool)) {
                $poolStmt = $db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, ?)");
                foreach ($questionPool as $item) {
                    $qid = is_array($item) ? (int)$item['question_id'] : (int)$item;
                    $pts = is_array($item) && isset($item['points']) ? $item['points'] : null;
                    $poolStmt->execute([$examId, $qid, $pts]);
                }
            }

            return $examId;
        });
    }

    public function update(int $id, array $data, ?array $classIds = null, ?array $questionPool = null): bool
    {
        return Database::transaction(function (PDO $db) use ($id, $data, $classIds, $questionPool): bool {
            $lock = $db->prepare('SELECT subject_id, status, closes_at, late_tolerance_minutes FROM exams WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $current = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
                throw new HttpException(404, 'Ujian tidak ditemukan.');
            }

            $hasChange = $data !== [] || $classIds !== null || $questionPool !== null;
            if (!$hasChange) {
                return true;
            }

            $activeStmt = $db->prepare(
                "SELECT 1 FROM exam_sessions WHERE exam_id = ? AND status = 'in_progress' LIMIT 1 FOR UPDATE"
            );
            $activeStmt->execute([$id]);
            $hasActiveSessions = (bool)$activeStmt->fetchColumn();

            $finishedStmt = $db->prepare(
                "SELECT 1 FROM exam_sessions WHERE exam_id = ? AND status IN ('submitted','expired') LIMIT 1 FOR UPDATE"
            );
            $finishedStmt->execute([$id]);
            $hasFinishedSessions = (bool)$finishedStmt->fetchColumn();

            $status = (string)($current['status'] ?? 'draft');

            if ($hasActiveSessions) {
                $extendOnlyFields = ['closes_at', 'late_tolerance_minutes'];
                $isExtendOnly = $status === 'published'
                    && $classIds === null
                    && $questionPool === null
                    && $data !== []
                    && array_diff(array_keys($data), $extendOnlyFields) === [];
                if (!$isExtendOnly) {
                    throw new HttpException(409, 'Konfigurasi ujian tidak dapat diubah karena masih ada peserta yang sedang mengerjakan ujian.');
                }

                if (array_key_exists('closes_at', $data)) {
                    $currentCloses = strtotime((string)$current['closes_at']);
                    $newCloses = strtotime((string)($data['closes_at'] ?? ''));
                    if ($currentCloses === false || $newCloses === false) {
                        throw new HttpException(422, 'Waktu selesai ujian tidak valid.');
                    }
                    if ($newCloses < $currentCloses) {
                        throw new HttpException(422, 'Waktu selesai ujian yang sudah diterbitkan hanya boleh diperpanjang, tidak boleh dipercepat.');
                    }
                }
                if (array_key_exists('late_tolerance_minutes', $data)
                    && (int)$data['late_tolerance_minutes'] < (int)$current['late_tolerance_minutes']
                ) {
                    throw new HttpException(422, 'Toleransi keterlambatan ujian yang sudah diterbitkan hanya boleh ditambah, tidak boleh dikurangi.');
                }
            }

            $structuralFields = [
                'subject_id', 'title', 'instructions', 'opens_at', 'duration_minutes', 'question_limit',
                'randomize_questions', 'randomize_options', 'show_result', 'show_explanation',
                'max_tab_warnings', 'proctor_camera', 'max_attempts', 'is_practice',
            ];
            $hasStructuralData = $classIds !== null || $questionPool !== null;
            foreach ($structuralFields as $field) {
                if (array_key_exists($field, $data)) {
                    $hasStructuralData = true;
                    break;
                }
            }

            if ($hasFinishedSessions && $hasStructuralData) {
                throw new HttpException(422, 'Ujian ini sudah memiliki riwayat sesi selesai sehingga konfigurasi struktural tidak dapat diubah. Buat salinan ujian baru jika Anda perlu membuat versi berbeda.');
            }

            if ($status === 'published') {
                $allowedPublished = ['closes_at', 'late_tolerance_minutes'];
                foreach (array_keys($data) as $field) {
                    if (!in_array($field, $allowedPublished, true)) {
                        throw new HttpException(422, 'Ujian yang sudah diterbitkan hanya boleh diperpanjang waktu selesainya dan toleransi keterlambatannya. Untuk mengubah konfigurasi lain, ubah status ujian menjadi Draft terlebih dahulu, lalu edit dan publikasikan kembali.');
                    }
                }
                if ($classIds !== null || $questionPool !== null) {
                    throw new HttpException(422, 'Kelas peserta dan kumpulan soal ujian terbit tidak dapat diubah langsung. Ubah status ujian menjadi Draft terlebih dahulu, lalu edit dan publikasikan kembali.');
                }
                if (array_key_exists('closes_at', $data)) {
                    $currentCloses = strtotime((string)$current['closes_at']);
                    $newCloses = strtotime((string)$data['closes_at']);
                    if ($currentCloses === false || $newCloses === false) {
                        throw new HttpException(422, 'Waktu selesai ujian tidak valid.');
                    }
                    if ($newCloses < $currentCloses) {
                        throw new HttpException(422, 'Waktu selesai ujian yang sudah diterbitkan hanya boleh diperpanjang, tidak boleh dipercepat.');
                    }
                }
                if (array_key_exists('late_tolerance_minutes', $data)
                    && (int)$data['late_tolerance_minutes'] < (int)$current['late_tolerance_minutes']
                ) {
                    throw new HttpException(422, 'Toleransi keterlambatan ujian yang sudah diterbitkan hanya boleh ditambah, tidak boleh dikurangi.');
                }
            }

            $subjectChanged = array_key_exists('subject_id', $data)
                && (int)$current['subject_id'] !== (int)$data['subject_id'];

            $fields = [];
            $params = [];
            $allowed = [
                'subject_id', 'title', 'instructions', 'status',
                'opens_at', 'closes_at', 'duration_minutes', 'late_tolerance_minutes', 'question_limit',
                'randomize_questions', 'randomize_options', 'show_result', 'show_explanation', 'max_tab_warnings', 'proctor_camera',
                'max_attempts', 'is_practice'
            ];

            foreach ($allowed as $field) {
                if (array_key_exists($field, $data)) {
                    $fields[] = "{$field} = ?";
                    $params[] = $data[$field];
                }
            }

            if (!empty($fields)) {
                $params[] = $id;
                $sql = "UPDATE exams SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
            }

            if ($subjectChanged) {
                $db->prepare('DELETE FROM exam_question_pool WHERE exam_id = ?')->execute([$id]);
            }

            if ($classIds !== null) {
                $delCls = $db->prepare("DELETE FROM exam_classes WHERE exam_id = ?");
                $delCls->execute([$id]);

                if (!empty($classIds)) {
                    $clsStmt = $db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)");
                    foreach ($classIds as $cid) {
                        $clsStmt->execute([$id, (int)$cid]);
                    }
                }
            }

            if ($questionPool !== null) {
                $delPool = $db->prepare("DELETE FROM exam_question_pool WHERE exam_id = ?");
                $delPool->execute([$id]);

                if (!empty($questionPool)) {
                    $poolStmt = $db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, ?)");
                    foreach ($questionPool as $item) {
                        $qid = is_array($item) ? (int)$item['question_id'] : (int)$item;
                        $pts = is_array($item) && isset($item['points']) ? $item['points'] : null;
                        $poolStmt->execute([$id, $qid, $pts]);
                    }
                }
            }

            return true;
        });
    }

    public function deleteOrArchive(int $id): string
    {
        // Check if there are sessions
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM exam_sessions WHERE exam_id = ?");
        $stmt->execute([$id]);
        $sessionCount = (int)$stmt->fetchColumn();

        if ($sessionCount > 0) {
            $upd = $this->db->prepare("UPDATE exams SET status = 'archived', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $upd->execute([$id]);
            return 'archived';
        }

        // Safe to hard delete because no student attempts exist
        $del = $this->db->prepare("DELETE FROM exams WHERE id = ?");
        $del->execute([$id]);
        return 'deleted';
    }

    public function forceDelete(int $id): string
    {
        return Database::transaction(function (PDO $db) use ($id): string {
            $lock = $db->prepare('SELECT id FROM exams WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            if (!$lock->fetchColumn()) {
                throw new HttpException(404, 'Ujian tidak ditemukan.');
            }

            $sessionStmt = $db->prepare('SELECT id FROM exam_sessions WHERE exam_id = ?');
            $sessionStmt->execute([$id]);
            $sessionIds = $sessionStmt->fetchAll(PDO::FETCH_COLUMN);

            $proctorDir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/storage/proctor';
            $deleteAnswers = $db->prepare(
                'DELETE a FROM answers a
                 JOIN exam_session_questions sq ON sq.id = a.session_question_id
                 WHERE sq.session_id = ?'
            );
            $deleteOptions = $db->prepare(
                'DELETE so FROM exam_session_options so
                 JOIN exam_session_questions sq ON sq.id = so.session_question_id
                 WHERE sq.session_id = ?'
            );
            $deleteQuestions = $db->prepare('DELETE FROM exam_session_questions WHERE session_id = ?');
            $deleteEvents = $db->prepare('DELETE FROM cheat_events WHERE session_id = ?');
            $shotStmt = $db->prepare('SELECT id, image_path FROM proctor_shots WHERE session_id = ?');
            $deleteShots = $db->prepare('DELETE FROM proctor_shots WHERE id = ?');
            $detachAttendance = $db->prepare('UPDATE attendance SET session_id = NULL WHERE session_id = ?');

            foreach ($sessionIds as $sessionId) {
                $sessionId = (int)$sessionId;
                $deleteAnswers->execute([$sessionId]);
                $deleteOptions->execute([$sessionId]);
                $deleteQuestions->execute([$sessionId]);
                $deleteEvents->execute([$sessionId]);

                $shotStmt->execute([$sessionId]);
                foreach ($shotStmt->fetchAll(PDO::FETCH_ASSOC) as $shot) {
                    $path = $proctorDir . '/' . str_replace('\\', '/', (string)$shot['image_path']);
                    if (!str_contains($path, '..') && is_file($path)) {
                        @unlink($path);
                    }
                    $deleteShots->execute([(int)$shot['id']]);
                }
                $detachAttendance->execute([$sessionId]);
            }

            $db->prepare('DELETE FROM exam_sessions WHERE exam_id = ?')->execute([$id]);
            $db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$id]);
            $db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$id]);
            $db->prepare('DELETE FROM exam_question_pool WHERE exam_id = ?')->execute([$id]);
            $db->prepare('DELETE FROM attendance WHERE exam_id = ?')->execute([$id]);
            $db->prepare('DELETE FROM exams WHERE id = ?')->execute([$id]);

            return 'force_deleted';
        });
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['draft', 'published', 'archived'], true)) {
            return false;
        }

        return Database::transaction(function (PDO $db) use ($id, $status): bool {
            $lock = $db->prepare('SELECT id, status FROM exams WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $current = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
                return false;
            }

            if (in_array($status, ['draft', 'archived'], true)) {
                $sessionStmt = $db->prepare(
                    "SELECT 1 FROM exam_sessions WHERE exam_id = ? AND status = 'in_progress' LIMIT 1 FOR UPDATE"
                );
                $sessionStmt->execute([$id]);
                if ($sessionStmt->fetchColumn()) {
                    throw new HttpException(422, 'Status ujian tidak dapat diubah karena masih ada peserta yang sedang mengerjakan.');
                }
            }

            if ($status === 'draft' && (string)$current['status'] === 'published') {
                $finishedStmt = $db->prepare(
                    "SELECT 1 FROM exam_sessions WHERE exam_id = ? AND status IN ('submitted','expired') LIMIT 1 FOR UPDATE"
                );
                $finishedStmt->execute([$id]);
                if ($finishedStmt->fetchColumn()) {
                    throw new HttpException(422, 'Ujian yang sudah memiliki riwayat sesi selesai tidak boleh dikembalikan ke Draft. Gunakan Arsip atau buat salinan ujian baru.');
                }
            }

            $stmt = $db->prepare("UPDATE exams SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            return $stmt->execute([$status, $id]);
        });
    }
}

