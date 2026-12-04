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
use ZipArchive;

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

        $retry = $_SESSION['question_import_retry'] ?? null;
        if (is_array($retry) && is_file((string)($retry['path'] ?? ''))) {
            @unlink((string)$retry['path']);
        }

        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Database::resetConnection();
        unset(
            $_SESSION['user'],
            $_SESSION['_csrf'],
            $_SESSION['question_form_draft'],
            $_SESSION['question_form_error'],
            $_SESSION['question_import_error'],
            $_SESSION['question_import_retry'],
            $_SESSION['flash_error'],
            $_SESSION['flash_success']
        );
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
        $this->assertStringContainsString('Lihat/Edit Soal', $output);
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
        $this->assertStringContainsString('id="questionImportForm"', $output);
        $this->assertStringNotContainsString('Enam jenis soal ditebak otomatis', $output);
        $this->assertStringNotContainsString('Batas berkas', $output);

        $titlePos = strpos($output, '<h1>Import Bank Soal</h1>');
        $backPos = strpos($output, 'Kembali ke Bank Soal');
        $this->assertIsInt($titlePos);
        $this->assertIsInt($backPos);
        $this->assertGreaterThan($titlePos, $backPos);
    }

    public function testImportPageShowsBothTemplatesWithoutQuickFormat(): void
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
        $this->assertStringContainsString('class="import-template-card"', $output);
        $this->assertStringContainsString('Paste Soal di sini', $output);
        $this->assertStringContainsString('id="pasted_text"', $output);
        $this->assertStringNotContainsString('Format cepat', $output);
        $this->assertStringNotContainsString('PG kompleks: kunci "A, C"', $output);
        $this->assertStringNotContainsString('Contoh "Subuh empat rakaat" kuncinya "SALAH"', $output);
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

    public function testSubjectPageKeepsCreateButtonWithoutSummaryOrClassPicker(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $this->assertGreaterThan(0, $subjectId);

        ob_start();
        $request = new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions'],
            ['subject_id' => (string)$subjectId]
        );
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Buat Soal Baru', $output);
        $this->assertStringContainsString('Sub Folder Soal per Kelompok Kelas', $output);

        foreach ([
            'Pilih sub folder kelas untuk melihat daftar soalnya.',
            'Total soal',
            'Soal aktif',
            'Sub folder terisi',
            'Lihat semua soal',
            'Pilih Kelas',
            'Semua Kelas',
        ] as $removed) {
            $this->assertStringNotContainsString($removed, $output);
        }
    }

    public function testQuestionListUsesFloatingSelectionBar(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $classId = (int)$this->db->query('SELECT id FROM classes WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $this->assertGreaterThan(0, $subjectId);
        $this->assertGreaterThan(0, $classId);

        ob_start();
        $request = new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions'],
            ['subject_id' => (string)$subjectId, 'class_id' => (string)$classId]
        );
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('class="bulk-bar bulk-bar--floating"', $output);
        $this->assertStringContainsString('id="checkAllQuestions"', $output);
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

    public function testImportPageGroupsParallelClassOptions(): void
    {
        // Jenjang + tahun ajaran unik agar hanya pasangan ini yang bergabung.
        $suffix = strtoupper(substr(uniqid(), -6));
        $insertClass = $this->db->prepare(
            'INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, ?, ?, 1)'
        );
        $insertClass->execute(["IMP A-{$suffix}", '2099/2100', 99]);
        $classA = (int)$this->db->lastInsertId();
        $insertClass->execute(["IMP B-{$suffix}", '2099/2100', 99]);
        $classB = (int)$this->db->lastInsertId();

        try {
            ob_start();
            $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions/import']);
            $this->router->dispatch($request);
            $output = ob_get_clean();

            // Kelas sejajar tampil sebagai SATU opsi berlabel nama jenjang
            // (XCIX = jenjang 99), bukan dua pilihan terpisah.
            $this->assertSame(
                1,
                preg_match('/<option[^>]*>\s*XCIX\s*<\/option>/', $output),
                'Dropdown import harus menawarkan kelompok kelas sejajar sebagai satu opsi jenjang.'
            );
            $this->assertSame(
                0,
                preg_match('/<option[^>]*>\s*' . preg_quote("IMP B-{$suffix}", '/') . '\s*<\/option>/', $output),
                'Kelas sejajar tidak boleh tampil sebagai opsi terpisah.'
            );
        } finally {
            $this->db->prepare('DELETE FROM classes WHERE id IN (?, ?)')->execute([$classA, $classB]);
        }
    }

    public function testQuestionFormAndFolderFilterUseGradeGroupLabel(): void
    {
        // "Semuanya": form Buat Soal dan filter kelas di halaman akar Bank
        // Soal juga memakai satu opsi berlabel jenjang untuk kelas sejajar.
        $suffix = strtoupper(substr(uniqid(), -6));
        $insertClass = $this->db->prepare(
            'INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, ?, ?, 1)'
        );
        $insertClass->execute(["FRM A-{$suffix}", '2099/2100', 99]);
        $classA = (int)$this->db->lastInsertId();
        $insertClass->execute(["FRM B-{$suffix}", '2099/2100', 99]);
        $classB = (int)$this->db->lastInsertId();

        try {
            ob_start();
            $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions/create']));
            $createHtml = ob_get_clean();
            $this->assertSame(
                1,
                preg_match('/<option[^>]*>\s*XCIX\s*<\/option>/', $createHtml),
                'Form Buat Soal harus menawarkan opsi jenjang gabungan.'
            );
            $this->assertSame(
                0,
                preg_match('/<option[^>]*>\s*' . preg_quote("FRM B-{$suffix}", '/') . '\s*<\/option>/', $createHtml),
                'Form Buat Soal tidak boleh menampilkan rombel terpisah.'
            );

            ob_start();
            $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions']));
            $foldersHtml = ob_get_clean();
            $this->assertSame(
                1,
                preg_match('/<option[^>]*>\s*XCIX\s*<\/option>/', $foldersHtml),
                'Filter kelas halaman akar Bank Soal harus memakai opsi jenjang gabungan.'
            );
            $this->assertSame(
                0,
                preg_match('/<option[^>]*>\s*' . preg_quote("FRM B-{$suffix}", '/') . '\s*<\/option>/', $foldersHtml),
                'Filter kelas tidak boleh menampilkan rombel terpisah.'
            );
        } finally {
            $this->db->prepare('DELETE FROM classes WHERE id IN (?, ?)')->execute([$classA, $classB]);
        }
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
        $this->assertStringContainsString('class="page-head page-head--import-preview"', $output);
        $this->assertStringNotContainsString('class="import-sum"', $output);
        $this->assertStringNotContainsString('Ringkasan Validasi', $output);
        $this->assertStringNotContainsString('statNeedsFixCount', $output);
        $this->assertStringContainsString('id="needsFixBannerTitle"', $output);
        $this->assertStringContainsString('import-note--compact', $output);
        $this->assertStringContainsString('Soal tetap ada di pratinjau.', $output);
        $this->assertStringNotContainsString('Soal yang formatnya belum lengkap tidak dibuang.', $output);
        $this->assertStringContainsString('class="import-section-head"', $output);
        $this->assertStringContainsString('class="import-type-chip"', $output);
        $this->assertStringContainsString('class="import-option is-correct"', $output);
        $this->assertStringContainsString('class="import-confirm"', $output);
    }

    public function testImportPreviewWarningUsesReviewNotice(): void
    {
        $path = $this->createNoSubjectDocx();
        $previousFiles = $_FILES;
        $_FILES['excel'] = [
            'name' => 'SOAL PJOK KELAS 10.docx',
            'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ];

        try {
            ob_start();
            $this->dispatch($this->post('/admin/questions/import/preview'));
            $output = ob_get_clean();
        } finally {
            $_FILES = $previousFiles;
            @unlink($path);
        }

        $this->assertStringContainsString('id="importWarningsBanner"', $output);
        $this->assertStringContainsString('id="importWarningsTitle"', $output);
        $this->assertStringContainsString('Mapel PJOK dikenali otomatis dari nama berkas', $output);
        $this->assertStringContainsString('Periksa pratinjau sebelum menyimpan.', $output);
        $this->assertStringContainsString('<li>', $output);
        $this->assertStringNotContainsString('style="border-left:4px solid', $output);
    }

    public function testImportPreviewStylesStayScopedToReviewComponents(): void
    {
        $css = (string)file_get_contents(dirname(__DIR__, 2) . '/public/assets/css/app.css');

        foreach ([
            '.import-review {',
            '.import-review__meter {',
            '.import-metric--valid {',
            '.import-note--warning {',
            '.import-section-head {',
            '.import-col-subject--wide {',
            '.import-option.is-correct {',
            '.import-confirm {',
            '.import-option__text { min-width: 0; flex: 1 1 auto; overflow-wrap: anywhere; }',
            '.page-head--import-preview .page-actions .btn { display: inline-flex; align-items: center; min-height: 44px; }',
            '.import-review__meter span { transition: none; }',
        ] as $selector) {
            $this->assertStringContainsString($selector, $css);
        }
    }

    public function testRemovedSubjectSummaryAndClassPickerStylesAreGone(): void
    {
        $css = (string)file_get_contents(dirname(__DIR__, 2) . '/public/assets/css/app.css');

        foreach (['.subject-summary {', '.subject-summary-link {', '.class-picker {', '.class-picker .filter-select {'] as $selector) {
            $this->assertStringNotContainsString($selector, $css);
        }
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

    public function testParallelClassFoldersAreMergedAndFilterExpands(): void
    {
        $code = 'QPAR-' . bin2hex(random_bytes(4));
        $stmt = $this->db->prepare(
            "INSERT INTO subjects (code, name, curriculum_group, is_active) VALUES (?, 'Mapel Uji Kelas Sejajar', 'dinas', 1)"
        );
        $stmt->execute([$code]);
        $subjectId = (int)$this->db->lastInsertId();

        // Jenjang + tahun ajaran unik agar hanya pasangan ini yang bergabung.
        $suffix = strtoupper(substr(uniqid(), -6));
        $insertClass = $this->db->prepare(
            'INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, ?, ?, 1)'
        );
        $insertClass->execute(["XII A-{$suffix}", '2099/2100', 99]);
        $classA = (int)$this->db->lastInsertId();
        $insertClass->execute(["XII B-{$suffix}", '2099/2100', 99]);
        $classB = (int)$this->db->lastInsertId();

        $insertQ = $this->db->prepare(
            "INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, default_points, is_active)
             VALUES (?, ?, ?, 'single_choice', ?, 1.00, 1)"
        );
        $insertQ->execute([$subjectId, $classA, $this->adminUser['id'], "Soal sejajar A {$suffix}"]);
        $qidA = (int)$this->db->lastInsertId();
        $insertQ->execute([$subjectId, $classB, $this->adminUser['id'], "Soal sejajar B {$suffix}"]);
        $qidB = (int)$this->db->lastInsertId();

        try {
            // Halaman sub folder: kedua kelas sejajar tampil sebagai SATU
            // folder berlabel nama jenjang (XCIX = jenjang 99).
            ob_start();
            $this->dispatch(new Request(
                ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions'],
                ['subject_id' => (string)$subjectId]
            ));
            $foldersHtml = ob_get_clean();
            $this->assertStringContainsString(
                'XCIX',
                $foldersHtml,
                'Kelas sejajar harus digabung menjadi satu sub folder berlabel jenjang.'
            );
            $this->assertStringNotContainsString(
                "XII A-{$suffix}",
                $foldersHtml,
                'Nama rombel terpisah tidak boleh tampil di halaman sub folder.'
            );
            $this->assertStringNotContainsString("XII B-{$suffix}", $foldersHtml);

            // Menyaring satu kelas ikut menampilkan soal kelas sejajar lain.
            ob_start();
            $this->dispatch(new Request(
                ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions'],
                ['subject_id' => (string)$subjectId, 'class_id' => (string)$classA]
            ));
            $listHtml = ob_get_clean();
            $this->assertStringContainsString("Soal sejajar A {$suffix}", $listHtml);
            $this->assertStringContainsString(
                "Soal sejajar B {$suffix}",
                $listHtml,
                'Filter satu kelas harus memperluas ke seluruh kelas sejajar.'
            );
        } finally {
            $this->db->prepare('DELETE FROM questions WHERE id IN (?, ?)')->execute([$qidA, $qidB]);
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
            $this->db->prepare('DELETE FROM classes WHERE id IN (?, ?)')->execute([$classA, $classB]);
        }
    }

    public function testFailedUploadReturnsToImportPageWithExplanation(): void
    {
        $previousFiles = $_FILES;
        $_FILES['excel'] = [
            'name' => 'soal_besar.docx',
            'tmp_name' => '',
            'error' => UPLOAD_ERR_INI_SIZE,
            'size' => 0,
        ];

        try {
            ob_start();
            $this->dispatch($this->post('/admin/questions/import/preview'));
            ob_end_clean();
        } finally {
            $_FILES = $previousFiles;
        }

        $this->assertSame(302, Response::$lastStatusCode);
        $this->assertStringStartsWith('/admin/questions/import', (string)Response::$lastRedirect);

        ob_start();
        $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions/import']));
        $html = ob_get_clean();

        $this->assertStringContainsString('Import belum dapat diproses', $html);
        $this->assertStringContainsString('upload_max_filesize', $html);
        $this->assertStringNotContainsString('Kesalahan 422', $html);
        $this->assertStringNotContainsString('Permintaan tidak dapat diproses', $html);
    }

    public function testFailedWordImportCanBeRetriedWithSubjectAndRawText(): void
    {
        $this->assertGreaterThan(1, (int)$this->db->query('SELECT COUNT(*) FROM subjects WHERE is_active = 1')->fetchColumn());

        $path = $this->createNoSubjectDocx();
        $previousFiles = $_FILES;
        $_FILES['excel'] = [
            'name' => 'tanpa_mapel.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ];

        try {
            ob_start();
            $this->dispatch($this->post('/admin/questions/import/preview'));
            ob_end_clean();
        } finally {
            $_FILES = $previousFiles;
        }

        $retry = $_SESSION['question_import_retry'] ?? null;
        $this->assertIsArray($retry);
        $this->assertFileExists((string)($retry['path'] ?? ''));

        ob_start();
        $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions/import']));
        $html = ob_get_clean();

        $this->assertStringContainsString('Mata pelajaran tidak terdeteksi', $html);
        $this->assertStringContainsString('Baca ulang berkas ini', $html);
        $this->assertStringContainsString('name="retry_token" value="' . $retry['token'] . '"', $html);

        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        ob_start();
        $this->dispatch($this->post('/admin/questions/import/preview', [
            'retry_token' => (string)$retry['token'],
            'subject_id' => (string)$subjectId,
        ]));
        $previewHtml = ob_get_clean();

        $this->assertStringContainsString('Teks dibaca mentah sebagai soal esai', $previewHtml);
        $this->assertStringContainsString('Naskah tanpa mapel untuk diuji.', $previewHtml);
        $this->assertArrayNotHasKey('question_import_retry', $_SESSION);

        @unlink($path);
    }

    public function testPasteImportPreviewReadsPastedText(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $this->assertGreaterThan(0, $subjectId);

        ob_start();
        $this->dispatch($this->post('/admin/questions/import/preview', [
            'mode' => 'paste',
            'subject_id' => (string)$subjectId,
            'pasted_text' => "1. Hasil dari 6 x 7 adalah ...\nA. 40\nB. 42\nC. 44\nD. 46\nKunci: B\n",
        ]));
        $output = ob_get_clean();

        $this->assertStringContainsString('Hasil dari 6 x 7 adalah', $output);
        $this->assertStringContainsString('class="import-option is-correct"', $output);
    }

    public function testPasteImportSupportsEveryQuestionType(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $this->assertGreaterThan(0, $subjectId);

        $text = "1. Hasil dari 8 x 9 adalah ...\nA. 70\nB. 72\nC. 74\nD. 76\nKunci: B\n\n"
            . "2. Pilih dua pernyataan yang benar tentang bilangan prima.\nA. 2 prima\nB. 4 prima\nC. 7 prima\nD. 9 prima\nKunci: A, C\n\n"
            . "3. Shalat Subuh terdiri dari empat rakaat.\nA. Benar\nB. Salah\nKunci: SALAH\n\n"
            . "4. Pasangkan istilah dengan artinya.\nA. Ibadah = Penyembahan\nB. Syukur = Terima kasih\nC. Sabar = Menahan diri\nJawaban: A-1, B-2, C-3\n\n"
            . "5. Satuan internasional untuk suhu adalah ...\nJawaban: Kelvin | K\n\n"
            . "6. Jelaskan manfaat shalat bagi kehidupan sehari-hari.\n";

        ob_start();
        $this->dispatch($this->post('/admin/questions/import/preview', [
            'mode' => 'paste',
            'subject_id' => (string)$subjectId,
            'pasted_text' => $text,
        ]));
        $output = ob_get_clean();

        foreach (['single_choice', 'multiple_choice', 'true_false', 'matching', 'short_answer', 'essay'] as $type) {
            $this->assertStringContainsString('data-type="' . $type . '"', $output, 'Tipe ' . $type . ' tidak terbaca dari tempelan.');
        }
    }

    public function testWordImportCommitRedirectsToTargetClass(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $classId = (int)$this->db->query('SELECT id FROM classes WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $this->assertGreaterThan(0, $subjectId);
        $this->assertGreaterThan(0, $classId);

        $batchId = 'redirect_word_' . bin2hex(random_bytes(4));
        $this->seedImportBatch($batchId, $subjectId, $classId, 'single_choice');
        $maxBefore = (int)$this->db->query('SELECT COALESCE(MAX(id), 0) FROM questions')->fetchColumn();

        $this->dispatch($this->post('/admin/questions/import/commit', [
            'batch_id' => $batchId,
            'source' => 'word',
        ]));

        $this->assertSame(
            '/admin/questions?subject_id=' . $subjectId . '&class_id=' . $classId,
            Response::$lastRedirect
        );
        $this->trackQuestionsAfter($maxBefore);
    }

    public function testExcelImportCommitWithoutClassRedirectsToSubjectFolders(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $this->assertGreaterThan(0, $subjectId);

        $batchId = 'redirect_excel_' . bin2hex(random_bytes(4));
        $this->seedImportBatch($batchId, $subjectId, null, 'single_choice');
        $maxBefore = (int)$this->db->query('SELECT COALESCE(MAX(id), 0) FROM questions')->fetchColumn();

        $this->dispatch($this->post('/admin/questions/import/commit', [
            'batch_id' => $batchId,
            'source' => 'excel',
        ]));

        $this->assertSame(
            '/admin/questions?subject_id=' . $subjectId,
            Response::$lastRedirect
        );
        $this->trackQuestionsAfter($maxBefore);
    }

    public function testImportUpdateRowRouteUpdatesRowInBatch(): void
    {
        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($admin);
        $_SESSION['user'] = $admin;

        $subjectId = (int)$this->db->query('SELECT id FROM subjects WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        $batchId = 'batch_route_test_' . bin2hex(random_bytes(4));

        $_SESSION['question_import_batch_' . $batchId] = [
            'user_id' => (int)$admin['id'],
            'source' => 'excel',
            'rows' => [
                [
                    'row_index' => 1,
                    'subject_id' => $subjectId,
                    'class_id' => null,
                    'question_type' => 'single_choice',
                    'question_text' => 'Teks awal sebelum edit',
                    'options' => [],
                    'correct_answer' => '',
                    'explanation' => '',
                    'topic' => null,
                    'status' => 'needs_fix',
                    'errors' => ['Kunci kosong'],
                ],
            ],
            'valid_rows' => [],
            'created_at' => time(),
        ];

        $request = $this->post('/admin/questions/import/row', [
            'batch_id' => $batchId,
            'row_index' => 1,
            'question_type' => 'single_choice',
            'question_text' => 'Teks setelah berhasil diedit',
            'options_text' => "A. Pilihan Satu\nB. Pilihan Dua",
            'correct_answer' => 'A',
            'topic' => 'Bab Baru',
            'explanation' => 'Pembahasan lengkap',
            '_format' => 'json',
        ]);

        ob_start();
        try {
            $this->dispatch($request);
        } finally {
            ob_end_clean();
        }

        $sessionBatch = $_SESSION['question_import_batch_' . $batchId];
        $this->assertSame('valid', $sessionBatch['rows'][0]['status']);
        $this->assertSame('Teks setelah berhasil diedit', $sessionBatch['rows'][0]['question_text']);
        $this->assertSame('A', $sessionBatch['rows'][0]['correct_answer']);
        $this->assertCount(1, $sessionBatch['valid_rows']);
    }

    public function testImportUpdateRowRouteForbiddenForOtherUser(): void
    {
        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($admin);
        $_SESSION['user'] = $admin;

        $batchId = 'batch_route_forbidden_' . bin2hex(random_bytes(4));
        $_SESSION['question_import_batch_' . $batchId] = [
            'user_id' => (int)$admin['id'] + 9999,
            'source' => 'excel',
            'rows' => [
                [
                    'row_index' => 1,
                    'status' => 'needs_fix',
                ],
            ],
            'created_at' => time(),
        ];

        $this->expectException(\App\Core\HttpException::class);
        $this->expectExceptionCode(403);

        $request = $this->post('/admin/questions/import/row', [
            'batch_id' => $batchId,
            'row_index' => 1,
            'question_type' => 'single_choice',
            'question_text' => 'Percobaan edit tidak sah',
            'options_text' => "A. 1\nB. 2",
            'correct_answer' => 'A',
        ]);

        ob_start();
        try {
            $this->dispatch($request);
        } finally {
            ob_end_clean();
        }
    }

    private function seedImportBatch(string $batchId, int $subjectId, ?int $classId, string $type): void
    {
        $_SESSION['question_import_batch_' . $batchId] = [
            'valid_rows' => [[
                'subject_id' => $subjectId,
                'class_id' => $classId,
                'question_type' => $type,
                'question_text' => 'Teks soal untuk uji redirect.',
                'explanation' => '',
                'topic' => null,
                'options' => [
                    ['option_key' => 'A', 'option_text' => 'Benar', 'match_text' => null, 'is_correct' => 1],
                    ['option_key' => 'B', 'option_text' => 'Salah', 'match_text' => null, 'is_correct' => 0],
                ],
                'image_temp' => '',
            ]],
            'temp_dir' => '',
            'created_at' => time(),
        ];
    }

    private function trackQuestionsAfter(int $maxBefore): void
    {
        $stmt = $this->db->prepare('SELECT id FROM questions WHERE id > ?');
        $stmt->execute([$maxBefore]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $questionId) {
            $this->createdQuestionIds[] = (int)$questionId;
        }
    }

    private function createNoSubjectDocx(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'q_no_subject_') . '.docx';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>'
        );
        $zip->addFromString(
            '_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>'
        );
        $zip->addFromString(
            'word/_rels/document.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>'
        );
        $zip->addFromString(
            'word/document.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . '<w:p><w:r><w:t>Naskah tanpa mapel untuk diuji.</w:t></w:r></w:p>'
            . '</w:body></w:document>'
        );
        $zip->close();

        return $path;
    }
}

