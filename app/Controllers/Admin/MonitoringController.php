<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use PDO;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\MonitoringService;
use App\Services\ProctorShotService;
use App\Repositories\ExamRepository;

final class MonitoringController
{
    public function __construct(
        private PDO $db,
        private MonitoringService $monitoring,
        private ExamRepository $exams,
        private \App\Services\AuditService $audit
    ) {}

    public function show(Request $request, string $examId): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $id = (int)$examId;

        \App\Services\TeacherScope::assertExamAccess($this->db, $id, (int)$user['id'], (string)$user['role']);

        $summary = $this->monitoring->getExamMonitoringSummary($id);

        $page = max(1, (int)($request->query('page') ?? 1));
        $search = $request->query('search') ?: null;
        $status = $request->query('status') ?: null;
        $flaggedRaw = $request->query('flagged');
        $flagged = ($flaggedRaw !== null && $flaggedRaw !== '') ? ((int)$flaggedRaw > 0 ? 1 : 0) : null;
        $classId = ($request->query('class_id') !== null && $request->query('class_id') !== '') ? (int)$request->query('class_id') : null;

        $participants = $this->monitoring->paginateParticipants(
            $id,
            $page,
            15,
            $search,
            $status,
            $flagged,
            $classId
        );

        // Fetch assigned classes for filter
        $clsStmt = $this->db->prepare("SELECT c.id, c.name FROM exam_classes ec JOIN classes c ON c.id = ec.class_id WHERE ec.exam_id = ? ORDER BY c.name ASC");
        $clsStmt->execute([$id]);
        $classes = $clsStmt->fetchAll(PDO::FETCH_ASSOC);

        Response::view('admin/monitoring/show', [
            'user' => $user,
            'exam' => $summary['exam'],
            'metrics' => $summary['metrics'],
            'participants' => $participants['data'],
            'pagination' => $participants,
            'classes' => $classes,
            'filters' => [
                'search' => $search ?? '',
                'status' => $status ?? '',
                'flagged' => $flagged ?? '',
                'class_id' => $classId ?? '',
            ],
            'csrf' => Csrf::token(),
        ]);
    }

    public function index(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        $search = trim((string)($request->query('search') ?? ''));
        $subjectId = ($request->query('subject_id') !== null && $request->query('subject_id') !== '') ? (int)$request->query('subject_id') : null;
        $classId = ($request->query('class_id') !== null && $request->query('class_id') !== '') ? (int)$request->query('class_id') : null;

        $where = [];
        $params = [];
        $latestWhere = [];
        $latestParams = [];

        $scopeSubjectIds = \App\Services\TeacherScope::subjectIds($this->db, (int)$user['id'], (string)$user['role']);
        if ($scopeSubjectIds !== null) {
            if ($scopeSubjectIds === []) {
                $where[] = '1 = 0';
            } else {
                $in = implode(',', array_fill(0, count($scopeSubjectIds), '?'));
                $where[] = "EXISTS (
                    SELECT 1 FROM exam_classes esc
                    JOIN exams esx ON esx.id = esc.exam_id
                    WHERE esc.class_id = s.class_id AND esx.subject_id IN ({$in})
                )";
                $params = array_merge($params, $scopeSubjectIds);
                $latestWhere[] = "sex2.subject_id IN ({$in})";
                $latestParams = array_merge($latestParams, $scopeSubjectIds);
            }
        }

        if ($search !== '') {
            $where[] = '(u.full_name LIKE ? OR s.nisn LIKE ? OR s.student_number LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($subjectId !== null) {
            $where[] = "EXISTS (
                SELECT 1 FROM exam_classes fsc
                JOIN exams fsx ON fsx.id = fsc.exam_id
                WHERE fsc.class_id = s.class_id AND fsx.subject_id = ?
            )";
            $params[] = $subjectId;
            $latestWhere[] = 'sex2.subject_id = ?';
            $latestParams[] = $subjectId;
        }
        if ($classId !== null) {
            $where[] = 's.class_id = ?';
            $params[] = $classId;
        }
        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $latestWhereSql = $latestWhere === [] ? '' : ' AND ' . implode(' AND ', $latestWhere);
        $queryParams = array_merge($latestParams, $params);

        $baseFrom = "FROM students s
                     JOIN users u ON u.id = s.user_id AND u.is_active = 1
                     LEFT JOIN classes c ON c.id = s.class_id
                     LEFT JOIN (
                         SELECT ses.* FROM exam_sessions ses
                         JOIN (
                             SELECT ses2.student_id, MAX(ses2.id) AS id
                             FROM exam_sessions ses2
                             JOIN exams sex2 ON sex2.id = ses2.exam_id
                             WHERE 1 = 1{$latestWhereSql}
                             GROUP BY ses2.student_id
                         ) latest ON latest.id = ses.id
                     ) ls ON ls.student_id = s.id
                     LEFT JOIN exams e ON e.id = ls.exam_id";

        // Pagination agar tabel tetap ringan pada sekolah dengan ribuan siswa (design.md §8.4)
        $perPage = 20;
        $page = max(1, (int)($request->query('page') ?? 1));
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->db->prepare("SELECT COUNT(*) {$baseFrom} {$whereSql}");
        $countStmt->execute($queryParams);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT s.id AS student_id, u.full_name, s.nisn, s.student_number, c.name AS class_name,
                       ls.id AS session_id, ls.exam_id, ls.status AS session_status,
                       ls.last_heartbeat_at, ls.started_at, ls.answered_count, ls.warning_count, e.title AS exam_title,
                       TIMESTAMPDIFF(SECOND, NOW(), ls.ends_at) AS remaining_seconds,
                       COALESCE(qp.total_questions, 0) AS exam_total_questions
                {$baseFrom}
                LEFT JOIN (
                    SELECT exam_id, COUNT(*) AS total_questions FROM exam_question_pool GROUP BY exam_id
                ) qp ON qp.exam_id = ls.exam_id
                {$whereSql}
                ORDER BY u.full_name ASC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($queryParams);

        $subjects = $this->db->query("SELECT id, name, curriculum_group FROM subjects ORDER BY curriculum_group ASC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
        $classes = $this->db->query("SELECT id, name FROM classes ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

        Response::view('admin/monitoring/index', [
            'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'search' => $search,
            'subjectId' => $subjectId,
            'classId' => $classId,
            'subjects' => $subjects,
            'classes' => $classes,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => (int)ceil($total / max(1, $perPage)),
            ],
            'csrf' => Csrf::token(),
        ]);
    }

    /**
     * Aktifkan ulang sesi terpilih (semantik reset ala ANBK, sama dengan resetAll
     * tetapi terbatas pada sesi yang dicentang).
     */
    public function resetSelected(Request $request): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $raw = trim((string)($request->input('session_ids') ?? ''));
        $ids = [];
        foreach ($raw === '' ? [] : explode(',', $raw) as $part) {
            $part = trim($part);
            if ($part === '' || !ctype_digit($part) || (int)$part <= 0) {
                continue;
            }
            $ids[] = (int)$part;
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            $_SESSION['flash_error'] = 'Pilih minimal satu sesi.';
            Response::redirect('/admin/monitoring');
        }
        if (count($ids) > 200) {
            $_SESSION['flash_error'] = 'Maksimal 200 sesi per aksi reset terpilih.';
            Response::redirect('/admin/monitoring');
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        [$scopeWhere, $scopeParams] = \App\Services\TeacherScope::examWhere($this->db, (int)$user['id'], (string)$user['role']);
        if ($scopeWhere !== '') {
            $scopeWhere = " AND {$scopeWhere}";
        }
        $stmt = $this->db->prepare(
            "UPDATE exam_sessions ls
             JOIN exams e ON e.id = ls.exam_id
             SET ls.status = 'in_progress',
                 ls.device_hash = NULL,
                 ls.ends_at = CASE
                     WHEN ls.ends_at > NOW() THEN ls.ends_at
                     ELSE LEAST(DATE_ADD(NOW(), INTERVAL e.duration_minutes MINUTE), e.closes_at)
                 END,
                 ls.last_heartbeat_at = NOW(),
                 ls.updated_at = NOW()
             WHERE ls.id IN ({$placeholders})
               AND ls.status IN ('expired', 'cancelled')
               AND e.status = 'published'
               AND e.closes_at > NOW(){$scopeWhere}"
        );
        // Placeholder session_ids lebih dulu di SQL, diikuti scope guru.
        $stmt->execute(array_merge($ids, $scopeParams));
        $affected = $stmt->rowCount();

        $this->audit->log('monitoring.reset_selected', 'exam_sessions', null, ['ids' => $ids, 'affected' => $affected]);

        $_SESSION['flash_success'] = "{$affected} sesi diaktifkan ulang. Siswa melanjutkan dari jawaban terakhirnya.";
        Response::redirect('/admin/monitoring');
    }

    public function resetAll(Request $request): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        // Reset ala ANBK/TKA: sesi yang terhenti (waktu habis / dibatalkan) diaktifkan
        // kembali agar siswa melanjutkan dari jawaban terakhirnya. Sisa waktu asli
        // dipertahankan bila masih tersedia; bila sudah lewat, dihitung ulang sesuai
        // durasi ujian penuh. Sesi yang sudah disubmit tidak disentuh, dan jendela
        // waktu yang sudah tutup tetap bisa dipulihkan oleh pengawas.
        [$scopeWhere, $scopeParams] = \App\Services\TeacherScope::examWhere($this->db, (int)$user['id'], (string)$user['role']);
        if ($scopeWhere !== '') {
            $scopeWhere = " AND {$scopeWhere}";
        }
        $stmt = $this->db->prepare(
            "UPDATE exam_sessions ls
             JOIN exams e ON e.id = ls.exam_id
             SET ls.status = 'in_progress',
                 ls.device_hash = NULL,
                 ls.submitted_at = NULL,
                 ls.score = NULL,
                 ls.max_score = NULL,
                 ls.correct_count = NULL,
                 ls.ends_at = CASE
                     WHEN ls.ends_at > NOW() THEN ls.ends_at
                     ELSE DATE_ADD(NOW(), INTERVAL e.duration_minutes MINUTE)
                 END,
                 ls.last_heartbeat_at = NOW(),
                 ls.updated_at = NOW()
             WHERE ls.status IN ('expired', 'cancelled')
               AND e.status = 'published'{$scopeWhere}"
        );
        $stmt->execute($scopeParams);
        $affected = $stmt->rowCount();

        $this->audit->log('monitoring.reset_all', 'exam_sessions', null, ['affected' => $affected]);

        $_SESSION['flash_success'] = "{$affected} sesi diaktifkan ulang. Siswa melanjutkan dari jawaban terakhirnya.";
        Response::redirect('/admin/monitoring');
    }

    public function poll(Request $request, string $examId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        $id = (int)$examId;

        \App\Services\TeacherScope::assertExamAccess($this->db, $id, (int)$user['id'], (string)$user['role']);

        $summary = $this->monitoring->getExamMonitoringSummary($id);

        Response::json([
            'ok' => true,
            'metrics' => $summary['metrics'],
            'server_time' => date('c'),
        ]);
    }

    public function integrity(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        $this->assertSessionAccess((int)$sessionId, (int)$user['id'], (string)$user['role']);
        $details = $this->monitoring->getSessionIntegrityDetails((int)$sessionId);
        Response::json(['ok' => true, 'data' => $details]);
    }

    /**
     * Guru hanya boleh menyentuh sesi milik ujian dengan mapel yang diampu.
     * Tanpa guard ini, guru dapat mengakses data integritas/foto kamera siswa
     * dari ujian guru lain. Admin bebas (TeacherScope me-return null untuk non-teacher).
     */
    private function assertSessionAccess(int $sessionId, int $userId, string $role): void
    {
        $stmt = $this->db->prepare('SELECT exam_id FROM exam_sessions WHERE id = ?');
        $stmt->execute([$sessionId]);
        $examId = (int)($stmt->fetchColumn() ?: 0);
        if ($examId === 0) {
            throw new HttpException(404, 'Sesi tidak ditemukan.');
        }
        \App\Services\TeacherScope::assertExamAccess($this->db, $examId, $userId, $role);
    }

    public function addTime(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));
        $this->assertSessionAccess((int)$sessionId, (int)$user['id'], (string)$user['role']);

        $minutes = (int)$request->input('minutes');
        $reason = trim((string)$request->input('reason', 'Penambahan waktu oleh pengawas'));

        $result = $this->monitoring->addTime((int)$sessionId, $minutes, (int)$user['id'], $reason);
        $message = $result['reopened']
            ? "Sesi dibuka kembali dan waktu ditambah {$minutes} menit. Siswa dapat melanjutkan dari jawaban terakhir."
            : "Waktu ditambah {$minutes} menit.";
        Response::json(['ok' => true, 'message' => $message]);
    }

    public function terminate(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));
        $this->assertSessionAccess((int)$sessionId, (int)$user['id'], (string)$user['role']);

        $reason = trim((string)$request->input('reason'));
        $this->monitoring->terminateSession((int)$sessionId, (int)$user['id'], $reason);
        Response::json(['ok' => true, 'message' => 'Sesi dibatalkan.']);
    }

    public function reset(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));
        $this->assertSessionAccess((int)$sessionId, (int)$user['id'], (string)$user['role']);

        $reason = trim((string)$request->input('reason'));
        $this->monitoring->resetSession((int)$sessionId, (int)$user['id'], $reason);
        Response::json(['ok' => true, 'message' => 'Sesi direset. Siswa melanjutkan dari jawaban terakhirnya.']);
    }

    public function resetLogin(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));
        $this->assertSessionAccess((int)$sessionId, (int)$user['id'], (string)$user['role']);

        $reason = trim((string)$request->input('reason'));
        $this->monitoring->resetLogin((int)$sessionId, (int)$user['id'], $reason);
        Response::json(['ok' => true, 'message' => 'Siswa dikeluarkan. Jawaban tetap tersimpan; siswa masuk lagi lalu lanjutkan ujiannya.']);
    }

    public function resetHard(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));
        $this->assertSessionAccess((int)$sessionId, (int)$user['id'], (string)$user['role']);

        $reason = trim((string)$request->input('reason'));
        $this->monitoring->resetHard((int)$sessionId, (int)$user['id'], $reason);
        Response::json(['ok' => true, 'message' => 'Ujian dan nilai dikembalikan ke nol. Siswa dapat mengerjakan lagi sesuai jadwal.']);
    }

    /**
     * @return array<int, int>
     */
    private function parseSelectedIds(Request $request): array
    {
        $raw = trim((string)($request->input('session_ids') ?? ''));
        $ids = [];
        foreach ($raw === '' ? [] : explode(',', $raw) as $part) {
            $part = trim($part);
            if ($part !== '' && ctype_digit($part) && (int)$part > 0) {
                $ids[] = (int)$part;
            }
        }
        return array_values(array_unique($ids));
    }

    private function canAccessSession(int $sessionId, int $userId, string $role): bool
    {
        $stmt = $this->db->prepare('SELECT exam_id FROM exam_sessions WHERE id = ?');
        $stmt->execute([$sessionId]);
        $examId = (int)($stmt->fetchColumn() ?: 0);
        if ($examId === 0) {
            return false;
        }
        try {
            \App\Services\TeacherScope::assertExamAccess($this->db, $examId, $userId, $role);
            return true;
        } catch (\App\Core\HttpException) {
            return false;
        }
    }

    public function resetLoginSelected(Request $request): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $ids = $this->parseSelectedIds($request);
        if ($ids === []) {
            $_SESSION['flash_error'] = 'Pilih minimal satu siswa.';
            Response::redirect('/admin/monitoring');
        }
        if (count($ids) > 200) {
            $_SESSION['flash_error'] = 'Maksimal 200 siswa per aksi reset login.';
            Response::redirect('/admin/monitoring');
        }

        $done = 0;
        $skipped = 0;
        foreach ($ids as $sessionId) {
            if (!$this->canAccessSession($sessionId, (int)$user['id'], (string)$user['role'])) {
                $skipped++;
                continue;
            }
            try {
                $this->monitoring->resetLogin($sessionId, (int)$user['id'], 'Reset login terpilih dari Monitoring');
                $done++;
            } catch (\App\Core\HttpException) {
                $skipped++;
            }
        }

        $this->audit->log('monitoring.reset_login_selected', 'exam_sessions', null, ['ids' => $ids, 'affected' => $done]);
        $_SESSION['flash_success'] = "{$done} siswa dikeluarkan dan dapat melanjutkan dari jawaban terakhirnya. {$skipped} sesi dilewati.";
        Response::redirect('/admin/monitoring');
    }

    public function resetHardSelected(Request $request): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $ids = $this->parseSelectedIds($request);
        if ($ids === []) {
            $_SESSION['flash_error'] = 'Pilih minimal satu siswa.';
            Response::redirect('/admin/monitoring');
        }
        if (count($ids) > 200) {
            $_SESSION['flash_error'] = 'Maksimal 200 siswa per aksi reset paksa.';
            Response::redirect('/admin/monitoring');
        }

        $done = 0;
        $skipped = 0;
        foreach ($ids as $sessionId) {
            if (!$this->canAccessSession($sessionId, (int)$user['id'], (string)$user['role'])) {
                $skipped++;
                continue;
            }
            try {
                $this->monitoring->resetHard($sessionId, (int)$user['id'], 'Reset paksa terpilih dari Monitoring');
                $done++;
            } catch (\App\Core\HttpException) {
                $skipped++;
            }
        }

        $this->audit->log('monitoring.reset_hard_selected', 'exam_sessions', null, ['ids' => $ids, 'affected' => $done]);
        $_SESSION['flash_success'] = "{$done} ujian dan nilainya dikembalikan ke nol. {$skipped} sesi dilewati.";
        Response::redirect('/admin/monitoring');
    }

    public function attendance(Request $request, string $examId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));
        \App\Services\TeacherScope::assertExamAccess($this->db, (int)$examId, (int)$user['id'], (string)$user['role']);

        $studentId = (int)$request->input('student_id');
        $status = (string)$request->input('status');
        $notes = $request->input('notes') ? trim((string)$request->input('notes')) : null;

        $this->monitoring->updateAttendance((int)$examId, $studentId, $status, $notes);
        Response::json(['ok' => true, 'message' => 'Kehadiran diperbarui.']);
    }

    /**
     * Kamera pengawasan: daftar snapshot sesi untuk direview pengawas.
     */
    public function camera(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        $this->assertSessionAccess((int)$sessionId, (int)$user['id'], (string)$user['role']);
        $shots = (new ProctorShotService($this->db))->listForSession((int)$sessionId);
        Response::json(['ok' => true, 'shots' => array_map(static fn(array $s): array => [
            'id' => (int)$s['id'],
            'taken_at' => $s['taken_at'],
        ], $shots)]);
    }

    /**
     * Stream file snapshot (di luar public/) dengan guard role - tidak dilayani web server langsung.
     */
    public function cameraShot(Request $request, string $sessionId, string $shotId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        $this->assertSessionAccess((int)$sessionId, (int)$user['id'], (string)$user['role']);
        $path = (new ProctorShotService($this->db))->resolvePath((int)$sessionId, (int)$shotId);
        if ($path === null) {
            throw new HttpException(404, 'Snapshot tidak ditemukan.');
        }

        header('Content-Type: ' . ProctorShotService::contentType($path));
        header('Content-Length: ' . (string)filesize($path));
        header('Cache-Control: private, max-age=60');
        readfile($path);
        exit;
    }
}

