<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use PDO;
use App\Core\Auth;
use App\Core\Crypto;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ExamRepository;
use App\Repositories\SubjectRepository;
use App\Repositories\ClassRepository;
use App\Services\TokenService;
use App\Services\AuditService;
use App\Services\ExamSusulanService;
use App\Services\TeacherScope;
use App\Services\QuestionFingerprint;
use DateTimeImmutable;
use DateTimeZone;

final class ExamController
{
    public function __construct(
        private PDO $db,
        private ExamRepository $exams,
        private SubjectRepository $subjects,
        private ClassRepository $classes,
        private TokenService $tokens,
        private AuditService $audit,
        private ExamSusulanService $susulan
    ) {}

    public function index(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        $page = max(1, (int)($request->query('page') ?? 1));
        $search = $request->query('search') ?: null;
        $subjectId = $request->query('subject_id') !== null && $request->query('subject_id') !== '' ? (int)$request->query('subject_id') : null;
        $status = $request->query('status') ?: null;

        $scopedSubjectIds = TeacherScope::subjectIds($this->db, (int)$user['id'], (string)$user['role']);

        $pagination = $this->exams->paginate($page, 12, $search, $subjectId, $status, null, $scopedSubjectIds);
        $examIds = array_values(array_map('intval', array_column($pagination['data'], 'id')));
        $tokenInfo = $this->activeTokenInfoBatch($examIds);
        foreach ($pagination['data'] as &$examRow) {
            $meta = $tokenInfo[(int)$examRow['id']] ?? null;
            $examRow['active_token'] = $meta['plain'] ?? null;
            $examRow['token_meta'] = $meta;
        }
        unset($examRow);

        // Rincian jumlah soal per tipe untuk kartu jadwal (mis. Pilgan 30 · Esai 5).
        $typeCounts = [];
        if ($examIds !== []) {
            $placeholders = implode(',', array_fill(0, count($examIds), '?'));
            $typeStmt = $this->db->prepare(
                "SELECT pq.exam_id, q.question_type, COUNT(*) AS qty
                 FROM exam_question_pool pq
                 JOIN questions q ON q.id = pq.question_id
                 WHERE pq.exam_id IN ({$placeholders})
                 GROUP BY pq.exam_id, q.question_type"
            );
            $typeStmt->execute($examIds);
            foreach ($typeStmt->fetchAll(PDO::FETCH_ASSOC) as $countRow) {
                $typeCounts[(int)$countRow['exam_id']][(string)$countRow['question_type']] = (int)$countRow['qty'];
            }
        }
        foreach ($pagination['data'] as &$examRow) {
            $counts = $typeCounts[(int)$examRow['id']] ?? [];
            if ($counts !== []) {
                uksort($counts, static function (string $a, string $b): int {
                    return (\App\Support\QuestionTypes::SORT_ORDER[$a] ?? 99)
                        <=> (\App\Support\QuestionTypes::SORT_ORDER[$b] ?? 99);
                });
            }
            $examRow['question_type_counts'] = $counts;
        }
        unset($examRow);

        $allSubjects = $this->subjects->allActive();
        if ($scopedSubjectIds !== null) {
            $allSubjects = array_values(array_filter(
                $allSubjects,
                static fn (array $s): bool => in_array((int)$s['id'], $scopedSubjectIds, true)
            ));
        }

        Response::view('admin/exams/index', [
            'user' => $user,
            'exams' => $pagination['data'],
            'pagination' => $pagination,
            'subjects' => $allSubjects,
            'classes' => $this->classes->allActive(),
            'filters' => [
                'search' => $search ?? '',
                'subject_id' => $subjectId ?? '',
                'status' => $status ?? '',
            ],
            'csrf' => Csrf::token(),
        ]);
    }

    public function showCreate(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $allSubjects = $this->subjects->allActive();
        $scopedSubjectIds = TeacherScope::subjectIds($this->db, (int)$user['id'], (string)$user['role']);
        if ($scopedSubjectIds !== null) {
            $allSubjects = array_values(array_filter(
                $allSubjects,
                static fn (array $s): bool => in_array((int)$s['id'], $scopedSubjectIds, true)
            ));
        }

        // Get active classes grouped by grade
        $clsStmt = $this->db->query("SELECT id, name, grade_level, academic_year FROM classes WHERE is_active = 1 ORDER BY grade_level ASC, name ASC");
        $allClasses = $clsStmt->fetchAll(PDO::FETCH_ASSOC);

        Response::view('admin/exams/create', [
            'user' => $user,
            'subjects' => $allSubjects,
            'classes' => $allClasses,
            'csrf' => Csrf::token(),
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $subjectId = (int)$request->input('subject_id');
        $title = trim((string)$request->input('title'));
        $durationMinutes = (int)$request->input('duration_minutes');
        $lateToleranceMinutes = $this->parseLateTolerance($request->input('late_tolerance_minutes'), 15);
        $opensAtRaw = trim((string)$request->input('opens_at'));
        $closesAtRaw = trim((string)$request->input('closes_at'));
        $randomizeQuestions = $request->input('randomize_questions') !== null ? 1 : 0;
        $randomizeOptions = $request->input('randomize_options') !== null ? 1 : 0;
        $showResult = $request->input('show_result') !== null ? 1 : 0;
        $proctorCamera = $request->input('proctor_camera') !== null ? 1 : 0;
        $maxTabWarnings = max(1, (int)($request->input('max_tab_warnings') ?: 3));
        $isPractice = $request->input('is_practice') !== null ? 1 : 0;
        $maxAttempts = max(1, (int)($request->input('max_attempts') ?: 1));
        $classIds = $this->sanitizeClassIds((array)($request->input('class_ids') ?? []));
        $scopedSubjectIds = TeacherScope::subjectIds($this->db, (int)$user['id'], (string)$user['role']);

        if ($subjectId <= 0 || $title === '' || $durationMinutes <= 0 || $opensAtRaw === '' || $closesAtRaw === '') {
            throw new HttpException(422, 'Data ujian tidak lengkap atau format tidak valid.');
        }
        $this->assertExamLimits($title, $durationMinutes, $maxTabWarnings, $maxAttempts);

        if ($scopedSubjectIds !== null && !in_array($subjectId, $scopedSubjectIds, true)) {
            throw new HttpException(403, 'Mapel ujian bukan mapel yang Anda ampu.');
        }
        $this->assertSubjectUsable($subjectId);

        // Validate time window
        $opensAt = $this->parseExamTime($opensAtRaw, 'waktu buka ujian');
        $closesAt = $this->parseExamTime($closesAtRaw, 'waktu selesai ujian');
        if ($closesAt <= $opensAt) {
            throw new HttpException(422, 'Waktu selesai ujian (closes_at) harus lebih besar daripada waktu buka (opens_at).');
        }

        // Check if duration exceeds the time window
        $windowSeconds = $closesAt->getTimestamp() - $opensAt->getTimestamp();
        if (($durationMinutes * 60) > $windowSeconds) {
            throw new HttpException(422, 'Durasi ujian tidak boleh melebihi rentang waktu buka hingga selesai ujian.');
        }

        $questionPool = $this->bankPool($subjectId, $classIds);

        $examId = $this->exams->create([
            'subject_id' => $subjectId,
            'created_by' => (int)$user['id'],
            'title' => $title,
            'status' => 'draft',
            'opens_at' => $opensAt->format('Y-m-d H:i:s'),
            'closes_at' => $closesAt->format('Y-m-d H:i:s'),
            'duration_minutes' => $durationMinutes,
            'late_tolerance_minutes' => $lateToleranceMinutes,
            'randomize_questions' => $randomizeQuestions,
            'randomize_options' => $randomizeOptions,
            'show_result' => $showResult,
            'max_tab_warnings' => $maxTabWarnings,
            'proctor_camera' => $proctorCamera,
            'is_practice' => $isPractice,
            'max_attempts' => $maxAttempts,
        ], $classIds, $questionPool);

        $issuedToken = $this->tokens->issue($examId, (int)$user['id'], null, null);

        $this->audit->log('exams.create', 'exams', $examId, [
            'title' => $title,
            'subject_id' => $subjectId,
            'question_count' => count($questionPool),
        ]);
        $this->audit->log('tokens.issue', 'exams', $examId, ['source' => 'exam_create']);

        $_SESSION['flash_success'] = "Jadwal '{$title}' dibuat sebagai draft. Token: {$issuedToken}. " . count($questionPool) . ' soal tersinkron dari Bank Soal.';
        Response::redirect('/admin/exams');
    }

    /**
     * Perluas daftar kelas peserta ke seluruh kelas sejajar (jenjang dan
     * tahun ajaran sama). Kelas tanpa jenjang/tahun ajaran tidak diperluas
     * agar tidak mencampur lingkup akademik yang berbeda.
     *
     * @param array<int, int> $classIds
     * @return array<int, int>
     */
    private function parallelClassIds(array $classIds): array
    {
        $pool = array_values(array_unique($classIds));
        $placeholders = implode(',', array_fill(0, count($pool), '?'));
        $stmt = $this->db->prepare(
            "SELECT DISTINCT c2.id
             FROM classes c1
             JOIN classes c2 ON c2.grade_level = c1.grade_level AND c2.academic_year = c1.academic_year
             WHERE c1.id IN ({$placeholders})
               AND c1.grade_level > 0
               AND c1.academic_year <> ''"
        );
        $stmt->execute($pool);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $siblingId) {
            $pool[] = (int)$siblingId;
        }

        $pool = array_values(array_unique($pool));
        sort($pool, SORT_NUMERIC);

        return $pool;
    }

    /**
     * Ambil soal aktif Bank Soal untuk mapel dan kelas yang dipilih saat jadwal dibuat.
     * Kelas 0 berarti folder Umum, jadi ikut tersinkron untuk setiap kelas ujian.
     * Soal yang isinya sama di beberapa kelas, misalnya XII A dan XII B, hanya
     * diambil satu kali supaya tidak berlipat di jadwal kelas 12.
     *
     * @param array<int, int> $classIds
     * @return array<int, array{question_id:int, points:?float}>
     */
    private function bankPool(int $subjectId, array $classIds): array
    {
        $where = 'subject_id = ? AND is_active = 1';
        $params = [$subjectId];

        if ($classIds !== []) {
            // Kelas sejajar (jenjang + tahun ajaran sama, misalnya XII A dan
            // XII B) berbagi satu kumpulan soal: soal yang tersimpan di
            // salah satu rombel ikut terpakai, sehingga rombel lain tidak
            // pernah mendapat paket kosong hanya karena impor dilakukan sekali.
            $poolClassIds = $this->parallelClassIds($classIds);
            $placeholders = implode(',', array_fill(0, count($poolClassIds), '?'));
            $where .= " AND (class_id IS NULL OR class_id = 0 OR class_id IN ({$placeholders}))";
            $params = [...$params, ...$poolClassIds];
        }

        $stmt = $this->db->prepare(
            "SELECT id, question_type, question_text, default_points
             FROM questions WHERE {$where} ORDER BY class_id ASC, id ASC"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $optionsByQuestion = QuestionFingerprint::optionsByQuestion($this->db, array_map(
            static fn (array $row): int => (int)$row['id'],
            $rows
        ));

        $pool = [];
        $seen = [];
        foreach ($rows as $row) {
            $fingerprint = QuestionFingerprint::of($row, $optionsByQuestion[(int)$row['id']] ?? []);
            if (isset($seen[$fingerprint])) {
                continue;
            }
            $seen[$fingerprint] = true;

            $points = $row['default_points'] === null ? null : round((float)$row['default_points'], 2);
            $pool[] = ['question_id' => (int)$row['id'], 'points' => $points];
        }

        return $pool;
    }

    private function activeTokenInfoBatch(array $examIds): array
    {
        $examIds = array_values(array_unique(array_filter(
            array_map('intval', $examIds),
            static fn(int $id): bool => $id > 0
        )));
        if ($examIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($examIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT id, exam_id, token_encrypted, expires_at, usage_limit, usage_count
             FROM exam_tokens
             WHERE exam_id IN ({$placeholders}) AND status = 'active'
               AND (expires_at IS NULL OR expires_at > NOW())
               AND (usage_limit IS NULL OR usage_count < usage_limit)
             ORDER BY exam_id ASC, id DESC"
        );
        $stmt->execute($examIds);

        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $examId = (int)$row['exam_id'];
            if (isset($out[$examId])) {
                continue;
            }
            $out[$examId] = [
                'plain' => Crypto::decrypt($row['token_encrypted'] ?: null),
                'expires_at' => $row['expires_at'] !== null ? (string)$row['expires_at'] : null,
                'usage_limit' => $row['usage_limit'] !== null ? (int)$row['usage_limit'] : null,
                'usage_count' => (int)$row['usage_count'],
            ];
        }

        return $out;
    }

    public function showEdit(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $exam = $this->exams->find((int)$id);

        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        TeacherScope::assertExamAccess($this->db, (int)$exam['id'], (int)$user['id'], (string)$user['role']);

        $allSubjects = $this->subjects->allActive();
        $scopedSubjectIds = TeacherScope::subjectIds($this->db, (int)$user['id'], (string)$user['role']);
        if ($scopedSubjectIds !== null) {
            $allSubjects = array_values(array_filter(
                $allSubjects,
                static fn (array $s): bool => in_array((int)$s['id'], $scopedSubjectIds, true)
            ));
        }
        // Mapel yang sudah dipakai ujian tetap perlu tampil walau sudah nonaktif,
        // supaya menyimpan form tidak mengganti subject_id secara diam-diam.
        $currentSubject = $this->subjectForEdit((int)$exam['subject_id']);
        if ($currentSubject !== null && (int)$currentSubject['is_active'] !== 1) {
            $knownSubjectIds = array_map('intval', array_column($allSubjects, 'id'));
            if (!in_array((int)$currentSubject['id'], $knownSubjectIds, true)
                && ($scopedSubjectIds === null || in_array((int)$currentSubject['id'], $scopedSubjectIds, true))
            ) {
                $allSubjects[] = $currentSubject;
            }
        }

        $clsStmt = $this->db->query("SELECT id, name, grade_level, academic_year, is_active FROM classes WHERE is_active = 1 ORDER BY grade_level ASC, name ASC");
        $allClasses = $clsStmt->fetchAll(PDO::FETCH_ASSOC);
        $inactiveClassStmt = $this->db->prepare(
            "SELECT c.id, c.name, c.grade_level, c.academic_year, c.is_active
             FROM classes c
             JOIN exam_classes ec ON ec.class_id = c.id
             WHERE ec.exam_id = ? AND c.is_active = 0
             ORDER BY c.grade_level ASC, c.name ASC"
        );
        $inactiveClassStmt->execute([(int)$exam['id']]);
        $knownClassIds = array_map('intval', array_column($allClasses, 'id'));
        foreach ($inactiveClassStmt->fetchAll(PDO::FETCH_ASSOC) as $class) {
            if (!in_array((int)$class['id'], $knownClassIds, true)) {
                $allClasses[] = $class;
                $knownClassIds[] = (int)$class['id'];
            }
        }

        $zone = new DateTimeZone('Asia/Jakarta');
        $now = new DateTimeImmutable('now', $zone);
        // Default "Buka sampai": akhir hari ini; kalau sudah lewat, pakai durasi ujian + buffer.
        $susulanDefaultUntil = $now->setTime(23, 59);
        if ($susulanDefaultUntil <= $now) {
            $susulanDefaultUntil = $now->modify('+' . max(60, (int)$exam['duration_minutes'] + 15) . ' minutes');
        }
        // Jangan pernah menawarkan waktu yang lebih pendek dari jendela ujian yang masih terbuka.
        $currentCloses = new DateTimeImmutable((string)$exam['closes_at'], $zone);
        if ($currentCloses > $susulanDefaultUntil) {
            $susulanDefaultUntil = $currentCloses;
        }
        $susulanResultKey = 'susulan_result_' . (int)$exam['id'];
        $susulanResult = $_SESSION[$susulanResultKey] ?? null;
        unset($_SESSION[$susulanResultKey]);

        Response::view('admin/exams/edit', [
            'user' => $user,
            'exam' => $exam,
            'subjects' => $allSubjects,
            'classes' => $allClasses,
            'participants' => $this->exams->participants((int)$exam['id']),
            'susulan_default_until' => $susulanDefaultUntil->format('Y-m-d\TH:i'),
            'susulan_result' => $susulanResult,
            'csrf' => Csrf::token(),
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $exam = $this->exams->find((int)$id);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        TeacherScope::assertExamAccess($this->db, (int)$exam['id'], (int)$user['id'], (string)$user['role']);

        $activeSessions = (int)($exam['active_sessions_count'] ?? 0);
        $finishedSessions = (int)($exam['finished_sessions_count'] ?? 0);
        $isPublished = (string)($exam['status'] ?? '') === 'published';

        $closesAtRaw = trim((string)$request->input('closes_at'));
        if ($closesAtRaw === '') {
            throw new HttpException(422, 'Waktu selesai ujian wajib diisi.');
        }
        $closesAt = $this->parseExamTime($closesAtRaw, 'waktu selesai ujian');
        $currentTolerance = max(0, (int)($exam['late_tolerance_minutes'] ?? 0));
        $lateTolerance = $this->parseLateTolerance($request->input('late_tolerance_minutes'), $currentTolerance);

        if ($isPublished) {
            $currentCloses = new DateTimeImmutable((string)$exam['closes_at'], new DateTimeZone('Asia/Jakarta'));
            if ($closesAt < $currentCloses) {
                throw new HttpException(422, 'Waktu selesai ujian yang sudah diterbitkan hanya boleh diperpanjang, tidak boleh dipercepat.');
            }
            if ($lateTolerance < $currentTolerance) {
                throw new HttpException(422, 'Toleransi keterlambatan ujian yang sudah diterbitkan hanya boleh ditambah, tidak boleh dikurangi.');
            }

            $structuralChanges = $this->publishedStructuralChanges($request, $exam);
            if ($structuralChanges !== []) {
                if ($activeSessions > 0) {
                    throw new HttpException(409, 'Konfigurasi struktural ujian tidak dapat diubah karena sedang ada peserta yang mengerjakan ujian (sesi aktif). Hanya waktu selesai dan toleransi keterlambatan yang boleh diperpanjang.');
                }
                throw new HttpException(422, 'Ujian yang sudah diterbitkan terkunci untuk perubahan struktural (' . implode(', ', $structuralChanges) . '). Ubah status ujian menjadi Draft terlebih dahulu, lalu edit dan publikasikan kembali. Jika ujian sudah memiliki riwayat sesi selesai, buat salinan ujian baru.');
            }

            $closeChanged = $closesAt != $currentCloses;
            $toleranceChanged = $lateTolerance !== $currentTolerance;
            if (!$closeChanged && !$toleranceChanged) {
                $_SESSION['flash_success'] = 'Tidak ada perubahan waktu selesai atau toleransi keterlambatan ujian.';
                Response::redirect('/admin/exams');
            }

            $changes = [];
            if ($closeChanged) {
                $changes['closes_at'] = $closesAt->format('Y-m-d H:i:s');
            }
            if ($toleranceChanged) {
                $changes['late_tolerance_minutes'] = $lateTolerance;
            }
            $this->exams->update((int)$id, $changes);
            if ($closeChanged) {
                $this->audit->log('exams.extend_close', 'exams', (int)$id, [
                    'from_closes_at' => $currentCloses->format('Y-m-d H:i:s'),
                    'to_closes_at' => $closesAt->format('Y-m-d H:i:s'),
                    'active_sessions_count' => $activeSessions,
                ]);
            }
            if ($toleranceChanged) {
                $this->audit->log('exams.extend_late_tolerance', 'exams', (int)$id, [
                    'from_late_tolerance_minutes' => $currentTolerance,
                    'to_late_tolerance_minutes' => $lateTolerance,
                    'active_sessions_count' => $activeSessions,
                ]);
            }

            $_SESSION['flash_success'] = $toleranceChanged && !$closeChanged
                ? 'Toleransi keterlambatan diperpanjang menjadi ' . $lateTolerance . ' menit. Konfigurasi struktural ujian terbit tetap terkunci.'
                : 'Waktu selesai ujian diperpanjang. Konfigurasi struktural ujian terbit tetap terkunci.';
            Response::redirect('/admin/exams');
        }

        if ($activeSessions > 0) {
            throw new HttpException(409, 'Konfigurasi ujian tidak dapat diubah karena sedang ada peserta yang mengerjakan ujian (sesi aktif).');
        }
        if ($finishedSessions > 0) {
            throw new HttpException(422, 'Ujian ini sudah memiliki riwayat sesi selesai sehingga konfigurasi struktural tidak dapat diubah. Buat salinan ujian baru jika Anda perlu membuat versi berbeda.');
        }

        $subjectId = (int)$request->input('subject_id');
        $title = trim((string)$request->input('title'));
        $durationMinutes = (int)$request->input('duration_minutes');
        $opensAtRaw = trim((string)$request->input('opens_at'));
        $randomizeQuestions = $request->input('randomize_questions') !== null ? 1 : 0;
        $randomizeOptions = $request->input('randomize_options') !== null ? 1 : 0;
        $showResult = $request->input('show_result') !== null ? 1 : 0;
        $proctorCamera = $request->input('proctor_camera') !== null ? 1 : 0;
        $maxTabWarnings = max(1, (int)($request->input('max_tab_warnings') ?: 3));
        $isPractice = $request->input('is_practice') !== null ? 1 : 0;
        $maxAttempts = max(1, (int)($request->input('max_attempts') ?: 1));
        $classIds = $this->sanitizeClassIds((array)($request->input('class_ids') ?? []), (int)$id);

        if ($subjectId <= 0 || $title === '' || $durationMinutes <= 0 || $opensAtRaw === '') {
            throw new HttpException(422, 'Data ujian tidak lengkap atau format tidak valid.');
        }
        $this->assertExamLimits($title, $durationMinutes, $maxTabWarnings, $maxAttempts);

        $scopedSubjectIds = TeacherScope::subjectIds($this->db, (int)$user['id'], (string)$user['role']);
        if ($scopedSubjectIds !== null && !in_array($subjectId, $scopedSubjectIds, true)) {
            throw new HttpException(403, 'Mapel ujian bukan mapel yang Anda ampu.');
        }
        $this->assertSubjectUsable($subjectId, (int)$exam['subject_id']);

        $opensAt = $this->parseExamTime($opensAtRaw, 'waktu buka ujian');
        if ($closesAt <= $opensAt) {
            throw new HttpException(422, 'Waktu selesai ujian (closes_at) harus lebih besar daripada waktu buka (opens_at).');
        }

        $windowSeconds = $closesAt->getTimestamp() - $opensAt->getTimestamp();
        if (($durationMinutes * 60) > $windowSeconds) {
            throw new HttpException(422, 'Durasi ujian tidak boleh melebihi rentang waktu buka hingga selesai ujian.');
        }

        $subjectChanged = (int)$exam['subject_id'] !== $subjectId;
        // Mapel berubah = bank soal lama tidak berlaku; repository menghapus
        // pool lama, jadi sinkronkan ulang dari mapel baru agar jadwal tidak
        // menyimpan bank kosong tanpa pemberitahuan.
        $questionPool = $subjectChanged ? $this->bankPool($subjectId, $classIds) : null;

        $this->exams->update((int)$id, [
            'subject_id' => $subjectId,
            'title' => $title,
            'duration_minutes' => $durationMinutes,
            'late_tolerance_minutes' => $lateTolerance,
            'opens_at' => $opensAt->format('Y-m-d H:i:s'),
            'closes_at' => $closesAt->format('Y-m-d H:i:s'),
            'randomize_questions' => $randomizeQuestions,
            'randomize_options' => $randomizeOptions,
            'show_result' => $showResult,
            'max_tab_warnings' => $maxTabWarnings,
            'proctor_camera' => $proctorCamera,
            'is_practice' => $isPractice,
            'max_attempts' => $maxAttempts,
        ], $classIds, $questionPool);

        $this->audit->log('exams.update', 'exams', (int)$id, [
            'title' => $title,
            'subject_id' => $subjectId,
        ]);
        if ($subjectChanged) {
            $this->audit->log('exams.pool_cleared', 'exams', (int)$id, [
                'from_subject_id' => (int)$exam['subject_id'],
                'to_subject_id' => $subjectId,
            ]);
        }

        if ($subjectChanged) {
            $count = count($questionPool ?? []);
            $_SESSION['flash_success'] = $count > 0
                ? "Mata pelajaran ujian diubah. Bank soal disinkronkan ulang: {$count} soal dari mapel baru. Periksa Alokasi Bank Soal bila perlu penyesuaian."
                : 'Mata pelajaran ujian diubah, tetapi belum ada soal aktif di mapel baru untuk kelas peserta. Tambahkan soal melalui Alokasi Bank Soal sebelum menerbitkan ujian.';
        } else {
            $_SESSION['flash_success'] = 'Konfigurasi ujian diperbarui. Kelola token melalui menu Token Ujian.';
        }
        Response::redirect('/admin/exams');
    }

    /**
     * Buka susulan: perpanjang jendela ujian, terbitkan token, dan buka kembali
     * sesi siswa terpilih dalam satu aksi (dipakai saat ujian sudah lewat hari).
     */
    public function openSusulan(Request $request, string $id): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $examId = (int)$id;
        $exam = $this->exams->find($examId);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }
        TeacherScope::assertExamAccess($this->db, $examId, (int)$user['id'], (string)$user['role']);

        $sessionIds = (array)($request->input('session_ids') ?? []);
        $result = $this->susulan->open(
            $examId,
            (int)$user['id'],
            trim((string)$request->input('susulan_until')),
            $request->input('issue_token') !== null,
            $this->parseUsageLimit($request->input('token_usage_limit')),
            $sessionIds,
            (string)$request->input('reset_mode', 'lanjut')
        );

        $closeLabel = \App\Core\LocalTime::format($result['closes_at']);
        $parts = [
            $result['extended']
                ? 'jendela ujian diperpanjang sampai ' . $closeLabel
                : 'jendela ujian sudah terbuka sampai ' . $closeLabel,
        ];
        if ($result['token'] !== null) {
            $parts[] = 'token susulan ' . $result['token'];
        }
        if ($result['resumed'] > 0) {
            $parts[] = $result['resumed'] . ' sesi dilanjutkan dari jawaban terakhir';
        }
        if ($result['restarted'] > 0) {
            $parts[] = $result['restarted'] . ' sesi diulang dari nol';
        }
        if ($result['skipped'] !== []) {
            $detail = [];
            foreach ($result['skipped'] as $label => $count) {
                $detail[] = $count . ' ' . $label;
            }
            $parts[] = 'dilewati: ' . implode(', ', $detail);
        }

        $_SESSION['susulan_result_' . $examId] = [
            'token' => $result['token'],
            'closes_at' => $result['closes_at'],
            'extended' => $result['extended'],
            'resumed' => $result['resumed'],
            'restarted' => $result['restarted'],
            'skipped' => $result['skipped'],
        ];
        if ($result['token'] !== null) {
            $_SESSION['new_token_' . $examId] = $result['token'];
        }
        $_SESSION['flash_success'] = 'Buka susulan selesai: ' . implode('; ', $parts) . '.';

        Response::redirect('/admin/exams/' . $examId . '/edit');
    }

    /**
     * Label kelas untuk baris soal: "Umum" tanpa kelas, nama jenjang
     * romawi (XII) untuk kelas berjenjang, atau nama kelas bila tanpa jenjang.
     *
     * @param array<string, mixed> $row
     */
    private function questionClassLabel(array $row): string
    {
        $classId = (int)($row['class_id'] ?? 0);
        if ($classId <= 0) {
            return 'Umum';
        }
        $grade = (int)($row['grade_level'] ?? 0);
        if ($grade > 0) {
            return \App\Support\GradeLabel::roman($grade);
        }

        return (string)($row['class_name'] ?? '-');
    }

    public function showQuestions(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $exam = $this->exams->find((int)$id);

        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        TeacherScope::assertExamAccess($this->db, (int)$exam['id'], (int)$user['id'], (string)$user['role']);

        // Available questions from bank for this subject. Label kelas memakai
        // nama jenjang (XII) untuk kelas sejajar, konsisten dengan menu Bank Soal.
        $qStmt = $this->db->prepare(
            "SELECT q.id, q.question_type, q.question_text, q.difficulty, q.default_points, q.created_at,
                    q.class_id, c.name AS class_name, c.grade_level,
                    u.full_name AS creator_name
             FROM questions q
             JOIN users u ON u.id = q.created_by
             LEFT JOIN classes c ON c.id = q.class_id
             WHERE q.subject_id = ? AND q.is_active = 1
             ORDER BY q.id DESC"
        );
        $qStmt->execute([$exam['subject_id']]);
        $availableQuestions = $qStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($availableQuestions as &$row) {
            $row['class_label'] = $this->questionClassLabel($row);
        }
        unset($row);

        Response::view('admin/exams/questions', [
            'user' => $user,
            'exam' => $exam,
            'availableQuestions' => $availableQuestions,
            'poolIds' => $exam['pool_question_ids'] ?? [],
            'csrf' => Csrf::token(),
        ]);
    }

    public function updateQuestions(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $exam = $this->exams->find((int)$id);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        TeacherScope::assertExamAccess($this->db, (int)$exam['id'], (int)$user['id'], (string)$user['role']);

        $activeSessions = (int)($exam['active_sessions_count'] ?? 0);
        $finishedSessions = (int)($exam['finished_sessions_count'] ?? 0);
        $status = (string)($exam['status'] ?? 'draft');

        if ($activeSessions > 0) {
            throw new HttpException(409, 'Kumpulan soal ujian tidak dapat diubah karena sedang ada peserta yang aktif mengerjakan.');
        }
        if ($finishedSessions > 0) {
            throw new HttpException(422, 'Ujian ini sudah memiliki riwayat sesi selesai sehingga kumpulan soal tidak dapat diubah. Buat salinan ujian baru jika Anda perlu versi soal berbeda.');
        }
        if ($status === 'published') {
            throw new HttpException(422, 'Kumpulan soal ujian yang sudah diterbitkan tidak dapat diubah langsung. Ubah status ujian menjadi Draft terlebih dahulu, lalu edit dan publikasikan kembali.');
        }

        $selectedIds = array_values(array_unique(array_filter(
            array_map('intval', (array)($request->input('question_ids') ?? [])),
            static fn (int $qid): bool => $qid > 0
        )));

        if ((string)($exam['status'] ?? '') === 'published' && $selectedIds === []) {
            throw new HttpException(422, 'Ujian yang sudah diterbitkan harus memiliki minimal 1 butir soal. Tambahkan soal, atau ubah status ujian ke Draft/Arsip terlebih dahulu sebelum mengosongkan bank soal ujian.');
        }

        $customPoints = (array)($request->input('points') ?? []);

        // UI hanya menawarkan soal aktif pada mapel ujian; terapkan juga di server
        // agar request yang dimanipulasi tidak memasukkan soal mapel lain.
        if ($selectedIds !== []) {
            $in = implode(',', array_fill(0, count($selectedIds), '?'));
            $check = $this->db->prepare(
                "SELECT COUNT(*) FROM questions WHERE id IN ({$in}) AND subject_id = ? AND is_active = 1"
            );
            $check->execute([...$selectedIds, (int)$exam['subject_id']]);
            if ((int)$check->fetchColumn() !== count($selectedIds)) {
                throw new HttpException(422, 'Soal yang dipilih harus aktif dan sesuai dengan mata pelajaran ujian.');
            }
        }

        $pool = [];
        foreach ($selectedIds as $qid) {
            $pts = null;
            if (isset($customPoints[$qid]) && $customPoints[$qid] !== '') {
                if (!is_numeric($customPoints[$qid]) || !is_finite((float)$customPoints[$qid])) {
                    throw new HttpException(422, 'Poin soal harus berupa angka.');
                }
                $pts = round((float)$customPoints[$qid], 2);
                if ($pts < 0 || $pts > 99999.99) {
                    throw new HttpException(422, 'Poin soal harus antara 0 dan 99999.99.');
                }
            }
            $pool[] = [
                'question_id' => $qid,
                'points' => $pts,
            ];
        }

        $this->exams->update((int)$id, [], null, $pool);

        $this->audit->log('exams.update_pool', 'exams', (int)$id, [
            'question_count' => count($pool),
        ]);

        $_SESSION['flash_success'] = 'Bank soal ujian diperbarui (' . count($pool) . ' soal terpasang).';
        Response::redirect("/admin/exams/{$id}/questions");
    }

    public function showTokens(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $exam = $this->exams->find((int)$id);

        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        // Scope guru: token ujian hanya boleh dilihat oleh pengampu mapelnya.
        TeacherScope::assertExamAccess($this->db, (int)$id, (int)$user['id'], (string)$user['role']);

        $this->tokens->refreshExpired((int)$id);
        $tokens = $this->tokens->listByExam((int)$id);
        $newPlainToken = $_SESSION['new_token_' . $id] ?? null;
        unset($_SESSION['new_token_' . $id]);

        Response::view('admin/exams/tokens', [
            'user' => $user,
            'exam' => $exam,
            'tokens' => $tokens,
            'newPlainToken' => $newPlainToken,
            'csrf' => Csrf::token(),
        ]);
    }

    public function issueToken(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $exam = $this->exams->find((int)$id);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }
        TeacherScope::assertExamAccess($this->db, (int)$id, (int)$user['id'], (string)$user['role']);

        $expiresAtRaw = trim((string)$request->input('expires_at'));
        $usageLimit = $this->parseUsageLimit($request->input('usage_limit'));

        $expiresAt = TokenService::parseLocal($expiresAtRaw);

        $plain = $this->tokens->issue((int)$id, (int)$user['id'], $expiresAt, $usageLimit);

        $this->audit->log('tokens.issue', 'exams', (int)$id, [
            'expires_at' => $expiresAt,
            'usage_limit' => $usageLimit,
        ]);

        $_SESSION['new_token_' . $id] = $plain;
        $_SESSION['flash_success'] = 'Token baru diterbitkan. Segera bagikan ke peserta.';
        Response::redirect('/admin/exams');
    }

    public function rotateToken(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $exam = $this->exams->find((int)$id);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }
        TeacherScope::assertExamAccess($this->db, (int)$id, (int)$user['id'], (string)$user['role']);

        $expiresAtRaw = trim((string)$request->input('expires_at'));
        $usageLimit = $this->parseUsageLimit($request->input('usage_limit'));

        $expiresAt = TokenService::parseLocal($expiresAtRaw);

        $plain = $this->tokens->rotate((int)$id, (int)$user['id'], $expiresAt, $usageLimit);

        $this->audit->log('tokens.rotate', 'exams', (int)$id);

        $_SESSION['new_token_' . $id] = $plain;
        $_SESSION['flash_success'] = 'Token lama dicabut, token baru diterbitkan.';
        Response::redirect('/admin/exams');
    }

    public function revokeToken(Request $request, string $id, string $tokenId): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $exam = $this->exams->find((int)$id);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }
        TeacherScope::assertExamAccess($this->db, (int)$exam['id'], (int)$user['id'], (string)$user['role']);

        if (!$this->tokens->revoke((int)$tokenId, (int)$id)) {
            throw new HttpException(404, 'Token tidak ditemukan pada ujian ini.');
        }

        $this->audit->log('tokens.revoke', 'exams', (int)$id, ['token_id' => $tokenId]);

        $_SESSION['flash_success'] = 'Token dicabut; peserta tidak dapat menggunakannya lagi.';
        Response::redirect("/admin/exams/{$id}/tokens");
    }

    public function updateStatus(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $exam = $this->exams->find((int)$id);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        TeacherScope::assertExamAccess($this->db, (int)$exam['id'], (int)$user['id'], (string)$user['role']);

        $targetStatus = (string)$request->input('status');
        if (!in_array($targetStatus, ['draft', 'published', 'archived'], true)) {
            throw new HttpException(422, 'Status tujuan tidak valid.');
        }

        $activeSessions = (int)($exam['active_sessions_count'] ?? 0);
        $finishedSessions = (int)($exam['finished_sessions_count'] ?? 0);
        $currentStatus = (string)($exam['status'] ?? 'draft');

        if (in_array($targetStatus, ['archived', 'draft'], true) && $activeSessions > 0) {
            throw new HttpException(422, 'Status ujian tidak dapat diubah karena masih ada peserta yang sedang mengerjakan.');
        }

        if ($targetStatus === 'draft' && $currentStatus === 'published' && $finishedSessions > 0) {
            throw new HttpException(422, 'Ujian yang sudah memiliki riwayat sesi selesai tidak boleh dikembalikan ke Draft karena dapat merusak integritas riwayat. Gunakan fitur Arsip atau buat salinan ujian baru.');
        }

        // Pre-publication business checks
        if ($targetStatus === 'published') {
            if ((int)$exam['questions_count'] === 0) {
                throw new HttpException(422, 'Ujian tidak dapat dipublikasikan karena bank soal ujian masih kosong. Tambahkan minimal 1 butir soal.');
            }
            if ((int)$exam['classes_count'] === 0) {
                throw new HttpException(422, 'Ujian tidak dapat dipublikasikan karena belum ada kelas peserta yang ditetapkan.');
            }
            $this->tokens->refreshExpired((int)$id);
            if (!$this->tokens->hasUsableToken((int)$id)) {
                throw new HttpException(422, 'Ujian tidak dapat dipublikasikan karena belum ada token aktif. Terbitkan token terlebih dahulu.');
            }
            $closesAt = new DateTimeImmutable((string)$exam['closes_at'], new DateTimeZone('Asia/Jakarta'));
            $tolerance = max(0, (int)($exam['late_tolerance_minutes'] ?? 0));
            $startDeadline = $closesAt->modify('+' . $tolerance . ' minutes');
            if ($startDeadline <= new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'))) {
                throw new HttpException(422, 'Ujian tidak dapat dipublikasikan karena jendela waktu ujian sudah berakhir.');
            }
        }

        $this->exams->updateStatus((int)$id, $targetStatus);

        $this->audit->log('exams.status_change', 'exams', (int)$id, [
            'from' => $exam['status'],
            'to' => $targetStatus,
        ]);

        $_SESSION['flash_success'] = "Status ujian menjadi '" . strtoupper($targetStatus) . "'.";
        Response::redirect('/admin/exams');
    }

    public function delete(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $exam = $this->exams->find((int)$id);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        TeacherScope::assertExamAccess($this->db, (int)$exam['id'], (int)$user['id'], (string)$user['role']);

        $force = (string)$request->input('force') === '1';
        if ($force && (string)$user['role'] !== 'admin') {
            throw new HttpException(403, 'Hapus paksa hanya untuk administrator.');
        }

        $hasExecutionHistory = (int)($exam['sessions_count'] ?? 0) > 0;
        $isPublished = (string)($exam['status'] ?? '') === 'published';
        if ($force && ($isPublished || $hasExecutionHistory)) {
            throw new HttpException(422, 'Hapus paksa dinonaktifkan untuk ujian yang sudah diterbitkan atau memiliki riwayat pengerjaan. Gunakan fitur Arsip agar data ujian, jawaban, dan nilai tetap aman.');
        }

        $result = $force
            ? $this->exams->forceDelete((int)$id)
            : $this->exams->deleteOrArchive((int)$id);

        $this->audit->log('exams.delete', 'exams', (int)$id, [
            'action' => $result,
            'force' => $force,
            'title' => (string)$exam['title'],
        ]);

        if ($result === 'force_deleted') {
            $_SESSION['flash_success'] = 'Jadwal beserta seluruh sesi, jawaban, nilai, dan token peserta dihapus permanen.';
        } elseif ($result === 'archived') {
            $_SESSION['flash_success'] = 'Ujian memiliki riwayat peserta; status diubah ke arsip demi integritas data.';
        } else {
            $_SESSION['flash_success'] = 'Ujian dihapus permanen.';
        }

        Response::redirect('/admin/exams');
    }

    /**
     * @param array<mixed> $raw
     * @return int[]
     */
    private function sanitizeClassIds(array $raw, ?int $examId = null): array
    {
        $ids = [];
        foreach ($raw as $value) {
            if (!is_scalar($value) || !ctype_digit((string)$value) || (int)$value <= 0) {
                throw new HttpException(422, 'Kelas peserta tidak valid.');
            }
            $ids[] = (int)$value;
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT id, is_active FROM classes WHERE id IN ({$in})");
        $stmt->execute($ids);
        $activeById = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $activeById[(int)$row['id']] = (int)$row['is_active'] === 1;
        }

        $attached = [];
        if ($examId !== null && $examId > 0) {
            $attachedStmt = $this->db->prepare('SELECT class_id FROM exam_classes WHERE exam_id = ?');
            $attachedStmt->execute([$examId]);
            $attached = array_map('intval', $attachedStmt->fetchAll(PDO::FETCH_COLUMN));
        }

        foreach ($ids as $id) {
            $isActive = $activeById[$id] ?? null;
            if ($isActive === null || ($isActive === false && !in_array($id, $attached, true))) {
                throw new HttpException(422, 'Kelas peserta tidak ditemukan atau tidak aktif.');
            }
        }

        return $ids;
    }

    private function assertExamLimits(string $title, int $durationMinutes, int $maxTabWarnings, int $maxAttempts): void
    {
        if (mb_strlen($title) > 180) {
            throw new HttpException(422, 'Judul ujian maksimal 180 karakter.');
        }
        if ($durationMinutes < 1 || $durationMinutes > 600) {
            throw new HttpException(422, 'Durasi ujian harus antara 1 dan 600 menit.');
        }
        if ($maxTabWarnings < 1 || $maxTabWarnings > 20) {
            throw new HttpException(422, 'Maksimal peringatan pindah tab adalah 20.');
        }
        if ($maxAttempts < 1 || $maxAttempts > 10) {
            throw new HttpException(422, 'Maksimal percobaan ujian adalah 10.');
        }
    }

    /**
     * Toleransi keterlambatan memperpanjang pintu masuk setelah Waktu Tutup.
     * Batas 60 menit menjaga agar tidak menggantikan perpanjangan jadwal;
     * nilai umumnya cukup 15-30 menit dan tetap dapat diatur per jadwal.
     */
    private function parseLateTolerance(mixed $raw, int $default = 15): int
    {
        if ($raw === null || $raw === '') {
            return $default;
        }
        if (!is_scalar($raw) || !ctype_digit((string)$raw)) {
            throw new HttpException(422, 'Toleransi keterlambatan harus berupa angka 0 sampai 60 menit.');
        }

        $minutes = (int)$raw;
        if ($minutes < 0 || $minutes > 60) {
            throw new HttpException(422, 'Toleransi keterlambatan harus antara 0 dan 60 menit.');
        }

        return $minutes;
    }

    private function parseUsageLimit(mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (!is_scalar($raw) || !ctype_digit((string)$raw) || (int)$raw < 1 || (int)$raw > 100000) {
            throw new HttpException(422, 'Batas pemakaian token harus antara 1 dan 100000.');
        }

        return (int)$raw;
    }

    /**
     * @return string[]
     */
    private function publishedStructuralChanges(Request $request, array $exam): array
    {
        $changes = [];

        $map = [
            'title' => trim((string)($exam['title'] ?? '')),
            'subject_id' => (int)($exam['subject_id'] ?? 0),
            'duration_minutes' => (int)($exam['duration_minutes'] ?? 0),
            'opens_at' => (new DateTimeImmutable((string)$exam['opens_at'], new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s'),
            'randomize_questions' => (int)($exam['randomize_questions'] ?? 0),
            'randomize_options' => (int)($exam['randomize_options'] ?? 0),
            'show_result' => (int)($exam['show_result'] ?? 0),
            'proctor_camera' => (int)($exam['proctor_camera'] ?? 0),
            'is_practice' => (int)($exam['is_practice'] ?? 0),
            'max_tab_warnings' => (int)($exam['max_tab_warnings'] ?? 0),
            'max_attempts' => (int)($exam['max_attempts'] ?? 1),
        ];

        $hasAnyStructuralField = false;
        foreach (['title','subject_id','duration_minutes','opens_at','randomize_questions','randomize_options','show_result','proctor_camera','is_practice','max_tab_warnings','max_attempts','class_ids'] as $field) {
            if ($request->input($field) !== null || $request->has($field)) {
                $hasAnyStructuralField = true;
                break;
            }
        }

        $incoming = [
            'title' => $request->input('title') !== null ? trim((string)$request->input('title')) : $map['title'],
            'subject_id' => $request->input('subject_id') !== null ? (int)$request->input('subject_id') : $map['subject_id'],
            'duration_minutes' => $request->input('duration_minutes') !== null ? (int)$request->input('duration_minutes') : $map['duration_minutes'],
            'opens_at' => $request->input('opens_at') !== null
                ? $this->parseExamTime(trim((string)$request->input('opens_at')), 'waktu buka ujian')->format('Y-m-d H:i:s')
                : $map['opens_at'],
            'randomize_questions' => $request->has('randomize_questions') ? 1 : ($request->input('randomize_questions') !== null || $hasAnyStructuralField ? 0 : $map['randomize_questions']),
            'randomize_options' => $request->has('randomize_options') ? 1 : ($request->input('randomize_options') !== null || $hasAnyStructuralField ? 0 : $map['randomize_options']),
            'show_result' => $request->has('show_result') ? 1 : ($request->input('show_result') !== null || $hasAnyStructuralField ? 0 : $map['show_result']),
            'proctor_camera' => $request->has('proctor_camera') ? 1 : ($request->input('proctor_camera') !== null || $hasAnyStructuralField ? 0 : $map['proctor_camera']),
            'is_practice' => $request->has('is_practice') ? 1 : ($request->input('is_practice') !== null || $hasAnyStructuralField ? 0 : $map['is_practice']),
            'max_tab_warnings' => $request->input('max_tab_warnings') !== null ? max(1, (int)$request->input('max_tab_warnings')) : $map['max_tab_warnings'],
            'max_attempts' => $request->input('max_attempts') !== null ? max(1, (int)$request->input('max_attempts')) : $map['max_attempts'],
        ];

        $labels = [
            'title' => 'nama ujian',
            'subject_id' => 'mata pelajaran',
            'duration_minutes' => 'durasi',
            'opens_at' => 'waktu buka',
            'randomize_questions' => 'pengacakan soal',
            'randomize_options' => 'pengacakan jawaban',
            'show_result' => 'pengaturan tampil nilai',
            'proctor_camera' => 'pengaturan proktor kamera',
            'is_practice' => 'mode latihan',
            'max_tab_warnings' => 'batas peringatan pindah tab',
            'max_attempts' => 'batas percobaan',
        ];

        foreach ($labels as $field => $label) {
            if (($incoming[$field] ?? null) !== ($map[$field] ?? null)) {
                $changes[] = $label;
            }
        }

        $currentClasses = array_values(array_unique(array_map('intval', (array)($exam['class_ids'] ?? []))));
        sort($currentClasses);
        $incomingClasses = array_values(array_unique(array_filter(array_map('intval', (array)($request->input('class_ids') ?? $currentClasses)), static fn(int $v): bool => $v > 0)));
        sort($incomingClasses);
        if ($currentClasses !== $incomingClasses) {
            $changes[] = 'kelas peserta';
        }

        return array_values(array_unique($changes));
    }

    private function subjectForEdit(int $subjectId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT s.id, s.code, s.name, s.curriculum_group, s.major_id, s.class_id, s.is_active,
                    m.name AS major_name, c.name AS class_name
             FROM subjects s
             LEFT JOIN majors m ON m.id = s.major_id
             LEFT JOIN classes c ON c.id = s.class_id
             WHERE s.id = ?
             LIMIT 1"
        );
        $stmt->execute([$subjectId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function assertSubjectUsable(int $subjectId, ?int $currentSubjectId = null): void
    {
        $stmt = $this->db->prepare('SELECT id, is_active FROM subjects WHERE id = ?');
        $stmt->execute([$subjectId]);
        $subject = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$subject) {
            throw new HttpException(422, 'Mata pelajaran ujian tidak ditemukan.');
        }
        if ((int)$subject['is_active'] !== 1 && $subjectId !== $currentSubjectId) {
            throw new HttpException(422, 'Mata pelajaran ujian tidak aktif.');
        }
    }

    /**
     * Parse datetime-local (Asia/Jakarta) menjadi waktu lokal yang siap disimpan.
     * TokenService::parseLocal menolak tanggal cacat agar request buruk menjadi 422.
     */
    private function parseExamTime(string $raw, string $label): DateTimeImmutable
    {
        $local = TokenService::parseLocal($raw, "Format {$label} tidak valid.");
        if ($local === null) {
            throw new HttpException(422, "{$label} wajib diisi.");
        }

        return new DateTimeImmutable($local, new DateTimeZone('Asia/Jakarta'));
    }
}

