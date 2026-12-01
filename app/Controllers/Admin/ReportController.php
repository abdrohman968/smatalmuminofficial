<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use PDO;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\LocalTime;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\GradingService;
use App\Services\ReportService;
use App\Services\TeacherScope;
use App\Repositories\ExamRepository;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class ReportController
{
    public function __construct(
        private PDO $db,
        private GradingService $grading,
        private ReportService $reports,
        private ExamRepository $exams
    ) {}

    public function indexAnalysis(Request $request): void
    {
        $this->renderExamPicker('analysis');
    }

    public function results(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        $page = max(1, (int)($request->query('page', 1) ?: 1));
        $pageData = $this->resultPage($request, $page, 25);

        Response::view('admin/reports/results', [
            'user' => $user,
            'rows' => $pageData['rows'],
            'pagination' => [
                'page' => $pageData['page'],
                'last_page' => $pageData['last_page'],
                'total' => $pageData['total'],
                'per_page' => $pageData['per_page'],
            ],
            'classes' => $this->db->query('SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC),
            'subjects' => $this->db->query('SELECT id, code, name FROM subjects WHERE is_active = 1 ORDER BY code ASC, name ASC')->fetchAll(PDO::FETCH_ASSOC),
            'recapExams' => $this->db->query(
                "SELECT e.id, e.title
                 FROM exams e
                 JOIN exam_sessions s ON s.exam_id = e.id
                 WHERE e.status IN ('published', 'archived')
                   AND e.is_practice = 0
                 GROUP BY e.id, e.title, e.opens_at
                 ORDER BY e.opens_at DESC, e.id DESC
                 LIMIT 50"
            )->fetchAll(PDO::FETCH_ASSOC),
            'filters' => [
                'search' => trim((string)$request->query('search', '')),
                'class_id' => (string)($request->query('class_id', '')),
                'subject_id' => (string)($request->query('subject_id', '')),
            ],
            'csrf' => Csrf::token(),
        ]);
    }

    public function exportResultsExcel(Request $request): void
    {
        Auth::requireRole('admin', 'teacher');

        $rows = $this->resultRows($request);

        $data = [['No', 'NIS', 'Nama Siswa', 'Kelas', 'Jurusan', 'Ujian', 'Mata Pelajaran', 'Nilai', 'Maks', 'Waktu Selesai']];
        foreach ($rows as $i => $row) {
            $data[] = [
                $i + 1,
                (string)$row['student_number'], // dipaksa teks agar nol depan tidak hilang
                $row['student_name'],
                $row['class_name'] ?? '-',
                $row['major_name'] ?? '-',
                $row['exam_title'],
                $row['subject_name'],
                $row['score'] !== null ? (float)$row['score'] : '-',
                $row['max_score'] !== null ? (float)$row['max_score'] : '-',
                LocalTime::format($row['submitted_at']),
            ];
        }

        // Kolom Nilai/Maks: angka. Kolom No selalu angka.
        $this->sendXlsx('hasil-ujian-' . date('Ymd-His') . '.xlsx', 'Hasil Ujian', $data, [1]);
    }

    public function exportResultsPdf(Request $request): void
    {
        Auth::requireRole('admin', 'teacher');

        $rows = $this->resultRows($request);

        $searchName = htmlspecialchars((string)($request->query('search', '')), ENT_QUOTES, 'UTF-8');
        $body = '';
        foreach ($rows as $i => $row) {
            $body .= '<tr>'
                . '<td style="text-align:center">' . ($i + 1) . '</td>'
                . '<td>' . htmlspecialchars((string)$row['student_number'], ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td><strong>' . htmlspecialchars((string)$row['student_name'], ENT_QUOTES, 'UTF-8') . '</strong></td>'
                . '<td>' . htmlspecialchars((string)($row['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td>' . htmlspecialchars((string)($row['major_name'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td>' . htmlspecialchars((string)$row['exam_title'], ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td style="text-align:right"><strong>' . ($row['score'] !== null ? number_format((float)$row['score'], 1) : '-') . '</strong></td>'
                . '<td>' . htmlspecialchars(LocalTime::format($row['submitted_at']), ENT_QUOTES, 'UTF-8') . '</td>'
                . '</tr>';
        }
        if ($body === '') {
            $body = '<tr><td colspan="8" style="text-align:center;color:#666">Belum ada hasil ujian.</td></tr>';
        }

        $school = htmlspecialchars((string)\App\Core\Settings::get('school_name', 'Sekolah'), ENT_QUOTES, 'UTF-8');
        $html = '<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
            body{font-family:DejaVu Sans,sans-serif;font-size:8.5pt;color:#17212B}
            .kop{text-align:center;border-bottom:2px solid #2D5C44;padding-bottom:8px;margin-bottom:14px}
            .kop h2{margin:0 0 4px;font-size:14pt;color:#2D5C44;text-transform:uppercase}
            .kop p{margin:0;font-size:8pt;color:#555}
            table{width:100%;border-collapse:collapse;font-size:8pt}
            th,td{border:1px solid #D1D5DB;padding:5px 6px}
            th{background:#2D5C44;color:#fff;text-align:left}
        </style></head><body>
        <div class="kop"><h2>' . $school . '</h2><p>Laporan Hasil Ujian' . ($searchName !== '' ? ' - Pencarian: ' . $searchName : '') . '</p></div>
        <table><thead><tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>Jurusan</th><th>Ujian</th><th>Nilai</th><th>Waktu Selesai</th></tr></thead>
        <tbody>' . $body . '</tbody></table></body></html>';

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new \Dompdf\Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();
        $output = $pdf->output();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="hasil-ujian-' . date('Ymd-His') . '.pdf"');
        header('Content-Length: ' . strlen($output));
        header('Cache-Control: private, no-store');
        echo $output;

        if (!Response::$exitOnSend) {
            return;
        }
        exit;
    }

    private function resultFilters(Request $request): array
    {
        $where = ["es.status IN ('submitted', 'expired')", 'e.is_practice = 0'];
        $params = [];

        $user = Auth::requireRole('admin', 'teacher');
        [$scopeWhere, $scopeParams] = TeacherScope::examWhere($this->db, (int)$user['id'], (string)$user['role']);
        if ($scopeWhere !== '') {
            $where[] = $scopeWhere;
            array_push($params, ...$scopeParams);
        }

        $search = trim((string)$request->query('search', ''));
        if ($search !== '') {
            $where[] = '(u.full_name LIKE ? OR st.student_number LIKE ? OR st.nisn LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }

        $classId = (int)($request->query('class_id', 0));
        if ($classId > 0) {
            $where[] = 'st.class_id = ?';
            $params[] = $classId;
        }

        $subjectId = (int)($request->query('subject_id', 0));
        if ($subjectId > 0) {
            $where[] = 'e.subject_id = ?';
            $params[] = $subjectId;
        }

        return [implode(' AND ', $where), $params];
    }

    /** Baris hasil ujian; $limit null = tanpa batas (dipakai ekspor). */
    private function resultRows(Request $request, ?int $limit = null, int $offset = 0): array
    {
        [$where, $params] = $this->resultFilters($request);

        $sql = 'SELECT es.id AS session_id, es.score, es.max_score, es.submitted_at,
                       u.full_name AS student_name, st.student_number, st.nisn,
                       c.name AS class_name, m.name AS major_name,
                       e.title AS exam_title, sub.name AS subject_name
                FROM exam_sessions es
                JOIN students st ON st.id = es.student_id
                JOIN users u ON u.id = st.user_id
                LEFT JOIN classes c ON c.id = st.class_id
                LEFT JOIN majors m ON m.id = c.major_id
                JOIN exams e ON e.id = es.exam_id
                JOIN subjects sub ON sub.id = e.subject_id
                WHERE ' . $where . '
                ORDER BY es.submitted_at DESC, es.id DESC' . ($limit !== null ? ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset : '');

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Data halaman hasil: baris + info pagination. */
    private function resultPage(Request $request, int $page, int $perPage): array
    {
        [$where, $params] = $this->resultFilters($request);

        $countStmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM exam_sessions es
             JOIN students st ON st.id = es.student_id
             JOIN users u ON u.id = st.user_id
             LEFT JOIN classes c ON c.id = st.class_id
             LEFT JOIN majors m ON m.id = c.major_id
             JOIN exams e ON e.id = es.exam_id
             JOIN subjects sub ON sub.id = e.subject_id
             WHERE ' . $where
        );
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $lastPage = max(1, (int)ceil($total / $perPage));
        $page = min($page, $lastPage);

        return [
            'rows' => $this->resultRows($request, $perPage, ($page - 1) * $perPage),
            'total' => $total,
            'page' => $page,
            'last_page' => $lastPage,
            'per_page' => $perPage,
        ];
    }

    private function renderExamPicker(string $type): void
    {
        Auth::requireRole('admin', 'teacher');

        $perPage = 20;
        $page = max(1, (int)($_GET['page'] ?? 1) ?: 1);

        $user = Auth::requireRole('admin', 'teacher');
        [$scopeWhere, $scopeParams] = TeacherScope::examWhere($this->db, (int)$user['id'], (string)$user['role']);
        if ($scopeWhere !== '') {
            $scopeWhere = " AND {$scopeWhere}";
        }

        $totalStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM exams e WHERE e.status IN ('published', 'archived') AND e.is_practice = 0{$scopeWhere}"
        );
        $totalStmt->execute($scopeParams);
        $total = (int)$totalStmt->fetchColumn();
        $lastPage = max(1, (int)ceil($total / $perPage));
        $page = min($page, $lastPage);

        $stmt = $this->db->prepare(
            "SELECT e.id, e.title, e.status, e.opens_at, sub.name AS subject_name,
                    (SELECT COUNT(*) FROM exam_sessions es WHERE es.exam_id = e.id AND es.status IN ('submitted','expired')) AS submitted_count
             FROM exams e
             JOIN subjects sub ON sub.id = e.subject_id
             WHERE e.status IN ('published', 'archived') AND e.is_practice = 0{$scopeWhere}
             ORDER BY e.opens_at DESC, e.id DESC
             LIMIT " . (int)$perPage . " OFFSET " . (int)(($page - 1) * $perPage)
        );
        $stmt->execute($scopeParams);

        Response::view('admin/reports/index', [
            'type' => $type,
            'exams' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'pagination' => ['page' => $page, 'last_page' => $lastPage, 'total' => $total],
            'csrf' => Csrf::token(),
        ]);
    }

    /** Leger nilai: rekap nilai mapel, rata-rata ujian, dan nilai rapor satu kelas. */
    public function leger(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $classId = (int)($request->query('class_id', 0));
        $search = trim((string)$request->query('search', ''));

        $classes = $this->db->query('SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
        $className = null;
        $summary = null;
        $stats = null;
        $pageRows = [];
        $pagination = null;

        if ($classId > 0) {
            $className = $this->assertLegerClass($classId, $user);
            $summary = $this->legerSummary($this->legerMatrix($classId, $user));
            $stats = $this->legerStats($summary);

            $filteredRows = $this->filterLegerRows($summary['rows'], $search);
            $total = count($filteredRows);
            $lastPage = max(1, (int)ceil($total / 25));
            $page = min(max(1, (int)($request->query('page', 1) ?: 1)), $lastPage);
            $pageRows = array_slice($filteredRows, ($page - 1) * 25, 25);
            $pagination = [
                'page' => $page,
                'last_page' => $lastPage,
                'total' => $total,
                'per_page' => 25,
            ];
        }

        Response::view('admin/reports/leger', [
            'user' => $user,
            'classes' => $classes,
            'classId' => $classId,
            'className' => $className,
            'summary' => $summary,
            'stats' => $stats,
            'pageRows' => $pageRows,
            'pagination' => $pagination,
            'filters' => ['search' => $search],
            'csrf' => Csrf::token(),
        ]);
    }

    private function assertLegerClass(int $classId, array $user): string
    {
        if ($classId <= 0) {
            throw new HttpException(422, 'Pilih kelas terlebih dahulu.');
        }

        $stmt = $this->db->prepare('SELECT name FROM classes WHERE id = ? AND is_active = 1');
        $stmt->execute([$classId]);
        $name = $stmt->fetchColumn();
        if ($name === false) {
            throw new HttpException(404, 'Kelas tidak ditemukan.');
        }

        $role = (string)($user['role'] ?? '');
        $userId = (int)($user['id'] ?? 0);
        if ($role === 'admin') {
            return (string)$name;
        }

        if (TeacherScope::isHomeroomOf($this->db, $classId, $userId, $role)) {
            return (string)$name;
        }

        [$scopeWhere, $scopeParams] = TeacherScope::examWhere($this->db, $userId, $role);
        if ($scopeWhere === '') {
            return (string)$name;
        }

        $accessStmt = $this->db->prepare(
            "SELECT 1
             FROM exam_classes ec
             JOIN exams e ON e.id = ec.exam_id
             WHERE ec.class_id = ? AND {$scopeWhere}
             LIMIT 1"
        );
        $accessStmt->execute(array_merge([$classId], $scopeParams));
        if ($accessStmt->fetchColumn() !== false) {
            return (string)$name;
        }

        throw new HttpException(403, 'Anda tidak memiliki akses ke leger kelas ini.');
    }

    private function legerMatrix(int $classId, array $user): array
    {
        $isHomeroom = TeacherScope::isHomeroomOf($this->db, $classId, (int)$user['id'], (string)$user['role']);
        [$scopeWhere, $scopeParams] = $isHomeroom ? ['', []] : TeacherScope::examWhere($this->db, (int)$user['id'], (string)$user['role']);
        if ($scopeWhere !== '') {
            $scopeWhere = " AND {$scopeWhere}";
        }

        $examStmt = $this->db->prepare(
            "SELECT e.id, e.title, sub.id AS subject_id, sub.code AS subject_code, sub.name AS subject_name
             FROM exam_classes ec
             JOIN exams e ON e.id = ec.exam_id
             JOIN subjects sub ON sub.id = e.subject_id
             WHERE ec.class_id = ? AND e.status IN ('published', 'archived') AND e.is_practice = 0{$scopeWhere}
             ORDER BY e.opens_at ASC, e.id ASC"
        );
        $examStmt->execute(array_merge([$classId], $scopeParams));
        $exams = $examStmt->fetchAll(PDO::FETCH_ASSOC);

        $stuStmt = $this->db->prepare(
            "SELECT st.id, st.student_number, u.full_name
             FROM students st
             JOIN users u ON u.id = st.user_id
             WHERE st.class_id = ? AND u.is_active = 1
             ORDER BY st.student_number ASC, u.full_name ASC"
        );
        $stuStmt->execute([$classId]);
        $students = $stuStmt->fetchAll(PDO::FETCH_ASSOC);

        $scoreMap = [];
        if ($exams !== [] && $students !== []) {
            $examIds = array_map(static fn (array $e): int => (int)$e['id'], $exams);
            $studentIds = array_map(static fn (array $s): int => (int)$s['id'], $students);

            $inExams = implode(',', $examIds);
            $inStudents = implode(',', $studentIds);
            $rows = $this->db->query(
                "SELECT es.id AS session_id, es.student_id, es.exam_id, es.score, es.max_score
                 FROM exam_sessions es
                 WHERE es.student_id IN ({$inStudents}) AND es.exam_id IN ({$inExams})
                   AND es.status IN ('submitted', 'expired')"
            )->fetchAll(PDO::FETCH_ASSOC);

            $best = [];
            foreach ($rows as $row) {
                $score = $row['score'] !== null ? (float)$row['score'] : null;
                $max = $row['max_score'] !== null ? (float)$row['max_score'] : null;
                if ($score === null || $max === null || $max <= 0) {
                    continue;
                }

                $key = (int)$row['student_id'] . ':' . (int)$row['exam_id'];
                $candidate = [
                    'percent' => round(($score / $max) * 100, 2),
                    'score' => $score,
                    'max' => $max,
                    'session_id' => (int)$row['session_id'],
                ];
                if (!isset($best[$key]) || $this->isBetterLegerScore($candidate, $best[$key])) {
                    $best[$key] = $candidate;
                }
            }

            foreach ($best as $key => $candidate) {
                [$studentId, $examId] = explode(':', $key, 2);
                $scoreMap[(int)$studentId][(int)$examId] = $candidate;
            }
        }

        return ['exams' => $exams, 'students' => $students, 'scores' => $scoreMap];
    }

    /** Skor terbaik memakai persentase, bukan skor mentah, karena maks tiap sesi bisa beda. */
    private function isBetterLegerScore(array $candidate, array $current): bool
    {
        if ($candidate['percent'] !== $current['percent']) {
            return $candidate['percent'] > $current['percent'];
        }

        return $candidate['session_id'] > $current['session_id'];
    }

    /** Satu baris per siswa, satu kolom per mapel, plus rata-rata ujian dan nilai rapor. */
    private function legerSummary(array $matrix): array
    {
        $subjects = [];
        $subjectIndex = [];
        $examSubject = [];
        foreach ($matrix['exams'] as $exam) {
            $subjectId = (int)($exam['subject_id'] ?? 0);
            $code = trim((string)($exam['subject_code'] ?? ''));
            $name = trim((string)($exam['subject_name'] ?? ''));
            $key = $subjectId > 0 ? 'id:' . $subjectId : 'name:' . $code . ':' . $name;
            $label = trim($code . ' - ' . ($name !== '' ? $name : $code), ' -');

            if (!isset($subjectIndex[$key])) {
                $subjectIndex[$key] = count($subjects);
                $subjects[] = [
                    'key' => $key,
                    'code' => $code,
                    'name' => $name,
                    'label' => $label !== '' ? $label : 'Mapel',
                    'total' => 0,
                ];
            }

            $index = $subjectIndex[$key];
            $subjects[$index]['total']++;
            $examSubject[(int)$exam['id']] = $key;
        }

        $rows = [];
        foreach ($matrix['students'] as $i => $student) {
            $studentId = (int)$student['id'];
            $buckets = [];
            $examSum = 0.0;
            $examCount = 0;

            foreach ($matrix['exams'] as $exam) {
                $entry = $matrix['scores'][$studentId][(int)$exam['id']] ?? null;
                if ($entry === null) {
                    continue;
                }

                $examSum += $entry['percent'];
                $examCount++;
                $key = $examSubject[(int)$exam['id']];
                $buckets[$key][] = $entry['percent'];
            }

            $subjectValues = [];
            $raporSum = 0.0;
            $raporCount = 0;
            foreach ($subjects as $subject) {
                $values = $buckets[$subject['key']] ?? [];
                $final = $values !== [] ? round(array_sum($values) / count($values), 1) : null;
                $subjectValues[$subject['key']] = [
                    'final' => $final,
                    'scored' => count($values),
                    'total' => $subject['total'],
                ];
                if ($final !== null) {
                    $raporSum += $final;
                    $raporCount++;
                }
            }

            $rows[] = [
                'no' => $i + 1,
                'student_number' => (string)$student['student_number'],
                'full_name' => (string)$student['full_name'],
                'subjects' => $subjectValues,
                'average' => $examCount > 0 ? round($examSum / $examCount, 1) : null,
                'rapor' => $raporCount > 0 ? round($raporSum / $raporCount, 1) : null,
                'complete' => $subjects !== [] && $raporCount === count($subjects),
            ];
        }

        return ['subjects' => $subjects, 'rows' => $rows];
    }

    /** Ringkasan kelas untuk kartu statistik Leger Nilai. */
    private function legerStats(array $summary): array
    {
        $rows = $summary['rows'];
        $total = count($rows);
        $complete = 0;
        $scored = 0;
        $sum = 0.0;
        $highest = null;

        foreach ($rows as $row) {
            if (!empty($row['complete'])) {
                $complete++;
            }

            if ($row['rapor'] === null) {
                continue;
            }

            $rapor = (float)$row['rapor'];
            $sum += $rapor;
            $scored++;
            if ($highest === null || $rapor > $highest) {
                $highest = $rapor;
            }
        }

        return [
            'students' => $total,
            'average' => $scored > 0 ? round($sum / $scored, 1) : null,
            'highest' => $highest,
            'complete' => $complete,
            'complete_percent' => $total > 0 ? (int)round(($complete * 100) / $total) : 0,
            'scored' => $scored,
        ];
    }

    private function filterLegerRows(array $rows, string $search): array
    {
        if ($search === '') {
            return $rows;
        }

        return array_values(array_filter($rows, static function (array $row) use ($search): bool {
            $haystack = $row['full_name'] . ' ' . $row['student_number'];
            return stripos($haystack, $search) !== false;
        }));
    }

    public function exportLegerExcel(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $classId = (int)($request->query('class_id', 0));
        if ($classId <= 0) {
            $_SESSION['flash_error'] = 'Pilih kelas terlebih dahulu.';
            Response::redirect('/admin/reports/leger');
        }

        $className = $this->assertLegerClass($classId, $user);

        $summary = $this->legerSummary($this->legerMatrix($classId, $user));
        $subjects = $summary['subjects'];
        $search = trim((string)$request->query('search', ''));
        $rows = $this->filterLegerRows($summary['rows'], $search);

        $header = ['No', 'NIS', 'Nama Siswa'];
        foreach ($subjects as $subject) {
            $header[] = $subject['label'];
        }
        $header[] = 'Rata-rata';
        $header[] = 'Nilai Rapor';
        $header[] = 'Keterangan';

        $data = [$header];
        foreach ($rows as $i => $row) {
            $exportRow = [$i + 1, $row['student_number'], $row['full_name']];
            foreach ($subjects as $subject) {
                $cell = $row['subjects'][$subject['key']];
                $exportRow[] = $cell['final'] !== null ? $cell['final'] : '-';
            }
            $exportRow[] = $row['average'] !== null ? $row['average'] : '-';
            $exportRow[] = $row['rapor'] !== null ? $row['rapor'] : '-';
            $exportRow[] = !empty($row['complete']) ? 'Lengkap' : 'Belum Lengkap';
            $data[] = $exportRow;
        }

        $filename = 'leger-' . preg_replace('/[^A-Za-z0-9]+/', '-', strtolower($className)) . '-' . date('Ymd-His') . '.xlsx';
        $this->sendXlsx($filename, 'Leger Nilai - ' . $className, $data, [1]);
    }

    public function exportLegerPdf(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $classId = (int)($request->query('class_id', 0));
        if ($classId <= 0) {
            $_SESSION['flash_error'] = 'Pilih kelas terlebih dahulu.';
            Response::redirect('/admin/reports/leger');
        }

        $className = $this->assertLegerClass($classId, $user);
        $search = trim((string)$request->query('search', ''));
        $summary = $this->legerSummary($this->legerMatrix($classId, $user));
        $subjects = $summary['subjects'];
        $rows = $this->filterLegerRows($summary['rows'], $search);
        $stats = $this->legerStats(['subjects' => $subjects, 'rows' => $rows]);

        $escape = static fn ($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        $subjectCount = count($subjects);

        $headPrimary = '<tr>'
            . '<th rowspan="2">No</th>'
            . '<th rowspan="2">NIS</th>'
            . '<th rowspan="2">Nama Siswa</th>';
        if ($subjectCount > 0) {
            $headPrimary .= '<th colspan="' . $subjectCount . '">Nilai Akhir per Mata Pelajaran</th>';
        }
        $headPrimary .= '<th rowspan="2">Rata-rata</th>'
            . '<th rowspan="2">Nilai Rapor</th>'
            . '<th rowspan="2">Keterangan</th>'
            . '</tr>';

        $headSecondary = '';
        if ($subjectCount > 0) {
            $headSecondary = '<tr>';
            foreach ($subjects as $subject) {
                $headSecondary .= '<th>' . $escape($subject['label']) . '</th>';
            }
            $headSecondary .= '</tr>';
        }

        $body = '';
        foreach ($rows as $i => $row) {
            $body .= '<tr>'
                . '<td style="text-align:center">' . ($i + 1) . '</td>'
                . '<td>' . $escape($row['student_number']) . '</td>'
                . '<td><strong>' . $escape($row['full_name']) . '</strong></td>';
            foreach ($subjects as $subject) {
                $cell = $row['subjects'][$subject['key']];
                $body .= '<td style="text-align:center">' . ($cell['final'] !== null ? number_format((float)$cell['final'], 1, ',', '.') : '-') . '</td>';
            }
            $body .= '<td style="text-align:center"><strong>' . ($row['average'] !== null ? number_format((float)$row['average'], 1, ',', '.') : '-') . '</strong></td>'
                . '<td style="text-align:center"><strong>' . ($row['rapor'] !== null ? number_format((float)$row['rapor'], 1, ',', '.') : '-') . '</strong></td>'
                . '<td style="text-align:center">' . (!empty($row['complete']) ? 'Lengkap' : 'Belum Lengkap') . '</td>'
                . '</tr>';
        }

        if ($body === '') {
            $colspan = $subjectCount + 6;
            $body = '<tr><td colspan="' . $colspan . '" style="text-align:center;color:#666">Belum ada siswa untuk ditampilkan.</td></tr>';
        }

        $statsLine = 'Jumlah siswa: ' . $stats['students']
            . ' &bull; Rata-rata: ' . ($stats['average'] !== null ? number_format((float)$stats['average'], 1, ',', '.') : '-')
            . ' &bull; Kelengkapan: ' . $stats['complete'] . ' dari ' . $stats['students'] . ' siswa lengkap';
        if ($search !== '') {
            $statsLine .= ' &bull; Pencarian: ' . $escape($search);
        }

        $school = $escape(\App\Core\Settings::get('school_name', 'Sekolah'));
        $html = '<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
            body{font-family:DejaVu Sans,sans-serif;font-size:8pt;color:#17212B}
            .kop{text-align:center;border-bottom:2px solid #2D5C44;padding-bottom:8px;margin-bottom:12px}
            .kop h2{margin:0 0 4px;font-size:14pt;color:#2D5C44;text-transform:uppercase}
            .kop p{margin:0;font-size:8pt;color:#555}
            table{width:100%;border-collapse:collapse;font-size:7pt}
            th,td{border:1px solid #D1D5DB;padding:4px 5px}
            th{background:#2D5C44;color:#fff;text-align:left}
            .group-head{text-align:center}
        </style></head><body>
        <div class="kop"><h2>' . $school . '</h2><p>Leger Nilai ' . $escape($className) . '</p><p>' . $statsLine . '</p></div>
        <table><thead>' . $headPrimary . $headSecondary . '</thead><tbody>' . $body . '</tbody></table></body></html>';

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new \Dompdf\Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();
        $output = $pdf->output();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="leger-nilai-' . date('Ymd-His') . '.pdf"');
        header('Content-Length: ' . strlen($output));
        header('Cache-Control: private, no-store');
        echo $output;

        if (!Response::$exitOnSend) {
            return;
        }
        exit;
    }

    /** PDF per siswa: satu halaman hasil untuk tiap peserta. */
    public function downloadStudentsPdf(Request $request, string $examId): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $id = (int)$examId;
        $classId = ($request->query('class_id') !== null && $request->query('class_id') !== '') ? (int)$request->query('class_id') : null;

        TeacherScope::assertExamAccess($this->db, $id, (int)$user['id'], (string)$user['role']);

        $pdf = $this->reports->renderStudentsPdf($id, $classId);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="laporan_per_siswa_' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
        if (!Response::$exitOnSend) {
            return;
        }
        exit;
    }

    public function showRecap(Request $request, string $examId): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $id = (int)$examId;

        TeacherScope::assertExamAccess($this->db, $id, (int)$user['id'], (string)$user['role']);

        $classId = ($request->query('class_id') !== null && $request->query('class_id') !== '') ? (int)$request->query('class_id') : null;

        $recap = $this->reports->getExamRecapData($id, $classId);

        // Fetch assigned classes
        $clsStmt = $this->db->prepare("SELECT c.id, c.name FROM exam_classes ec JOIN classes c ON c.id = ec.class_id WHERE ec.exam_id = ? ORDER BY c.name ASC");
        $clsStmt->execute([$id]);
        $classes = $clsStmt->fetchAll(PDO::FETCH_ASSOC);

        Response::view('admin/reports/recap', [
            'user' => $user,
            'exam' => $recap['exam'],
            'students' => $recap['students'],
            'summary' => $recap['summary'],
            'classes' => $classes,
            'selectedClassId' => $classId,
            'csrf' => Csrf::token(),
        ]);
    }

    public function showItemAnalysis(Request $request, string $examId): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $id = (int)$examId;

        TeacherScope::assertExamAccess($this->db, $id, (int)$user['id'], (string)$user['role']);

        $exam = $this->exams->find($id);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        $analysis = $this->grading->getExamItemAnalysis($id);

        Response::view('admin/reports/item_analysis', [
            'user' => $user,
            'exam' => $exam,
            'analysis' => $analysis,
            'csrf' => Csrf::token(),
        ]);
    }

    /** Koreksi esai massal: semua jawaban esai satu ujian dalam satu halaman. */
    public function showEssayGrading(Request $request, string $examId): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $id = (int)$examId;

        TeacherScope::assertExamAccess($this->db, $id, (int)$user['id'], (string)$user['role']);

        $examStmt = $this->db->prepare('SELECT id, title, subject_id FROM exams WHERE id = ?');
        $examStmt->execute([$id]);
        $exam = $examStmt->fetch(PDO::FETCH_ASSOC);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        $classId = ($request->query('class_id') !== null && $request->query('class_id') !== '') ? (int)$request->query('class_id') : 0;
        $statusFilter = (string)($request->query('status') ?? '');

        $sql = "SELECT a.id AS answer_id, a.answer_text, a.awarded_points, a.feedback, a.graded_at,
                       sq.question_text_snapshot, sq.explanation_snapshot, sq.display_order, sq.points AS max_points,
                       s.id AS session_id, u.full_name AS student_name, st.student_number, c.name AS class_name,
                       grader.full_name AS grader_name
                FROM answers a
                JOIN exam_session_questions sq ON sq.id = a.session_question_id
                JOIN exam_sessions s ON s.id = sq.session_id
                JOIN students st ON st.id = s.student_id
                JOIN users u ON u.id = st.user_id
                LEFT JOIN classes c ON c.id = st.class_id
                LEFT JOIN users grader ON grader.id = a.graded_by
                WHERE s.exam_id = ? AND s.status IN ('submitted', 'expired')
                  AND sq.question_type_snapshot = 'essay'";
        $params = [$id];
        if ($classId > 0) {
            $sql .= ' AND st.class_id = ?';
            $params[] = $classId;
        }
        if ($statusFilter === 'ungraded') {
            $sql .= ' AND a.awarded_points IS NULL';
        } elseif ($statusFilter === 'graded') {
            $sql .= ' AND a.awarded_points IS NOT NULL';
        }
        $sql .= ' ORDER BY u.full_name ASC, s.id ASC, sq.display_order ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $classes = $this->db->query('SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

        Response::view('admin/reports/essay_grading', [
            'user' => $user,
            'exam' => $exam,
            'essays' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'classes' => $classes,
            'filters' => [
                'class_id' => $classId,
                'status' => $statusFilter,
            ],
            'csrf' => Csrf::token(),
        ]);
    }

    public function showManualGrading(Request $request, string $sessionId): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $id = (int)$sessionId;

        $sessStmt = $this->db->prepare(
            "SELECT s.*, u.full_name, st.student_number, c.name AS class_name, e.title AS exam_title, sub.name AS subject_name, e.id AS exam_id, e.subject_id
             FROM exam_sessions s
             JOIN students st ON st.id = s.student_id
             JOIN users u ON u.id = st.user_id
             LEFT JOIN classes c ON c.id = st.class_id
             JOIN exams e ON e.id = s.exam_id
             JOIN subjects sub ON sub.id = e.subject_id
             WHERE s.id = ?"
        );
        $sessStmt->execute([$id]);
        $session = $sessStmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            throw new HttpException(404, 'Sesi tidak ditemukan.');
        }

        TeacherScope::assertExamAccess($this->db, (int)$session['exam_id'], (int)$user['id'], (string)$user['role']);

        // Get all essay answers for this session
        $qStmt = $this->db->prepare(
            "SELECT sq.id AS session_question_id, sq.display_order, sq.points AS max_points, sq.question_text_snapshot, sq.explanation_snapshot,
                    a.id AS answer_id, a.answer_text, a.awarded_points, a.feedback, a.graded_at,
                    grader.full_name AS grader_name
             FROM exam_session_questions sq
             LEFT JOIN answers a ON a.session_question_id = sq.id
             LEFT JOIN users grader ON grader.id = a.graded_by
             WHERE sq.session_id = ? AND sq.question_type_snapshot = 'essay'
             ORDER BY sq.display_order ASC"
        );
        $qStmt->execute([$id]);
        $essayQuestions = $qStmt->fetchAll(PDO::FETCH_ASSOC);

        Response::view('admin/reports/manual_grading', [
            'user' => $user,
            'session' => $session,
            'essays' => $essayQuestions,
            'csrf' => Csrf::token(),
        ]);
    }

    public function submitManualGrade(Request $request, string $answerId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));

        $answerStmt = $this->db->prepare(
            'SELECT e.id AS exam_id
             FROM answers a
             JOIN exam_session_questions sq ON sq.id = a.session_question_id
             JOIN exam_sessions s ON s.id = sq.session_id
             JOIN exams e ON e.id = s.exam_id
             WHERE a.id = ?'
        );
        $answerStmt->execute([(int)$answerId]);
        $examId = (int)($answerStmt->fetchColumn() ?: 0);
        if ($examId === 0) {
            throw new HttpException(404, 'Jawaban tidak ditemukan.');
        }
        TeacherScope::assertExamAccess($this->db, $examId, (int)$user['id'], (string)$user['role']);

        $points = (float)$request->input('points');
        $feedback = $request->input('feedback') !== null ? (string)$request->input('feedback') : null;

        $result = $this->grading->gradeEssay((int)$answerId, $points, (int)$user['id'], $feedback);

        Response::json([
            'ok' => true,
            'message' => 'Nilai esai disimpan.',
            'result' => $result,
        ]);
    }

    public function recalculate(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));

        // Scope guru: hitung ulang hanya untuk ujian dengan mapel yang diampu.
        $sessStmt = $this->db->prepare('SELECT exam_id FROM exam_sessions WHERE id = ?');
        $sessStmt->execute([(int)$sessionId]);
        $examId = (int)($sessStmt->fetchColumn() ?: 0);
        if ($examId === 0) {
            throw new HttpException(404, 'Sesi tidak ditemukan.');
        }
        TeacherScope::assertExamAccess($this->db, $examId, (int)$user['id'], (string)$user['role']);

        $result = $this->grading->recalculateSessionScore((int)$sessionId);

        Response::json([
            'ok' => true,
            'message' => 'Nilai dihitung ulang.',
            'result' => $result,
        ]);
    }

    /**
     * Ekspor Excel (CSV) rincian jawaban per ujian, format matriks ala Quizizz:
     * 1 baris per siswa, 1 kolom per soal berisi jawaban siswa + tanda benar/salah,
     * baris KUNCI di bawah header, kolom jumlah benar + skor di ujung.
     */
    public function exportAnswersExcel(Request $request, string $examId): void
    {
        Auth::requireRole('admin', 'teacher');
        $id = (int)$examId;

        $user = Auth::requireRole('admin', 'teacher');
        TeacherScope::assertExamAccess($this->db, $id, (int)$user['id'], (string)$user['role']);

        $examStmt = $this->db->prepare('SELECT id, title FROM exams WHERE id = ?');
        $examStmt->execute([$id]);
        $exam = $examStmt->fetch(PDO::FETCH_ASSOC);
        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        $classId = ($request->query('class_id') !== null && $request->query('class_id') !== '') ? (int)$request->query('class_id') : 0;

        $sessStmt = $this->db->prepare(
            "SELECT es.id, es.score, es.max_score, st.student_number, u.full_name AS student_name, c.name AS class_name
             FROM exam_sessions es
             JOIN students st ON st.id = es.student_id
             JOIN users u ON u.id = st.user_id
             LEFT JOIN classes c ON c.id = st.class_id
             WHERE es.exam_id = ? AND es.status IN ('submitted','expired')" . ($classId > 0 ? ' AND st.class_id = ' . $classId : '') . '
             ORDER BY st.student_number ASC, es.id ASC'
        );
        $sessStmt->execute([$id]);
        $sessions = $sessStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$sessions) {
            throw new HttpException(409, 'Belum ada peserta yang menyelesaikan ujian ini.');
        }
        $sessionIds = array_map(static fn (array $s): int => (int)$s['id'], $sessions);
        $in = implode(',', $sessionIds);

        // Snapshot soal, opsi, dan jawaban semua sesi ujian ini
        $sqRows = $this->db->query(
            "SELECT sq.id, sq.session_id, sq.question_id, sq.question_type_snapshot, sq.question_text_snapshot
             FROM exam_session_questions sq
             WHERE sq.session_id IN ($in) ORDER BY sq.session_id ASC, sq.display_order ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $optRows = $this->db->query(
            "SELECT so.session_question_id, so.option_id, so.display_order, so.option_text_snapshot, so.match_text_snapshot, so.is_correct_snapshot
             FROM exam_session_options so
             JOIN exam_session_questions sq ON sq.id = so.session_question_id
             WHERE sq.session_id IN ($in) ORDER BY so.session_question_id ASC, so.display_order ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $ansRows = $this->db->query(
            "SELECT a.id, a.session_question_id, a.selected_option_id, a.answer_text, a.answer_json, a.is_correct
             FROM answers a
             JOIN exam_session_questions sq ON sq.id = a.session_question_id
             WHERE sq.session_id IN ($in)"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Peta data per butir
        $sqMap = [];       // [session_id][question_id] = sq id
        $sqType = [];      // [sqId] = tipe soal
        $sqOptions = [];   // [sqId] = daftar opsi (letter, option_id, match, correct)
        $answerBySq = [];  // [sqId] = baris jawaban
        $qText = [];       // [question_id] = teks soal (plain, terpotong)
        $firstSqByQ = [];  // [question_id] = sq id pertama (untuk kunci)
        $correctBySession = []; // [session_id] = jumlah jawaban benar
        $sqSessionBySq = []; // [sqId] = session_id

        $plain = static function (string $html, int $len): string {
            $text = trim((string)preg_replace('/\s+/u', ' ', strip_tags($html)));
            return mb_strlen($text) > $len ? mb_substr($text, 0, $len - 1) . '...' : $text;
        };
        $letterOf = static fn (int $order): string => chr(64 + max(1, min(26, $order)));

        foreach ($sqRows as $row) {
            $sqId = (int)$row['id'];
            $qid = (int)$row['question_id'];
            $sqMap[(int)$row['session_id']][$qid] = $sqId;
            $sqSessionBySq[$sqId] = (int)$row['session_id'];
            $sqType[$sqId] = (string)$row['question_type_snapshot'];
            if (!isset($qText[$qid])) {
                $qText[$qid] = $plain((string)$row['question_text_snapshot'], 60);
                $firstSqByQ[$qid] = $sqId;
            }
        }
        foreach ($optRows as $row) {
            $sqId = (int)$row['session_question_id'];
            $sqOptions[$sqId][] = [
                'letter' => $letterOf((int)$row['display_order']),
                'option_id' => (int)$row['option_id'],
                'text' => trim((string)($row['option_text_snapshot'] ?? '')),
                'match' => trim((string)($row['match_text_snapshot'] ?? '')),
                'correct' => (int)$row['is_correct_snapshot'],
            ];
        }
        foreach ($ansRows as $row) {
            $sqId = (int)$row['session_question_id'];
            $answerBySq[$sqId] = $row;
            if ((int)$row['is_correct'] === 1) {
                $sid = $sqSessionBySq[(int)$row['session_question_id']] ?? null;
                if ($sid !== null) {
                    $correctBySession[$sid] = ($correctBySession[$sid] ?? 0) + 1;
                }
            }
        }

        // Urutan kolom: urutan bank soal ujian, ditambah soal ekstra bila ada (mis. question_limit acak)
        $questionIds = [];
        $poolStmt = $this->db->prepare('SELECT question_id FROM exam_question_pool WHERE exam_id = ? ORDER BY question_id ASC');
        $poolStmt->execute([$id]);
        foreach ($poolStmt->fetchAll(PDO::FETCH_COLUMN) as $qid) {
            $qid = (int)$qid;
            if (isset($qText[$qid])) $questionIds[] = $qid;
        }
        foreach (array_keys($qText) as $qid) {
            if (!in_array($qid, $questionIds, true)) $questionIds[] = $qid;
        }

        $marker = static fn (mixed $flag): string => (int)$flag === 1 ? ' ✓' : ' ✗';

        // Sel jawaban siswa per soal
        $renderCell = function (int $sessionId, int $questionId) use ($sqMap, $answerBySq, $sqType, $sqOptions, $plain, $marker): string {
            $sqId = $sqMap[$sessionId][$questionId] ?? null;
            if ($sqId === null) return '-'; // soal tidak diikutkan sesi ini
            $answer = $answerBySq[$sqId] ?? null;
            if ($answer === null) return '-';
            $type = $sqType[$sqId];
            $options = $sqOptions[$sqId] ?? [];

            switch ($type) {
                case 'single_choice':
                case 'true_false':
                    $letter = null;
                    foreach ($options as $o) {
                        if ((int)$o['option_id'] === (int)$answer['selected_option_id']) { $letter = $o['letter']; break; }
                    }
                    if ($letter === null) return '-';
                    return $answer['is_correct'] !== null ? $letter . $marker($answer['is_correct']) : $letter;

                case 'multiple_choice':
                    $decoded = json_decode((string)($answer['answer_json'] ?? ''), true);
                    $ids = is_array($decoded) ? array_map('intval', $decoded['selected_option_ids'] ?? []) : [];
                    $letters = [];
                    foreach ($options as $o) {
                        if (in_array((int)$o['option_id'], $ids, true)) $letters[] = $o['letter'];
                    }
                    if (!$letters) return '-';
                    return implode('+', $letters) . ($answer['is_correct'] !== null ? $marker($answer['is_correct']) : '');

                case 'matching':
                    $decoded = json_decode((string)($answer['answer_json'] ?? ''), true);
                    $pairs = is_array($decoded) ? ($decoded['pairs'] ?? []) : [];
                    $parts = [];
                    foreach ($options as $o) {
                        $txt = (string)($pairs[(string)(int)$o['option_id']] ?? '');
                        if ($txt === '') continue;
                        $parts[] = $o['letter'] . ':' . mb_substr($txt, 0, 12);
                    }
                    if (!$parts) return '-';
                    return implode('; ', $parts) . ($answer['is_correct'] !== null ? $marker($answer['is_correct']) : '');

                case 'short_answer':
                    $txt = trim((string)($answer['answer_text'] ?? ''));
                    if ($txt === '') return '-';
                    $out = $plain($txt, 40);
                    return $answer['is_correct'] !== null ? $out . $marker($answer['is_correct']) : $out;

                default: // essay: teks saja, dinilai manual
                    $txt = trim((string)($answer['answer_text'] ?? ''));
                    return $txt !== '' ? $plain($txt, 60) : '-';
            }
        };

        // Baris kunci jawaban
        $renderKey = function (int $questionId) use ($firstSqByQ, $sqType, $sqOptions, $plain): string {
            $sqId = $firstSqByQ[$questionId] ?? null;
            if ($sqId === null) return '-';
            $type = $sqType[$sqId];
            $options = $sqOptions[$sqId] ?? [];

            switch ($type) {
                case 'single_choice':
                case 'true_false':
                case 'multiple_choice':
                    $keys = [];
                    foreach ($options as $o) {
                        if ((int)$o['correct'] === 1) $keys[] = $o['letter'];
                    }
                    return $keys ? implode('+', $keys) : '-';

                case 'matching':
                    $parts = [];
                    foreach ($options as $o) {
                        if ($o['match'] === '') continue;
                        $parts[] = $o['letter'] . ':' . mb_substr($o['match'], 0, 12);
                    }
                    return $parts ? implode('; ', $parts) : '-';

                case 'short_answer':
                    foreach ($options as $o) {
                        if ((int)$o['correct'] === 1) return $plain((string)$o['text'] ?? '', 40);
                    }
                    return '-';

                default:
                    return '-'; // esai dinilai manual
            }
        };

        // Susun matriks: header (teks soal) + baris KUNCI + baris per siswa
        $rows = [
            array_merge(['No', 'NIS', 'Nama Siswa', 'Kelas'], array_map(static fn (int $qid): string => (string)($qText[$qid] ?? ('Soal ' . $qid)), $questionIds), ['Jawaban Benar', 'Skor', 'Skor Maks']),
            array_merge(['', '', 'KUNCI', ''], array_map($renderKey, $questionIds), ['', '', '']),
        ];
        foreach ($sessions as $i => $s) {
            $sid = (int)$s['id'];
            $row = [$i + 1, (string)$s['student_number'], $s['student_name'], $s['class_name'] ?? '-'];
            foreach ($questionIds as $qid) {
                $row[] = $renderCell($sid, $qid);
            }
            $row[] = $correctBySession[$sid] ?? 0;
            $row[] = $s['score'] !== null ? (float)$s['score'] : '-';
            $row[] = $s['max_score'] !== null ? (float)$s['max_score'] : '-';
            $rows[] = $row;
        }

        // Header berwarna; NIS dipaksa teks; 4 kolom kiri + 2 baris atas terkunci
        $this->sendXlsx(
            'rincian-jawaban-ujian-' . $id . '-' . date('Ymd-His') . '.xlsx',
            'Rincian Jawaban',
            $rows,
            [1],
            1,
            4,
            3
        );
    }

    /**
     * Tulis data sebagai file .xlsx: header tabel berwarna (hijau brand, teks putih tebal),
     * kolom terpisah per cell, border tipis, lebar kolom otomatis, header terkunci (freeze).
     *
     * @param array $rows          baris data; baris pertama = header
     * @param array $forceTextCols indeks kolom yang dipaksa teks (mis. NIS agar nol depan tidak hilang)
     * @param int   $keyRowIndex   indeks baris "KUNCI" yang diberi gaya tersendiri
     * @param int   $freezeCols    jumlah kolom kiri yang terkunci saat scroll
     */
    private function sendXlsx(string $filename, string $sheetName, array $rows, array $forceTextCols = [], ?int $keyRowIndex = null, int $freezeCols = 0, int $freezeY = 2): void
    {
        $sheetName = str_replace(['\\', '/', '?', '*', '[', ']', ':'], '-', $sheetName);
        $sheetName = mb_substr(trim($sheetName), 0, 31);
        if ($sheetName === '') {
            $sheetName = 'Sheet';
        }

        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle($sheetName);

        $lastRow = count($rows);
        $colCount = count($rows[0] ?? []);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        for ($r = 0; $r < $lastRow; $r++) {
            foreach ($rows[$r] as $c => $v) {
                $cell = $sheet->getCell([$c + 1, $r + 1]);
                if (in_array($c, $forceTextCols, true)) {
                    $cell->setValueExplicit((string)$v, DataType::TYPE_STRING);
                } else {
                    $cell->setValue($v); // "42.5" otomatis jadi angka, teks tetap teks
                }
            }
        }

        // Header: hijau brand, teks putih tebal, tengah, wrap
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2D5C44']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Baris KUNCI: tebal + latar abu muda
        if ($keyRowIndex !== null) {
            $num = $keyRowIndex + 1;
            $sheet->getStyle("A{$num}:{$lastCol}{$num}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            ]);
        }

        // Border tipis seluruh tabel
        $sheet->getStyle("A1:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']]],
        ]);

        // Lebar kolom otomatis dari panjang isi (dibatasi)
        for ($c = 1; $c <= $colCount; $c++) {
            $max = 0;
            foreach ($rows as $row) {
                $len = mb_strlen((string)($row[$c - 1] ?? ''), 'UTF-8');
                if ($len > $max) $max = $len;
            }
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(min(45, max(6, $max + 2)));
        }

        // Kunci header (dan kolom kiri) agar tetap terlihat saat scroll
        $sheet->freezePane(Coordinate::stringFromColumnIndex($freezeCols + 1) . $freezeY);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, no-store');
        (new Xlsx($ss))->save('php://output');

        if (!Response::$exitOnSend) {
            return;
        }
        exit;
    }

    public function downloadPdf(Request $request, string $examId): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $id = (int)$examId;
        $classId = ($request->query('class_id') !== null && $request->query('class_id') !== '') ? (int)$request->query('class_id') : null;

        TeacherScope::assertExamAccess($this->db, $id, (int)$user['id'], (string)$user['role']);

        $pdf = $this->reports->renderExamPdf($id, $classId);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="laporan_rekap_ujian_' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
        if (!Response::$exitOnSend) {
            return;
        }
        exit;
    }
}

