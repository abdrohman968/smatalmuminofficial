<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Auth;
use App\Core\Database;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PDO;

final class QuestionWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private array $adminUser;
    private string $csrf = 'question-route-csrf';
    /** @var int[] Soal yang dibuat tests dan dibersihkan di tearDown. */
    private array $createdQuestionIds = [];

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
        $this->adminUser = $admin;

        // Simulate admin session
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['user'] = [
            'id' => (int)$admin['id'],
            'username' => $admin['username'],
            'name' => $admin['full_name'],
            'role' => $admin['role'],
        ];
        $_SESSION['_csrf'] = $this->csrf;

        Response::$exitOnSend = false;
        Response::$lastRedirect = null;
        Response::$lastJsonData = null;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        foreach ($this->createdQuestionIds as $questionId) {
            $this->db->prepare('DELETE FROM questions WHERE id = ?')->execute([$questionId]);
        }

        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf'], $_SESSION['question_form_draft'], $_SESSION['question_form_error']);
    }

    private function post(string $path, array $body = []): Request
    {
        return new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path],
            [],
            array_merge(['_csrf' => $this->csrf], $body)
        );
    }

    private function dispatch(Request $request): void
    {
        try {
            $this->router->dispatch($request);
        } catch (\Exception $exception) {
            if ($exception->getMessage() !== 'EXIT_SIMULATED') {
                throw $exception;
            }
        }
    }

    public function testRendersQuestionIndexRoute(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions']);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Bank Soal', $output);
        $this->assertStringContainsString('Tambah Soal Baru', $output);
    }

    public function testRendersQuestionCreateRoute(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions/create']);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Tambah Butir Soal Baru', $output);
        $this->assertStringContainsString('Pilihan Jawaban (Opsi)', $output);
    }

    public function testRendersQuestionImportRoute(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions/import']);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Import Bank Soal', $output);
        $this->assertStringContainsString('class="back-link import-back-link"', $output);
        $this->assertStringContainsString('<div class="page-actions">', $output);
        $this->assertStringContainsString('Unggah file soal', $output);

        $titlePos = strpos($output, '<h1>Import Bank Soal</h1>');
        $backPos = strpos($output, 'Kembali ke Bank Soal');
        $this->assertIsInt($titlePos);
        $this->assertIsInt($backPos);
        $this->assertGreaterThan($titlePos, $backPos);
    }

    public function testImportPageShowsBothTemplatesAndShortGuide(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions/import']);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('href="/admin/questions/import/template"', $output);
        $this->assertStringContainsString('href="/admin/questions/import/template/word"', $output);
        $this->assertStringContainsString('Belum ada soal tersimpan sebelum pratinjau disetujui.', $output);
        $this->assertStringContainsString('Excel .xlsx', $output);
        $this->assertStringContainsString('Word .docx', $output);
        $this->assertStringContainsString('Format cepat', $output);
        $this->assertStringContainsString('PG kompleks: kunci "A, C"', $output);
        $this->assertStringContainsString('Contoh "Subuh empat rakaat" kuncinya "SALAH"', $output);
        $this->assertStringNotContainsString('Validasi &amp; Buka Preview', $output);
    }

    public function testFolderCardImportLinkPrefillsSubject(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $this->assertGreaterThan(0, $subjectId);

        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions']);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString(
            'href="/admin/questions/import?subject_id=' . $subjectId . '"',
            $output,
            'Tombol Import Soal di kartu bank soal harus membawa mapel yang dipilih.'
        );
    }

    public function testImportPagePreselectsSubjectFromQuery(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $this->assertGreaterThan(0, $subjectId);

        ob_start();
        $request = new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions/import'],
            ['subject_id' => (string)$subjectId]
        );
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertMatchesRegularExpression(
            '/<option value="' . $subjectId . '"\s+selected>/',
            $output,
            'Halaman import harus memilih mapel dari kartu yang diklik.'
        );
    }

    public function testImportPreviewCancelKeepsSubjectPrefill(): void
    {
        $subject = $this->db->query('SELECT id, code FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $subjectId = (int)$subject['id'];
        $this->assertGreaterThan(0, $subjectId);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'kunci_jawaban']], null, 'A1');
        $sheet->fromArray([
            [$subject['code'], 'single_choice', 'Soal uji pratinjau import', 'A', 'B', 'C', 'D', 'C'],
        ], null, 'A2');

        $tempFile = tempnam(sys_get_temp_dir(), 'q_prev_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        $previousFiles = $_FILES;
        $_FILES['excel'] = [
            'name' => 'soal_preview.xlsx',
            'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'tmp_name' => $tempFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tempFile),
        ];

        try {
            ob_start();
            $request = new Request(
                ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/admin/questions/import/preview'],
                [],
                ['_csrf' => $this->csrf, 'subject_id' => (string)$subjectId]
            );
            $this->router->dispatch($request);
            $output = ob_get_clean();
        } finally {
            $_FILES = $previousFiles;
            @unlink($tempFile);
        }

        $this->assertStringContainsString(
            'href="/admin/questions/import?subject_id=' . $subjectId . '"',
            $output,
            'Batal dari pratinjau harus kembali dengan mapel yang sama.'
        );
    }

    public function testDuplicateKeepsClassAndTopic(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $classId = (int)$this->db->query('SELECT id FROM classes LIMIT 1')->fetchColumn();

        $stmt = $this->db->prepare(
            "INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, topic, is_active)
             VALUES (?, ?, ?, 'single_choice', 'Soal duplikat uji kelas dan topik', 'Aljabar', 1)"
        );
        $stmt->execute([$subjectId, $classId, $this->adminUser['id']]);
        $sourceId = (int)$this->db->lastInsertId();
        $this->createdQuestionIds[] = $sourceId;

        $this->dispatch($this->post('/admin/questions/' . $sourceId . '/duplicate'));

        preg_match('#/admin/questions/(\d+)/edit#', (string)Response::$lastRedirect, $matches);
        $this->assertNotEmpty($matches, 'Duplikat harus mengarah ke form edit salinan.');
        $duplicateId = (int)($matches[1] ?? 0);
        $this->createdQuestionIds[] = $duplicateId;

        $check = $this->db->prepare('SELECT class_id, topic FROM questions WHERE id = ?');
        $check->execute([$duplicateId]);
        $row = $check->fetch(PDO::FETCH_ASSOC);

        $this->assertSame($classId, (int)$row['class_id']);
        $this->assertSame('Aljabar', (string)$row['topic']);
    }

    public function testStoreRejectsUnknownSubjectAndClassWithFormError(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();

        $this->dispatch($this->post('/admin/questions', [
            'subject_id' => 9999999,
            'question_type' => 'single_choice',
            'question_text' => 'Soal dengan mapel tidak ada',
            'options' => ['A' => 'Satu', 'B' => 'Dua'],
            'correct_answer' => 'A',
        ]));

        $this->assertSame('/admin/questions/create', Response::$lastRedirect);
        $formError = $_SESSION['question_form_error'] ?? [];
        $this->assertStringContainsString('Mata pelajaran tidak ditemukan', (string)($formError['message'] ?? ''));

        $this->dispatch($this->post('/admin/questions', [
            'subject_id' => $subjectId,
            'class_id' => 9999999,
            'question_type' => 'single_choice',
            'question_text' => 'Soal dengan kelas tidak ada',
            'options' => ['A' => 'Satu', 'B' => 'Dua'],
            'correct_answer' => 'A',
        ]));

        $this->assertSame('/admin/questions/create', Response::$lastRedirect);
        $formError = $_SESSION['question_form_error'] ?? [];
        $this->assertStringContainsString('Kelompok kelas tidak ditemukan', (string)($formError['message'] ?? ''));
    }

    public function testQuestionListModalRendersExplanationSection(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();

        ob_start();
        $this->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions'],
            ['subject_id' => (string)$subjectId, 'class_id' => '0']
        ));
        $output = ob_get_clean();

        $this->assertStringContainsString('question.explanation', $output);
        $this->assertStringContainsString('qp-explanation', $output);
    }

    public function testPreviewReturnsFormulaHtmlAndExplanation(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $questionText = '<p>Hitung <span class="m-math" data-plain="1/2">1/2</span> sekarang.</p>';
        $stmt = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, explanation, is_active)
             VALUES (?, ?, 'single_choice', ?, '<p>Karena 1/2()</p>', 1)"
        );
        $stmt->execute([$subjectId, $this->adminUser['id'], $questionText]);
        $questionId = (int)$this->db->lastInsertId();
        $this->createdQuestionIds[] = $questionId;

        ob_start();
        $this->dispatch(new Request([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/admin/questions/' . $questionId . '/preview',
        ]));
        ob_end_clean();

        $data = Response::$lastJsonData;
        $this->assertSame(200, Response::$lastStatusCode);
        $this->assertTrue($data['ok'] ?? false);
        $this->assertStringContainsString('data-plain="1/2"', (string)($data['question']['question_text'] ?? ''));
        $this->assertStringContainsString('Karena', (string)($data['question']['explanation'] ?? ''));
    }

    public function testPreviewMissingQuestionReturns404(): void
    {
        ob_start();
        $this->dispatch(new Request([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/admin/questions/99999999/preview',
        ]));
        ob_end_clean();

        $this->assertSame(404, Response::$lastStatusCode);
        $this->assertFalse(Response::$lastJsonData['ok'] ?? true);
    }

    public function testPostToEditRouteSavesQuestion(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $stmt = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, is_active)
             VALUES (?, ?, 'single_choice', 'Soal lama', 1)"
        );
        $stmt->execute([$subjectId, $this->adminUser['id']]);
        $questionId = (int)$this->db->lastInsertId();
        $this->createdQuestionIds[] = $questionId;

        $this->dispatch($this->post('/admin/questions/' . $questionId, [
            'subject_id' => (string)$subjectId,
            'question_type' => 'single_choice',
            'question_text' => 'Soal tersimpan lewat rute edit',
            'options' => ['A' => 'Satu', 'B' => 'Dua'],
            'correct_answer' => 'A',
        ]));

        $check = $this->db->prepare('SELECT question_text FROM questions WHERE id = ?');
        $check->execute([$questionId]);
        $this->assertStringContainsString(
            'Soal tersimpan lewat rute edit',
            (string)$check->fetchColumn()
        );
    }

    public function testEditDraftKeepsIdentityAndDoesNotLeakToOtherQuestion(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $insert = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, is_active)
             VALUES (?, ?, 'single_choice', 'Soal awal', 1)"
        );
        $insert->execute([$subjectId, $this->adminUser['id']]);
        $firstId = (int)$this->db->lastInsertId();
        $insert->execute([$subjectId, $this->adminUser['id']]);
        $secondId = (int)$this->db->lastInsertId();
        $this->createdQuestionIds[] = $firstId;
        $this->createdQuestionIds[] = $secondId;

        $this->dispatch($this->post('/admin/questions/' . $firstId, [
            'subject_id' => 9999999,
            'question_type' => 'single_choice',
            'question_text' => 'Draf khusus soal pertama',
            'options' => ['A' => 'Satu', 'B' => 'Dua'],
            'correct_answer' => 'A',
        ]));
        $this->assertSame('/admin/questions/' . $firstId . '/edit', Response::$lastRedirect);

        ob_start();
        $this->dispatch(new Request([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/admin/questions/' . $firstId . '/edit',
        ]));
        $firstHtml = ob_get_clean();

        $this->assertStringContainsString('Soal #' . $firstId, $firstHtml);
        $this->assertStringContainsString('action="/admin/questions/' . $firstId . '"', $firstHtml);
        $this->assertStringContainsString('Draf khusus soal pertama', $firstHtml);
        $this->assertStringNotContainsString('action="/admin/questions/0"', $firstHtml);

        ob_start();
        $this->dispatch(new Request([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/admin/questions/' . $secondId . '/edit',
        ]));
        $secondHtml = ob_get_clean();

        $this->assertStringContainsString('Soal #' . $secondId, $secondHtml);
        $this->assertStringContainsString('action="/admin/questions/' . $secondId . '"', $secondHtml);
        $this->assertStringNotContainsString('Draf khusus soal pertama', $secondHtml);
    }

    public function testPreviewForTeacherOtherQuestionReturns403(): void
    {
        $teacher = $this->db->query("SELECT * FROM users WHERE role = 'teacher' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertNotEmpty($teacher);

        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $stmt = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, is_active)
             VALUES (?, ?, 'single_choice', 'Soal milik admin', 1)"
        );
        $stmt->execute([$subjectId, $this->adminUser['id']]);
        $questionId = (int)$this->db->lastInsertId();
        $this->createdQuestionIds[] = $questionId;

        $adminSession = $_SESSION['user'];
        $_SESSION['user'] = [
            'id' => (int)$teacher['id'],
            'username' => (string)$teacher['username'],
            'name' => (string)$teacher['full_name'],
            'role' => 'teacher',
        ];

        try {
            ob_start();
            $this->dispatch(new Request([
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => '/admin/questions/' . $questionId . '/preview',
            ]));
            ob_end_clean();

            $this->assertSame(403, Response::$lastStatusCode);
            $this->assertFalse(Response::$lastJsonData['ok'] ?? true);
        } finally {
            $_SESSION['user'] = $adminSession;
        }
    }

    public function testEditKeepsInactiveSubjectAndClassSelected(): void
    {
        $row = $this->db->query(
            'SELECT s.id AS subject_id, c.id AS class_id FROM subjects s CROSS JOIN classes c LIMIT 1'
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertNotEmpty($row);

        $subjectId = (int)$row['subject_id'];
        $classId = (int)$row['class_id'];
        $this->db->prepare('UPDATE subjects SET is_active = 0 WHERE id = ?')->execute([$subjectId]);
        $this->db->prepare('UPDATE classes SET is_active = 0 WHERE id = ?')->execute([$classId]);

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, is_active)
                 VALUES (?, ?, ?, 'single_choice', 'Soal mapel nonaktif', 1)"
            );
            $stmt->execute([$subjectId, $classId, $this->adminUser['id']]);
            $questionId = (int)$this->db->lastInsertId();
            $this->createdQuestionIds[] = $questionId;

            ob_start();
            $this->dispatch(new Request([
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => '/admin/questions/' . $questionId . '/edit',
            ]));
            $html = ob_get_clean();

            $this->assertStringContainsString('value="' . $subjectId . '" selected', $html);
            $this->assertStringContainsString('value="' . $classId . '" selected', $html);
            $this->assertStringContainsString('action="/admin/questions/' . $questionId . '"', $html);
        } finally {
            $this->db->prepare('UPDATE subjects SET is_active = 1 WHERE id = ?')->execute([$subjectId]);
            $this->db->prepare('UPDATE classes SET is_active = 1 WHERE id = ?')->execute([$classId]);
        }
    }

    public function testClassFoldersHideEmptyGeneralFolder(): void
    {
        $code = 'QFOLD-' . bin2hex(random_bytes(4));
        $stmt = $this->db->prepare(
            "INSERT INTO subjects (code, name, curriculum_group, is_active) VALUES (?, 'Mapel Uji Folder Kosong', 'dinas', 1)"
        );
        $stmt->execute([$code]);
        $subjectId = (int)$this->db->lastInsertId();

        try {
            ob_start();
            $this->dispatch(new Request(
                ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions'],
                ['subject_id' => (string)$subjectId]
            ));
            $html = ob_get_clean();

            $this->assertStringNotContainsString('Umum (Tanpa Kelas)', $html);
            $this->assertStringNotContainsString('class_id=0', $html);
        } finally {
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
        }
    }

    public function testClassFoldersKeepGeneralFolderWhenItHasQuestions(): void
    {
        $code = 'QFOLD-' . bin2hex(random_bytes(4));
        $stmt = $this->db->prepare(
            "INSERT INTO subjects (code, name, curriculum_group, is_active) VALUES (?, 'Mapel Uji Folder Umum', 'dinas', 1)"
        );
        $stmt->execute([$code]);
        $subjectId = (int)$this->db->lastInsertId();
        $questionId = 0;

        try {
            $insert = $this->db->prepare(
                "INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, is_active)
                 VALUES (?, NULL, ?, 'single_choice', 'Soal tanpa kelas', 1)"
            );
            $insert->execute([$subjectId, $this->adminUser['id']]);
            $questionId = (int)$this->db->lastInsertId();

            ob_start();
            $this->dispatch(new Request(
                ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions'],
                ['subject_id' => (string)$subjectId]
            ));
            $html = ob_get_clean();

            $this->assertStringContainsString('Umum (Tanpa Kelas)', $html);
            $this->assertStringContainsString('class_id=0', $html);
        } finally {
            if ($questionId > 0) {
                $this->db->prepare('DELETE FROM questions WHERE id = ?')->execute([$questionId]);
            }
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
        }
    }
}

