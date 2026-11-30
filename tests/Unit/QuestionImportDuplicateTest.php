<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use App\Services\AuditService;
use App\Services\MediaService;
use App\Services\QuestionImportDuplicateDetector;
use App\Services\QuestionImportService;
use App\Services\WordQuestionImportService;
use PDO;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class QuestionImportDuplicateTest extends TestCase
{
    private PDO $db;
    private QuestionImportService $service;
    private WordQuestionImportService $wordService;
    private int $userId;
    private int $subjectId;
    private int $otherSubjectId;
    private int $classId;
    private string $marker;
    private string $tempDir;
    private string $mediaDir;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $this->db->exec(
            "INSERT INTO subjects (code, name, is_active)
             VALUES ('MAT-10', 'Matematika X', 1), ('PJOK', 'PJOK', 1)
             ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1"
        );

        $this->userId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $this->subjectId = (int)$this->db->query("SELECT id FROM subjects WHERE code = 'MAT-10' LIMIT 1")->fetchColumn();
        $this->otherSubjectId = (int)$this->db->query("SELECT id FROM subjects WHERE code = 'PJOK' LIMIT 1")->fetchColumn();
        $this->classId = (int)$this->db->query("SELECT id FROM classes ORDER BY id ASC LIMIT 1")->fetchColumn();
        $this->marker = 'imptest' . bin2hex(random_bytes(5));

        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'p22_' . bin2hex(random_bytes(5));
        mkdir($this->tempDir, 0777, true);
        $this->mediaDir = $this->tempDir . DIRECTORY_SEPARATOR . 'media';
        mkdir($this->mediaDir, 0777, true);

        $audit = new AuditService($this->db);
        $this->service = new QuestionImportService($this->db, $audit);
        $this->wordService = new WordQuestionImportService(
            $this->db,
            $audit,
            new MediaService($this->mediaDir)
        );
    }

    protected function tearDown(): void
    {
        $this->db->prepare('DELETE FROM questions WHERE question_text LIKE ?')
            ->execute(['%' . $this->marker . '%']);
        Database::resetConnection();
        $this->removeDir($this->tempDir);
    }

    public function testReimportingSameExcelFileSkipsAllDuplicates(): void
    {
        $path = $this->makeSpreadsheet([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', 'single_choice', 'Ibu kota Indonesia? ' . $this->marker, 'Jakarta', 'Bandung', 'A'],
            ['MAT-10', 'essay', 'Hitung 1/2 + x^2 dan اَلْحَمْدُ ' . $this->marker, '', '', ''],
        ]);

        $first = $this->preview($path);
        $this->assertSame(2, $first['valid_count']);
        $this->assertSame(0, $first['duplicate_count']);

        $commit = $this->service->commit($first['batch_id'], $this->userId);
        $this->assertSame(2, $commit['imported']);
        $this->assertSame(0, $commit['skipped_duplicate']);

        // Perbedaan default_points tidak menjadikan soal identik sebagai soal baru.
        $this->db->prepare('UPDATE questions SET default_points = 9.5 WHERE question_text LIKE ?')
            ->execute(['%' . $this->marker . '%']);

        $second = $this->preview($path);
        $this->assertSame(0, $second['valid_count']);
        $this->assertSame(2, $second['duplicate_count']);
        foreach ($second['duplicate_rows'] as $row) {
            $this->assertStringContainsString('bank soal', $row['duplicate_reason']);
        }

        $secondCommit = $this->service->commit($second['batch_id'], $this->userId);
        $this->assertSame(0, $secondCommit['imported']);
        $this->assertSame(2, $secondCommit['skipped_duplicate']);
        $this->assertSame(2, $this->countMarkerQuestions());
    }

    public function testDuplicateWithinTheSameFileIsFlaggedAndSkipped(): void
    {
        $text = 'Soal berulang dalam satu berkas ' . $this->marker;
        $path = $this->makeSpreadsheet([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', 'single_choice', $text, 'Satu', 'Dua', 'A'],
            ['MAT-10', 'single_choice', $text, 'Satu', 'Dua', 'A'],
            ['MAT-10', 'single_choice', $text, 'Satu', 'Dua', 'B'],
        ]);

        $preview = $this->preview($path);

        $this->assertSame(2, $preview['valid_count']);
        $this->assertSame(1, $preview['duplicate_count']);
        $this->assertSame(3, $preview['duplicate_rows'][0]['row_index']);
        $this->assertStringContainsString('baris #2', $preview['duplicate_rows'][0]['duplicate_reason']);

        $commit = $this->service->commit($preview['batch_id'], $this->userId);
        $this->assertSame(2, $commit['imported']);
        $this->assertSame(1, $commit['skipped_duplicate']);
        $this->assertSame(2, $this->countMarkerQuestions());
    }

    public function testInactiveExistingQuestionStillCountsAsDuplicate(): void
    {
        $text = 'Soal non-aktif ' . $this->marker;
        $this->insertQuestion($text, 'single_choice', 0, [
            ['A', 'Pilihan satu', null, 1],
            ['B', 'Pilihan dua', null, 0],
        ]);

        $path = $this->makeSpreadsheet([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', 'single_choice', $text, 'Pilihan satu', 'Pilihan dua', 'A'],
        ]);

        $preview = $this->preview($path);
        $this->assertSame(0, $preview['valid_count']);
        $this->assertSame(1, $preview['duplicate_count']);
        $this->assertStringContainsString('non-aktif', $preview['duplicate_rows'][0]['duplicate_reason']);
    }

    public function testDifferentClassSubjectTypeOptionsOrKeyAreNotDuplicates(): void
    {
        $text = 'Soal pembanding ' . $this->marker;
        $this->insertQuestion($text, 'single_choice', 1, [
            ['A', 'Satu', null, 1],
            ['B', 'Dua', null, 0],
        ]);

        $path = $this->makeSpreadsheet([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            // Kunci berbeda.
            ['MAT-10', 'single_choice', $text, 'Satu', 'Dua', 'B'],
            // Opsi berbeda.
            ['MAT-10', 'single_choice', $text, 'Satu', 'Dua berbeda', 'A'],
            // Mapel berbeda.
            ['PJOK', 'single_choice', $text, 'Satu', 'Dua', 'A'],
            // Tipe berbeda.
            ['MAT-10', 'essay', $text, '', '', ''],
        ]);

        $preview = $this->preview($path);
        $this->assertSame(4, $preview['valid_count']);
        $this->assertSame(0, $preview['duplicate_count']);

        // Kelas berbeda juga bukan duplikat.
        $withClass = $this->preview($path, $this->subjectId, $this->classId);
        $this->assertSame(4, $withClass['valid_count']);
        $this->assertSame(0, $withClass['duplicate_count']);
    }

    public function testOptionOrderDifferenceStillCountsAsDuplicate(): void
    {
        $text = 'Soal urutan opsi ' . $this->marker;
        $this->insertQuestion($text, 'single_choice', 1, [
            ['A', 'Satu', null, 1],
            ['B', 'Dua', null, 0],
        ]);

        // Teks opsi sama, urutan dan huruf kunci berbeda, tetapi isi benar
        // tetap menunjuk teks yang sama.
        $path = $this->makeSpreadsheet([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', 'single_choice', $text, 'Dua', 'Satu', 'B'],
        ]);

        $preview = $this->preview($path);
        $this->assertSame(0, $preview['valid_count']);
        $this->assertSame(1, $preview['duplicate_count']);
    }

    public function testStalePreviewSkipsNewDuplicateButImportsRemainingRows(): void
    {
        $duplicated = 'Soal yang ditambahkan admin lain ' . $this->marker;
        $remaining = 'Soal baru yang tetap diimpor ' . $this->marker;

        $path = $this->makeSpreadsheet([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', 'single_choice', $duplicated, 'Satu', 'Dua', 'A'],
            ['MAT-10', 'single_choice', $remaining, 'Tiga', 'Empat', 'A'],
        ]);

        $preview = $this->preview($path);
        $this->assertSame(2, $preview['valid_count']);

        // Admin lain menambahkan soal yang sama setelah preview dibuat.
        $this->insertQuestion($duplicated, 'single_choice', 1, [
            ['A', 'Satu', null, 1],
            ['B', 'Dua', null, 0],
        ]);

        $commit = $this->service->commit($preview['batch_id'], $this->userId);
        $this->assertSame(1, $commit['imported']);
        $this->assertSame(1, $commit['skipped_duplicate']);

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM questions WHERE question_text LIKE ?');
        $stmt->execute(['%' . $duplicated . '%']);
        $this->assertSame(1, (int)$stmt->fetchColumn(), 'Duplikat baru tidak boleh ditambahkan.');

        $stmt->execute(['%' . $remaining . '%']);
        $this->assertSame(1, (int)$stmt->fetchColumn(), 'Baris valid lain harus tetap diimpor.');
    }

    public function testCsvFileIsCheckedAgainstExistingAndWithinFileDuplicates(): void
    {
        $text = 'Soal dari CSV ' . $this->marker;
        $path = $this->makeCsv([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', 'single_choice', $text, 'Satu', 'Dua', 'A'],
            ['MAT-10', 'single_choice', $text, 'Satu', 'Dua', 'A'],
        ]);

        $preview = $this->preview($path);
        $this->assertSame(1, $preview['valid_count']);
        $this->assertSame(1, $preview['duplicate_count']);
        $this->assertStringContainsString('baris #2', $preview['duplicate_rows'][0]['duplicate_reason']);

        $commit = $this->service->commit($preview['batch_id'], $this->userId);
        $this->assertSame(1, $commit['imported']);
        $this->assertSame(1, $commit['skipped_duplicate']);

        // Unggah CSV yang sama sekali lagi: baris pertama kini duplikat bank soal,
        // baris kedua tetap duplikat antarbaris.
        $again = $this->preview($path);
        $this->assertSame(0, $again['valid_count']);
        $this->assertSame(2, $again['duplicate_count']);
        $this->assertSame(1, $this->countMarkerQuestions());
    }

    public function testWordContentIsDuplicateOfEquivalentExcelContent(): void
    {
        $text = 'Apa ibu kota Indonesia? ' . $this->marker;
        $excel = $this->makeSpreadsheet([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', 'single_choice', $text, 'Jakarta', 'Bandung', 'A'],
        ]);

        $preview = $this->preview($excel);
        $this->assertSame(1, $preview['valid_count']);
        $this->assertSame(1, $this->service->commit($preview['batch_id'], $this->userId)['imported']);

        $docx = $this->makeDocx([
            '[PG] ' . $text,
            'A. Jakarta',
            'B. Bandung',
            'Kunci: A',
        ]);

        $wordPreview = $this->wordService->preview([
            'name' => 'soal.docx',
            'tmp_name' => $docx,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($docx),
        ], $this->subjectId);

        $this->assertSame('word', $wordPreview['source']);
        $this->assertSame(0, $wordPreview['valid_count']);
        $this->assertSame(1, $wordPreview['duplicate_count']);
        $this->assertStringContainsString('bank soal', $wordPreview['duplicate_rows'][0]['duplicate_reason']);

        $wordCommit = $this->wordService->commit($wordPreview['batch_id'], $this->userId);
        $this->assertSame(0, $wordCommit['imported']);
        $this->assertSame(1, $wordCommit['skipped_duplicate']);
        $this->assertSame(1, $this->countMarkerQuestions());
    }

    public function testImageFingerprintDistinguishesSameAndDifferentImages(): void
    {
        $text = 'Soal bergambar ' . $this->marker;
        $existingId = $this->insertQuestion($text, 'single_choice', 1, [
            ['A', 'Gambar A', null, 1],
            ['B', 'Gambar B', null, 0],
        ], 'q_existing.png');

        file_put_contents($this->mediaDir . DIRECTORY_SEPARATOR . 'q_existing.png', 'GAMBAR-ASLI');
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . 'same.png', 'GAMBAR-ASLI');
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . 'other.png', 'GAMBAR-LAIN');

        $baseRow = [
            'row_index' => 1,
            'subject_id' => $this->subjectId,
            'class_id' => null,
            'question_type' => 'single_choice',
            'question_text' => $text,
            'options' => [
                ['option_text' => 'Gambar A', 'match_text' => null, 'is_correct' => 1],
                ['option_text' => 'Gambar B', 'match_text' => null, 'is_correct' => 0],
            ],
        ];

        $detector = new QuestionImportDuplicateDetector($this->db, $this->mediaDir);

        $same = $detector->classify([$baseRow + [
            'image_temp' => $this->tempDir . DIRECTORY_SEPARATOR . 'same.png',
        ]]);
        $this->assertCount(1, $same['duplicate_rows']);
        $this->assertSame($existingId, (int)preg_replace('/\D+/', '', $same['duplicate_rows'][0]['duplicate_reason']));

        $different = $detector->classify([$baseRow + [
            'image_temp' => $this->tempDir . DIRECTORY_SEPARATOR . 'other.png',
        ]]);
        $this->assertCount(0, $different['duplicate_rows']);
        $this->assertSame([], $different['warnings']);

        $unreadable = $detector->classify([$baseRow + [
            'image_temp' => $this->tempDir . DIRECTORY_SEPARATOR . 'missing.png',
        ]]);
        $this->assertCount(0, $unreadable['duplicate_rows']);
        $this->assertNotEmpty($unreadable['warnings']);
        $this->assertStringContainsString('tidak dapat dibandingkan otomatis', $unreadable['warnings'][0]);
    }

    public function testArabicWithHarakatAndMathTextAreComparedSafely(): void
    {
        $text = 'Hitung x^2 lalu tulis اَلْحَمْدُ لِلّٰهِ ' . $this->marker;
        $path = $this->makeSpreadsheet([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', 'essay', $text, '', '', ''],
        ]);

        $preview = $this->preview($path);
        $this->assertSame(1, $preview['valid_count']);
        $this->service->commit($preview['batch_id'], $this->userId);

        $second = $this->preview($path);
        $this->assertSame(0, $second['valid_count']);
        $this->assertSame(1, $second['duplicate_count']);
    }

    /**
     * @param array<int, array<int, string>> $rows
     */
    private function makeCsv(array $rows): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'import_' . bin2hex(random_bytes(4)) . '.csv';
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            $this->fail('Tidak dapat membuat berkas CSV uji.');
        }
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        fclose($handle);

        return $path;
    }

    /**
     * @param array<int, array<int, string>> $rows
     */
    private function makeSpreadsheet(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'import_' . bin2hex(random_bytes(4)) . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    private function preview(string $path, ?int $subjectId = null, ?int $classId = null): array
    {
        return $this->service->preview([
            'name' => basename($path),
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ], $subjectId, $classId);
    }

    /**
     * @param array<int, array{0:string, 1:string, 2:?string, 3:int}> $options
     */
    private function insertQuestion(
        string $text,
        string $type,
        int $active,
        array $options,
        ?string $imagePath = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, image_path, is_active)
             VALUES (?, NULL, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$this->subjectId, $this->userId, $type, $text, $imagePath, $active]);
        $questionId = (int)$this->db->lastInsertId();

        $insertOption = $this->db->prepare(
            'INSERT INTO question_options (question_id, option_key, option_text, match_text, is_correct)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($options as [$key, $optionText, $matchText, $correct]) {
            $insertOption->execute([$questionId, $key, $optionText, $matchText, $correct]);
        }

        return $questionId;
    }

    private function countMarkerQuestions(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM questions WHERE question_text LIKE ?');
        $stmt->execute(['%' . $this->marker . '%']);

        return (int)$stmt->fetchColumn();
    }

    public function testParallelRombelsInSameGradeAndYearAreDetectedAsDuplicatesAcrossClasses(): void
    {
        $suffix = strtoupper(substr(uniqid(), -6));
        $insertClass = $this->db->prepare(
            'INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, ?, ?, 1)'
        );

        $insertClass->execute(["XI-A-{$suffix}", '2026/2027', 11]);
        $xiA = (int)$this->db->lastInsertId();
        $insertClass->execute(["XI-B-{$suffix}", '2026/2027', 11]);
        $xiB = (int)$this->db->lastInsertId();
        $insertClass->execute(["X-A-{$suffix}", '2026/2027', 10]);
        $xA = (int)$this->db->lastInsertId();
        $insertClass->execute(["XI-A-OLD-{$suffix}", '2025/2026', 11]);
        $xiAOld = (int)$this->db->lastInsertId();

        try {
            $text = 'Soal rombel paralel ' . $this->marker;
            $excel = $this->makeSpreadsheet([
                ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
                ['MAT-10', 'single_choice', $text, 'Satu', 'Dua', 'A'],
            ]);

            // Impor pertama ke XI A.
            $firstPreview = $this->preview($excel, $this->subjectId, $xiA);
            $this->assertSame(1, $firstPreview['valid_count']);
            $this->assertSame(1, $this->service->commit($firstPreview['batch_id'], $this->userId)['imported']);

            // Impor soal yang sama ke rombel paralel XI B (grade 11, tahun ajaran sama) -> duplikat!
            $parallelPreview = $this->preview($excel, $this->subjectId, $xiB);
            $this->assertSame(0, $parallelPreview['valid_count']);
            $this->assertSame(1, $parallelPreview['duplicate_count']);

            // Impor ke jenjang berbeda (X A, grade 10) -> bukan duplikat.
            $diffGradePreview = $this->preview($excel, $this->subjectId, $xA);
            $this->assertSame(1, $diffGradePreview['valid_count']);
            $this->assertSame(0, $diffGradePreview['duplicate_count']);

            // Impor ke tahun ajaran berbeda (XI A 2025/2026) -> bukan duplikat.
            $diffYearPreview = $this->preview($excel, $this->subjectId, $xiAOld);
            $this->assertSame(1, $diffYearPreview['valid_count']);
            $this->assertSame(0, $diffYearPreview['duplicate_count']);
        } finally {
            $this->db->prepare('DELETE FROM questions WHERE class_id IN (?, ?, ?, ?)')->execute([$xiA, $xiB, $xA, $xiAOld]);
            $this->db->prepare('DELETE FROM classes WHERE id IN (?, ?, ?, ?)')->execute([$xiA, $xiB, $xA, $xiAOld]);
        }
    }

    public function testCommitConcurrencyLockBlocksAndReleasesSafely(): void
    {
        $lockName = 'smat_q_import_s' . $this->subjectId;
        $otherConn = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $stmt = $otherConn->prepare('SELECT GET_LOCK(?, 2)');
        $stmt->execute([$lockName]);
        $this->assertSame(1, (int)$stmt->fetchColumn());

        try {
            try {
                QuestionImportDuplicateDetector::withImportLocks(
                    $this->db,
                    [['subject_id' => $this->subjectId]],
                    static fn() => 'should-not-run',
                    0
                );
                $this->fail('Lock yang sedang dipegang koneksi lain harus menggagalkan commit.');
            } catch (\App\Core\HttpException $e) {
                $this->assertSame(409, $e->statusCode);
            }
        } finally {
            $otherConn->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
        }

        // Setelah dilepas, lock dapat diperoleh dan dilepas otomatis pada jalur sukses maupun exception.
        $result = QuestionImportDuplicateDetector::withImportLocks(
            $this->db,
            [['subject_id' => $this->subjectId]],
            static fn(): string => 'ok',
            1
        );
        $this->assertSame('ok', $result);

        $freeStmt = $this->db->prepare('SELECT IS_FREE_LOCK(?)');
        $freeStmt->execute([$lockName]);
        $this->assertSame(1, (int)$freeStmt->fetchColumn());
    }

    /**
     * @param array<int, string> $paragraphs
     */
    private function makeDocx(array $paragraphs): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'soal_' . bin2hex(random_bytes(4)) . '.docx';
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

        $body = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>';
        foreach ($paragraphs as $paragraph) {
            $body .= '<w:p><w:r><w:t xml:space="preserve">'
                . htmlspecialchars($paragraph, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</w:t></w:r></w:p>';
        }
        $body .= '</w:body></w:document>';
        $zip->addFromString('word/document.xml', $body);
        $zip->close();

        return $path;
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }
}
