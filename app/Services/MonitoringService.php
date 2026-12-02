<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Core\Database;
use App\Core\HttpException;

final class MonitoringService
{
    public function __construct(private PDO $db, private AuditService $audit) {}

    public function getExamMonitoringSummary(int $examId): array
    {
        $examStmt = $this->db->prepare(
            "SELECT e.*, s.code AS subject_code, s.name AS subject_name,
                    (SELECT COUNT(*) FROM exam_classes ec
                     JOIN students st ON st.class_id = ec.class_id
                     JOIN users u ON u.id = st.user_id AND u.is_active = 1
                     WHERE ec.exam_id = e.id) AS eligible_students_count,
                    (SELECT COUNT(*) FROM exam_question_pool eqp WHERE eqp.exam_id = e.id) AS total_questions
             FROM exams e
             JOIN subjects s ON s.id = e.subject_id
             WHERE e.id = ?
             LIMIT 1"
        );
        $examStmt->execute([$examId]);
        $exam = $examStmt->fetch(PDO::FETCH_ASSOC);

        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        // Satu siswa hanya dihitung dari sesi terakhirnya pada ujian ini.
        $metricsStmt = $this->db->prepare(
            "SELECT
                COUNT(s.id) AS total_sessions,
                SUM(CASE WHEN s.status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_count,
                SUM(CASE WHEN s.status = 'submitted' THEN 1 ELSE 0 END) AS submitted_count,
                SUM(CASE WHEN s.status = 'expired' THEN 1 ELSE 0 END) AS expired_count,
                SUM(CASE WHEN s.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
                SUM(CASE WHEN s.flagged_for_review = 1 THEN 1 ELSE 0 END) AS flagged_count,
                SUM(CASE WHEN s.status = 'in_progress' AND s.last_heartbeat_at >= DATE_SUB(NOW(), INTERVAL 60 SECOND) THEN 1 ELSE 0 END) AS online_count
             FROM exam_sessions s
             JOIN (
                 SELECT student_id, MAX(id) AS id
                 FROM exam_sessions
                 WHERE exam_id = ?
                 GROUP BY student_id
             ) latest ON latest.id = s.id"
        );
        $metricsStmt->execute([$examId]);
        $metrics = $metricsStmt->fetch(PDO::FETCH_ASSOC);

        return [
            'exam' => $exam,
            'metrics' => [
                'eligible' => (int)$exam['eligible_students_count'],
                'total_sessions' => (int)$metrics['total_sessions'],
                'in_progress' => (int)$metrics['in_progress_count'],
                'online' => (int)$metrics['online_count'],
                'submitted' => (int)$metrics['submitted_count'],
                'expired' => (int)$metrics['expired_count'],
                'cancelled' => (int)$metrics['cancelled_count'],
                'flagged' => (int)$metrics['flagged_count'],
            ]
        ];
    }

    public function paginateParticipants(
        int $examId,
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null,
        ?int $flagged = null,
        ?int $classId = null
    ): array {
        $offset = max(0, ($page - 1) * $perPage);
        if ($flagged !== null) {
            $flagged = $flagged > 0 ? 1 : 0;
        }

        // Sesi dibatalkan lalu dimulai lagi menyisakan lebih dari satu baris.
        // Monitoring hanya memakai sesi terakhir untuk setiap peserta.
        $latestJoin = "LEFT JOIN (
                           SELECT ses.* FROM exam_sessions ses
                           JOIN (
                               SELECT student_id, MAX(id) AS id
                               FROM exam_sessions
                               WHERE exam_id = ?
                               GROUP BY student_id
                           ) latest ON latest.id = ses.id
                       ) s ON s.student_id = st.id";
        $where = ['ec.exam_id = ?'];
        $params = [$examId, $examId];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(st.student_number LIKE ? OR u.full_name LIKE ? OR c.name LIKE ?)';
            $term = '%' . trim($search) . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if ($status !== null && in_array($status, ['not_started', 'in_progress', 'submitted', 'expired', 'cancelled'], true)) {
            if ($status === 'not_started') {
                $where[] = 's.id IS NULL';
            } else {
                $where[] = 's.status = ?';
                $params[] = $status;
            }
        }

        if ($flagged !== null) {
            $where[] = 's.flagged_for_review = ?';
            $params[] = $flagged;
        }

        if ($classId !== null && $classId > 0) {
            $where[] = 'c.id = ?';
            $params[] = $classId;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);

        $countSql = "SELECT COUNT(DISTINCT st.id)
                     FROM exam_classes ec
                     JOIN classes c ON c.id = ec.class_id
                     JOIN students st ON st.class_id = c.id
                     JOIN users u ON u.id = st.user_id AND u.is_active = 1
                     {$latestJoin}
                     {$whereClause}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $dataSql = "SELECT st.id AS student_id, st.student_number, st.nisn, u.full_name, c.name AS class_name, c.id AS class_id,
                           s.id AS session_id, s.status AS session_status, s.started_at, s.ends_at, s.submitted_at,
                           s.answered_count, s.warning_count, s.flagged_for_review, s.ip_address, s.proctor_notes,
                           s.score, s.max_score,
                           UNIX_TIMESTAMP(s.ends_at) AS ends_epoch,
                           UNIX_TIMESTAMP() AS now_epoch,
                           TIMESTAMPDIFF(SECOND, s.last_heartbeat_at, NOW()) AS seconds_since_heartbeat,
                           att.attendance_status
                    FROM exam_classes ec
                    JOIN classes c ON c.id = ec.class_id
                    JOIN students st ON st.class_id = c.id
                    JOIN users u ON u.id = st.user_id AND u.is_active = 1
                    {$latestJoin}
                    LEFT JOIN attendance att ON att.exam_id = ec.exam_id AND att.student_id = st.id
                    {$whereClause}
                    ORDER BY s.flagged_for_review DESC, (s.status = 'in_progress') DESC, c.name ASC, u.full_name ASC
                    LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($dataSql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $isOnline = ($r['session_status'] === 'in_progress' && $r['seconds_since_heartbeat'] !== null && (int)$r['seconds_since_heartbeat'] <= 60);
            $r['is_online'] = $isOnline;
            $r['remaining_seconds'] = ($r['ends_epoch'] !== null) ? max(0, (int)$r['ends_epoch'] - (int)$r['now_epoch']) : null;
        }
        unset($r);

        return [
            'data' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int)ceil($total / max(1, $perPage)),
        ];
    }

    public function getSessionIntegrityDetails(int $sessionId): array
    {
        $stmt = $this->db->prepare(
            "SELECT s.*, u.full_name, st.student_number, c.name AS class_name, e.title AS exam_title, e.max_tab_warnings,
                    TIMESTAMPDIFF(SECOND, s.last_heartbeat_at, NOW()) AS seconds_since_heartbeat
             FROM exam_sessions s
             JOIN students st ON st.id = s.student_id
             JOIN users u ON u.id = st.user_id
             JOIN classes c ON c.id = st.class_id
             JOIN exams e ON e.id = s.exam_id
             WHERE s.id = ?"
        );
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            throw new HttpException(404, 'Sesi tidak ditemukan.');
        }

        $eventsStmt = $this->db->prepare(
            "SELECT id, event_type, occurred_at, details, source
             FROM cheat_events
             WHERE session_id = ?
             ORDER BY occurred_at DESC, id DESC
             LIMIT 200"
        );
        $eventsStmt->execute([$sessionId]);
        $events = $eventsStmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'session' => $session,
            'events' => $events,
        ];
    }

    /**
     * Menambah waktu pengerjaan siswa. Sesi yang sudah expired (waktu habis)
     * ikut dibuka kembali dengan jawaban terakhir tetap utuh, sehingga pengawas
     * bisa menyelamatkan peserta yang terlanjur terlempar. Tambahan tidak lagi
     * dipotong `closes_at`: keputusan pengawas adalah batas akhirnya.
     *
     * @return array{reopened: bool, ends_at: string}
     */
    public function addTime(int $sessionId, int $additionalMinutes, int $proctorUserId, string $reason): array
    {
        if ($additionalMinutes <= 0 || $additionalMinutes > 120) {
            throw new HttpException(422, 'Penambahan waktu harus antara 1 sampai 120 menit.');
        }

        return Database::transaction(function (PDO $db) use ($sessionId, $additionalMinutes, $proctorUserId, $reason): array {
            $stmt = $db->prepare(
                'SELECT s.id, s.exam_id, s.student_id, s.ends_at, s.status
                 FROM exam_sessions s
                 WHERE s.id = ?
                 FOR UPDATE'
            );
            $stmt->execute([$sessionId]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$session || !in_array($session['status'], ['in_progress', 'expired'], true)) {
                throw new HttpException(409, 'Waktu hanya dapat ditambahkan pada sesi yang sedang berjalan atau sesi yang waktunya habis.');
            }

            $reopened = $session['status'] === 'expired';
            $upd = $db->prepare(
                "UPDATE exam_sessions
                 SET ends_at = DATE_ADD(GREATEST(ends_at, NOW()), INTERVAL ? MINUTE),
                     status = 'in_progress',
                     submitted_at = NULL,
                     score = NULL,
                     max_score = NULL,
                     correct_count = NULL,
                     last_heartbeat_at = NOW(),
                     updated_at = NOW()
                 WHERE id = ?"
            );
            $upd->execute([$additionalMinutes, $sessionId]);

            $this->audit->log('monitoring.add_time', 'exam_sessions', $sessionId, [
                'exam_id' => (int)$session['exam_id'],
                'student_id' => (int)$session['student_id'],
                'added_minutes' => $additionalMinutes,
                'reason' => $reason,
                'previous_status' => $session['status'],
                'reopened' => $reopened,
            ]);

            $newEndsAt = $db->prepare('SELECT ends_at FROM exam_sessions WHERE id = ?');
            $newEndsAt->execute([$sessionId]);

            return [
                'reopened' => $reopened,
                'ends_at' => (string)$newEndsAt->fetchColumn(),
            ];
        });
    }

    public function terminateSession(int $sessionId, int $proctorUserId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new HttpException(422, 'Alasan terminasi atau pembatalan sesi wajib diisi.');
        }

        $stmt = $this->db->prepare("SELECT id, exam_id, student_id, status FROM exam_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session || $session['status'] !== 'in_progress') {
            throw new HttpException(409, 'Hanya sesi yang sedang berjalan yang dapat diterminasi.');
        }

        // Ikatan perangkat dilepas agar sesi yang dibuka kembali oleh pengawas bisa
        // dilanjutkan dari perangkat lain tanpa terhalang device_hash lama.
        $upd = $this->db->prepare(
            "UPDATE exam_sessions
             SET status = 'cancelled',
                 device_hash = NULL,
                 proctor_notes = CONCAT(COALESCE(proctor_notes, ''), '\n[Dibatalkan]: ', ?),
                 updated_at = NOW()
             WHERE id = ?"
        );
        $upd->execute([$reason, $sessionId]);

        $this->audit->log('monitoring.terminate_session', 'exam_sessions', $sessionId, [
            'exam_id' => $session['exam_id'],
            'student_id' => $session['student_id'],
            'reason' => $reason,
        ]);
    }

    public function resetSession(int $sessionId, int $proctorUserId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new HttpException(422, 'Alasan reset sesi ujian wajib diisi.');
        }

        $stmt = $this->db->prepare(
            'SELECT s.id, s.exam_id, s.student_id, s.status, e.duration_minutes
             FROM exam_sessions s
             JOIN exams e ON e.id = s.exam_id
             WHERE s.id = ?'
        );
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            throw new HttpException(404, 'Sesi tidak ditemukan.');
        }
        if ($session['status'] === 'submitted') {
            throw new HttpException(409, 'Ujian sudah selesai disubmit dan tidak dapat direset.');
        }

        // Reset ala ANBK/TKA: sesi diaktifkan kembali dengan jawaban terakhir tetap utuh.
        // Ikatan perangkat dilepas agar siswa boleh lanjut dari perangkat baru.
        // Sisa waktu asli dipertahankan bila masih tersedia; bila sudah habis, sesi
        // dibuka kembali dengan durasi ujian penuh tanpa dipotong jendela waktu.
        $upd = $this->db->prepare(
            "UPDATE exam_sessions
             SET status = 'in_progress',
                 device_hash = NULL,
                 submitted_at = NULL,
                 score = NULL,
                 max_score = NULL,
                 correct_count = NULL,
                 ends_at = CASE
                     WHEN ends_at > NOW() THEN ends_at
                     ELSE DATE_ADD(NOW(), INTERVAL ? MINUTE)
                 END,
                 last_heartbeat_at = NOW(),
                 updated_at = NOW()
             WHERE id = ?"
        );
        $upd->execute([(int)$session['duration_minutes'], $sessionId]);

        $this->audit->log('monitoring.reset_session', 'exam_sessions', $sessionId, [
            'exam_id' => (int)$session['exam_id'],
            'student_id' => (int)$session['student_id'],
            'reason' => $reason,
            'mode' => 'resume_last_answers',
        ]);
    }

    public function resetLogin(int $sessionId, int $proctorUserId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new HttpException(422, 'Alasan reset login wajib diisi.');
        }

        $stmt = $this->db->prepare(
            "SELECT s.id, s.exam_id, s.student_id, s.status, e.duration_minutes,
                    st.user_id
             FROM exam_sessions s
             JOIN exams e ON e.id = s.exam_id
             JOIN students st ON st.id = s.student_id
             WHERE s.id = ?"
        );
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            throw new HttpException(404, 'Sesi tidak ditemukan.');
        }
        if ($session['status'] === 'submitted') {
            throw new HttpException(409, 'Ujian sudah selesai disubmit dan tidak perlu reset login.');
        }

        Database::transaction(function (PDO $db) use ($session, $sessionId, $reason): void {
            $db->prepare('UPDATE users SET last_login_at = NULL WHERE id = ?')
                ->execute([(int)$session['user_id']]);
            $db->prepare(
                "UPDATE exam_sessions
                 SET status = 'in_progress',
                     device_hash = NULL,
                     ends_at = CASE
                         WHEN ends_at > NOW() THEN ends_at
                         ELSE DATE_ADD(NOW(), INTERVAL ? MINUTE)
                     END,
                     last_heartbeat_at = NOW(),
                     updated_at = NOW()
                 WHERE id = ?"
            )->execute([(int)$session['duration_minutes'], $sessionId]);

            $this->audit->log('monitoring.reset_login', 'exam_sessions', $sessionId, [
                'exam_id' => (int)$session['exam_id'],
                'student_id' => (int)$session['student_id'],
                'reason' => $reason,
                'mode' => 'logout_keep_progress',
            ]);
        });
    }

    public function resetHard(int $sessionId, int $proctorUserId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new HttpException(422, 'Alasan reset paksa wajib diisi.');
        }

        $stmt = $this->db->prepare(
            "SELECT s.id, s.exam_id, s.student_id, e.duration_minutes, e.closes_at,
                    st.user_id, (e.closes_at > NOW()) AS window_open
             FROM exam_sessions s
             JOIN exams e ON e.id = s.exam_id
             JOIN students st ON st.id = s.student_id
             WHERE s.id = ?"
        );
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            throw new HttpException(404, 'Sesi tidak ditemukan.');
        }
        if ((int)$session['window_open'] !== 1) {
            throw new HttpException(409, 'Jendela waktu ujian sudah berakhir.');
        }

        $proctorDir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/storage/proctor';
        $shotPaths = [];

        Database::transaction(function (PDO $db) use ($session, $sessionId, $reason, &$shotPaths): void {
            $db->prepare('UPDATE users SET last_login_at = NULL WHERE id = ?')
                ->execute([(int)$session['user_id']]);
            $db->prepare(
                'DELETE a FROM answers a
                 JOIN exam_session_questions sq ON sq.id = a.session_question_id
                 WHERE sq.session_id = ?'
            )->execute([$sessionId]);
            $db->prepare('DELETE FROM cheat_events WHERE session_id = ?')->execute([$sessionId]);

            $shotStmt = $db->prepare('SELECT image_path FROM proctor_shots WHERE session_id = ?');
            $shotStmt->execute([$sessionId]);
            $shotPaths = $shotStmt->fetchAll(PDO::FETCH_COLUMN);
            $db->prepare('DELETE FROM proctor_shots WHERE session_id = ?')->execute([$sessionId]);

            $db->prepare(
                "UPDATE exam_sessions
                 SET status = 'in_progress',
                     submitted_at = NULL,
                     score = NULL,
                     correct_count = 0,
                     answered_count = 0,
                     warning_count = 0,
                     flagged_for_review = 0,
                     device_hash = NULL,
                     proctor_notes = NULL,
                     ends_at = CASE
                         WHEN ends_at > NOW() THEN ends_at
                         ELSE LEAST(DATE_ADD(NOW(), INTERVAL ? MINUTE), ?)
                     END,
                     last_heartbeat_at = NOW(),
                     updated_at = NOW()
                 WHERE id = ?"
            )->execute([(int)$session['duration_minutes'], $session['closes_at'], $sessionId]);

            $this->audit->log('monitoring.reset_hard', 'exam_sessions', $sessionId, [
                'exam_id' => (int)$session['exam_id'],
                'student_id' => (int)$session['student_id'],
                'reason' => $reason,
                'mode' => 'wipe_answers_scores_keep_session',
            ]);
        });

        foreach ($shotPaths as $shotPath) {
            $path = $proctorDir . '/' . ltrim(str_replace('\\', '/', (string)$shotPath), '/');
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function updateAttendance(int $examId, int $studentId, string $status, ?string $notes = null): void
    {
        if (!in_array($status, ['present', 'absent', 'excused'], true)) {
            throw new HttpException(422, 'Status kehadiran tidak valid.');
        }

        $eligible = $this->db->prepare(
            "SELECT 1
             FROM exam_classes ec
             JOIN students st ON st.class_id = ec.class_id
             JOIN users u ON u.id = st.user_id AND u.is_active = 1
             WHERE ec.exam_id = ? AND st.id = ?"
        );
        $eligible->execute([$examId, $studentId]);
        if (!$eligible->fetchColumn()) {
            throw new HttpException(422, 'Siswa tidak terdaftar sebagai peserta ujian ini.');
        }

        $notes = $notes === null ? null : mb_substr($notes, 0, 255);
        $stmt = $this->db->prepare(
            "INSERT INTO attendance (exam_id, student_id, attendance_status, checked_in_at, notes)
             VALUES (?, ?, ?, IF(? = 'present', NOW(), NULL), ?)
             ON DUPLICATE KEY UPDATE
                attendance_status = VALUES(attendance_status),
                checked_in_at = IF(VALUES(attendance_status) = 'present', NOW(), checked_in_at),
                notes = VALUES(notes)"
        );
        $stmt->execute([$examId, $studentId, $status, $status, $notes]);

        $this->audit->log('monitoring.attendance', 'attendance', null, [
            'exam_id' => $examId,
            'student_id' => $studentId,
            'status' => $status,
        ]);
    }
}

