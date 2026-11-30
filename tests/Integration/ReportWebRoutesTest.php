<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\HttpException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PDO;

final class ReportWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private int $examId;
    private int $sessionId;
    private int $answerId;
    private int $adminId;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->adminId = (int)$admin['id'];
        $subId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        $classId = (int)$this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();
        $studentId = (int)$this->db->query("SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE s.class_id = {$classId} AND u.is_active = 1 LIMIT 1")->fetchColumn();
        if ($studentId <= 0) {
            $studentId = (int)$this->db->query('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.is_active = 1 LIMIT 1')->fetchColumn();
            $classId = (int)$this->db->query("SELECT class_id FROM students WHERE id = {$studentId}")->fetchColumn();
        }

        // Create published exam
        $stmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, opens_at, closes_at, duration_minutes, status) VALUES (?, ?, 'Report Route Exam Test', '2026-01-01 00:00:00', '2030-01-01 00:00:00', 60, 'published')");
        $stmt->execute([$subId, $this->adminId]);
        $this->examId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$this->examId, $classId]);

        // Create question & pool
        $qStmt = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'essay', 'Tuliskan kesimpulan materi!', 20.00, 1)");
        $qStmt->execute([$subId, $this->adminId]);
        $qId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 20.00)")->execute([$this->examId, $qId]);

        // Create session
        $sStmt = $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at, score, max_score) VALUES (?, ?, 'submitted', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE), 20.00, 20.00)");
        $sStmt->execute([$this->examId, $studentId]);
        $this->sessionId = (int)$this->db->lastInsertId();

        // Create session question
        $sqStmt = $this->db->prepare("INSERT INTO exam_session_questions (session_id, question_id, display_order, points, question_type_snapshot, question_text_snapshot) VALUES (?, ?, 1, 20.00, 'essay', 'Tuliskan kesimpulan materi!')");
        $sqStmt->execute([$this->sessionId, $qId]);
        $sqId = (int)$this->db->lastInsertId();

        // Create essay answer
        $aStmt = $this->db->prepare("INSERT INTO answers (session_question_id, answer_text) VALUES (?, 'Kesimpulan adalah inti sari pembahasan.')");
        $aStmt->execute([$sqId]);
        $this->answerId = (int)$this->db->lastInsertId();

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['user'] = [
            'id' => (int)$admin['id'],
            'username' => $admin['username'],
            'name' => $admin['full_name'],
            'role' => $admin['role'],
        ];

        Response::$exitOnSend = false;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        $this->cleanupReportRouteFixtures();
        Response::$exitOnSend = true;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf']);
    }

    /** Hapus fixture utama agar run berikutnya tidak menumpuk pada tabel hasil. */
    private function cleanupReportRouteFixtures(): void
    {
        $examIds = "exam_id IN (SELECT id FROM exams WHERE title = 'Report Route Exam Test')";
        $sessionIds = "session_id IN (SELECT id FROM exam_sessions WHERE {$examIds})";
        $sessionQuestionIds = "session_question_id IN (SELECT id FROM exam_session_questions WHERE {$sessionIds})";

        $this->db->exec("DELETE FROM exam_session_options WHERE {$sessionQuestionIds}");
        $this->db->exec("DELETE FROM answers WHERE {$sessionQuestionIds}");
        $this->db->exec("DELETE FROM exam_session_questions WHERE {$sessionIds}");
        $this->db->exec("DELETE FROM exam_sessions WHERE {$examIds}");
        $this->db->exec("DELETE FROM exam_question_pool WHERE {$examIds}");
        $this->db->exec("DELETE FROM exam_tokens WHERE {$examIds}");
        $this->db->exec("DELETE FROM exam_classes WHERE {$examIds}");
        $this->db->exec("DELETE FROM exams WHERE title = 'Report Route Exam Test'");
        $this->db->exec("DELETE FROM questions WHERE question_text = 'Tuliskan kesimpulan materi!'");
    }

    public function testRendersExamRecapView(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/recap"]);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Rekap Nilai:', $output);
        $this->assertStringContainsString('Report Route Exam Test', $output);
        $this->assertStringContainsString('Download Laporan PDF', $output);
        $this->assertStringContainsString('Analisis Butir Soal', $output);
    }

    public function testRecapViewShowsStoredLocalTime(): void
    {
        $this->db->prepare('UPDATE exam_sessions SET submitted_at = ? WHERE id = ?')
            ->execute(['2026-11-29 07:30:00', $this->sessionId]);

        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/recap"]);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Kirim 29 Nov 2026 07:30', $output);
        $this->assertStringNotContainsString('Kirim 29 Nov 2026 00:30', $output);
    }

    public function testResultsViewShowsStoredLocalTime(): void
    {
        $studentStmt = $this->db->prepare(
            'SELECT st.id, st.nisn FROM exam_sessions es JOIN students st ON st.id = es.student_id WHERE es.id = ?'
        );
        $studentStmt->execute([$this->sessionId]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        $studentId = (int)$student['id'];
        $originalNisn = $student['nisn'];
        $searchNisn = 'REPORTTZ' . $this->sessionId;

        $this->db->prepare('UPDATE exam_sessions SET submitted_at = ? WHERE id = ?')
            ->execute(['2026-12-31 23:30:00', $this->sessionId]);
        $this->db->prepare('UPDATE students SET nisn = ? WHERE id = ?')->execute([$searchNisn, $studentId]);

        try {
            ob_start();
            $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/reports/results'], ['search' => $searchNisn]);
            $this->router->dispatch($request);
            $output = ob_get_clean();
        } finally {
            $this->db->prepare('UPDATE students SET nisn = ? WHERE id = ?')->execute([$originalNisn, $studentId]);
        }

        $this->assertStringContainsString('31 Dec 2026 23:30', $output);
        $this->assertStringNotContainsString('31 Dec 2026 16:30', $output);
    }

    public function testResultsPageUsesSubjectFilterAndClearEmptyState(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/reports/results']);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Semua Mapel', $output);
        $this->assertStringNotContainsString('Semua Jurusan', $output);
        $this->assertStringContainsString('aria-label="Filter mapel"', $output);
        $this->assertStringContainsString('>NO</th>', $output);
        $this->assertStringContainsString('WAKTU SELESAI', $output);
        $this->assertStringNotContainsString('(ASIA/JAKARTA)', $output);

        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/reports/results'], ['subject_id' => 99999999]);
        $this->router->dispatch($request);
        $filtered = ob_get_clean();

        $this->assertStringContainsString('Belum Ada Hasil Ujian', $filtered);
        $this->assertStringContainsString('Belum ada hasil ujian.', $filtered);
    }

    public function testRendersItemAnalysisView(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/analysis"]);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Analisis Butir Soal', $output);
        $this->assertStringContainsString('Tingkat Kesukaran &amp; Distribusi Jawaban', htmlspecialchars($output, ENT_QUOTES, 'UTF-8'));
        $this->assertStringContainsString('Tuliskan kesimpulan materi!', $output);
    }

    public function testManualGradeRejectsUnknownAnswerWithHttp404(): void
    {
        $_SESSION['_csrf'] = 'report-grade-csrf';
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/api/answers/99999999/grade'],
            [],
            ['_csrf' => 'report-grade-csrf', 'points' => '10']
        );

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
        $this->router->dispatch($request);
    }

    public function testRendersManualGradingView(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/sessions/{$this->sessionId}/grading"]);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Koreksi Jawaban Esai', $output);
        $this->assertStringContainsString('Kesimpulan adalah inti sari pembahasan.', $output);
        $this->assertStringContainsString('Simpan Nilai', $output);
    }

    public function testGeneratesPdfDownloadResponse(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/pdf"]);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        // PDF starts with %PDF-
        $this->assertStringContainsString('%PDF-', $output);
        // Suppress binary output in test runner
        unset($output);
    }

    /** Dispatch route, tulis output biner ke file sementara, lalu muat ulang sebagai spreadsheet. */
    private function captureXlsx(string $uri, array $get = []): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri], $get);
        $this->router->dispatch($request);
        $bytes = ob_get_clean();

        $path = tempnam(sys_get_temp_dir(), 'xlsx_');
        file_put_contents($path, $bytes);

        return IOFactory::load($path);
    }

    public function testExportsResultsExcel(): void
    {
        $ss = $this->captureXlsx('/admin/reports/results/excel');
        $sheet = $ss->getSheetByName('Hasil Ujian');

        $this->assertNotNull($sheet);
        $this->assertSame('No', $sheet->getCell('A1')->getValue());
        $this->assertSame('NIS', $sheet->getCell('B1')->getValue());
        $this->assertSame('Nama Siswa', $sheet->getCell('C1')->getValue());

        // Header berwarna (hijau brand) + freeze baris header
        $this->assertSame('2D5C44', $sheet->getStyle('A1')->getFill()->getStartColor()->getRGB());
        $this->assertSame('A2', $sheet->getFreezePane());

        // NIS disimpan sebagai teks agar nol depan tidak hilang
        $this->assertSame('s', $sheet->getCell('B2')->getDataType());
    }

    public function testExportsAnswersMatrixExcel(): void
    {
        $ss = $this->captureXlsx("/admin/exams/{$this->examId}/answers-excel");
        $sheet = $ss->getSheetByName('Rincian Jawaban');

        $this->assertNotNull($sheet);

        // Baris 1 header matriks, baris 2 KUNCI, baris 3 jawaban siswa pertama
        $this->assertSame('NIS', $sheet->getCell('B1')->getValue());
        $this->assertSame('Nama Siswa', $sheet->getCell('C1')->getValue());
        $this->assertSame('KUNCI', $sheet->getCell('C2')->getValue());
        // Soal esai ada di kolom pertama matriks soal (E), jawaban siswa pertama di baris 3
        $this->assertStringContainsString('Kesimpulan adalah inti sari pembahasan.', (string)$sheet->getCell('E3')->getValue());

        $this->assertSame('E3', $sheet->getFreezePane());
    }

    public function testPickerExcludesDrafts(): void
    {
        // Bersihkan sisa run sebelumnya, lalu buat pasangan ujian: published tampil, draft disembunyikan
        $this->db->exec("DELETE FROM exams WHERE title IN ('Report Picker Published Test', 'Report Draft Picker Test')");

        $published = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, opens_at, closes_at, duration_minutes, status) VALUES (?, ?, 'Report Picker Published Test', '2036-01-01 00:00:00', '2037-01-01 00:00:00', 60, 'published')");
        $published->execute([$this->subjectId(), $this->adminId]);

        $draft = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, opens_at, closes_at, duration_minutes, status) VALUES (?, ?, 'Report Draft Picker Test', '2035-01-01 00:00:00', '2037-01-01 00:00:00', 60, 'draft')");
        $draft->execute([$this->subjectId(), $this->adminId]);

        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/reports/analysis']);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Report Picker Published Test', $output);
        $this->assertStringNotContainsString('Report Draft Picker Test', $output);

        $this->db->exec("DELETE FROM exam_question_pool WHERE exam_id IN (SELECT id FROM exams WHERE title IN ('Report Picker Published Test', 'Report Draft Picker Test'))");
        $this->db->exec("DELETE FROM exams WHERE title IN ('Report Picker Published Test', 'Report Draft Picker Test')");
    }

    public function testResultsPagination(): void
    {
        // Seed 31 sesi agar pagination aktif (25 per halaman)
        $subId = $this->subjectId();
        $classId = (int)$this->db->query('SELECT id FROM classes LIMIT 1')->fetchColumn();
        $studentId = (int)$this->db->query("SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE s.class_id = {$classId} AND u.is_active = 1 LIMIT 1")->fetchColumn();
        if ($studentId <= 0) {
            $studentId = (int)$this->db->query('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.is_active = 1 LIMIT 1')->fetchColumn();
            $classId = (int)$this->db->query("SELECT class_id FROM students WHERE id = {$studentId}")->fetchColumn();
        }
        $this->db->exec("DELETE FROM exams WHERE title LIKE 'Report Pag Test %'");

        $insExam = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, opens_at, closes_at, duration_minutes, status) VALUES (?, ?, ?, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 60, 'published')");
        $insSession = $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at, score, max_score) VALUES (?, ?, 'submitted', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE), 20.00, 20.00)");
        for ($i = 1; $i <= 31; $i++) {
            $insExam->execute([$subId, $this->adminId, 'Report Pag Test ' . $i]);
            $insExam->closeCursor();
            $examId = (int)$this->db->lastInsertId();
            $insSession->execute([$examId, $studentId]);
            $insSession->closeCursor();
        }

        // Halaman 2 tampil dengan indikator pagination
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/reports/results'], ['page' => 2]);
        $this->router->dispatch($request);
        $output = ob_get_clean();
        $this->assertStringContainsString('Halaman 2 dari', $output);
        $this->assertStringContainsString('>26</span>', $output);

        // Filter yang tidak cocok apa pun menampilkan empty state
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/reports/results'], ['search' => 'zzz_no_such_student_zzz']);
        $this->router->dispatch($request);
        $output = ob_get_clean();
        $this->assertStringContainsString('Belum ada hasil ujian.', $output);

        $this->db->exec("DELETE es FROM exam_sessions es JOIN exams e ON e.id = es.exam_id WHERE e.title LIKE 'Report Pag Test %'");
        $this->db->exec("DELETE FROM exams WHERE title LIKE 'Report Pag Test %'");
    }

    private function subjectId(): int
    {
        return (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
    }
}
