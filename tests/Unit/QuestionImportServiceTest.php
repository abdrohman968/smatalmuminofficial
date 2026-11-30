<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\QuestionImportService;
use App\Services\QuestionExportService;
use App\Services\AuditService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PDO;

final class QuestionImportServiceTest extends TestCase
{
    private PDO $db;
    private QuestionImportService $service;
    private int $userId;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $audit = new AuditService($this->db);
        $this->service = new QuestionImportService($this->db, $audit);

        // Ensure subject MAT-10 exists
        $stmt = $this->db->prepare("INSERT INTO subjects (code, name, is_active) VALUES ('MAT-10', 'Matematika X', 1) ON DUPLICATE KEY UPDATE name = 'Matematika X', is_active = 1");
        $stmt->execute();

        $userId = $this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $this->userId = (int)$userId;
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testTwoStageImportPreviewAndCommit(): void
    {
        $uniqueQuestionText = 'Berapakah 5 + 7? (Test ' . bin2hex(random_bytes(4)) . ')';
        $uniqueEssayText = 'Tuliskan rumus Pythagoras! (Test ' . bin2hex(random_bytes(4)) . ')';

        // 1. Create temporary spreadsheet with valid and invalid rows
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci_jawaban', 'bobot', 'tingkat_kesukaran', 'pembahasan'];
        $sheet->fromArray([$headers], null, 'A1');

        $rows = [
            // Row 2: Valid Single Choice
            ['MAT-10', 'single_choice', $uniqueQuestionText, '10', '11', '12', '13', '', 'C', '2.0', 'easy', '5 + 7 = 12'],
            // Row 3: Valid Essay
            ['MAT-10', 'essay', $uniqueEssayText, '', '', '', '', '', '', '5.0', 'medium', 'a^2 + b^2 = c^2'],
            // Row 4: Invalid (Subject not found)
            ['XYZ-99', 'single_choice', 'Soal tanpa mapel valid', 'A', 'B', '', '', '', 'A', '1.0', 'easy', ''],
            // Row 5: Invalid (Key mismatch - correct answer 'D' but only A and B provided)
            ['MAT-10', 'single_choice', 'Soal kunci tidak cocok', 'Pilihan 1', 'Pilihan 2', '', '', '', 'D', '1.0', 'easy', ''],
        ];
        $sheet->fromArray($rows, null, 'A2');

        $tempFile = tempnam(sys_get_temp_dir(), 'q_import_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        $fakeFile = [
            'name' => 'soal_matematika.xlsx',
            'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'tmp_name' => $tempFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tempFile),
        ];

        // 2. Stage 1: Preview
        $preview = $this->service->preview($fakeFile);

        $this->assertNotEmpty($preview['batch_id']);
        $this->assertSame(4, $preview['total_rows']);
        $this->assertSame(2, $preview['valid_count']);
        $this->assertSame(2, $preview['invalid_count']);
        $this->assertCount(2, $preview['valid_rows']);
        $this->assertCount(2, $preview['invalid_rows']);

        // 3. Stage 2: Commit
        $commit = $this->service->commit($preview['batch_id'], $this->userId);

        $this->assertSame(2, $commit['imported']);

        // Verify rows inserted in database
        $checkStmt = $this->db->prepare("SELECT question_text FROM questions WHERE question_text LIKE ?");
        $checkStmt->execute(['%' . $uniqueQuestionText . '%']);
        $stored = (string)$checkStmt->fetchColumn();
        $this->assertStringContainsString($uniqueQuestionText, $stored);

        if (file_exists($tempFile)) {
            unlink($tempFile);
        }
    }

    public function testMissingTypeColumnIsDetectedFromMarkersOptionsAndKeys(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['kode_mapel', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', '[PG] Ibu kota Indonesia adalah ...', 'Jakarta', 'Bandung', 'A'],
            ['MAT-10', '[Esai] Jelaskan rumus Pythagoras!', '', '', ''],
            ['MAT-10', '[Isian Singkat] Unsur penyusun air adalah ...', '', '', 'H2O'],
            ['MAT-10', '[Menjodohkan] Pasangkan istilah dengan artinya.', 'Ibadah = Penyembahan', 'Zakat = Harta wajib', ''],
        ], null, 'A1');

        $tempFile = tempnam(sys_get_temp_dir(), 'q_auto_type_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        try {
            $preview = $this->service->preview([
                'name' => 'tanpa_tipe.xlsx',
                'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'tmp_name' => $tempFile,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tempFile),
            ]);

            $this->assertSame(4, $preview['valid_count']);
            $this->assertSame(0, $preview['invalid_count']);
            $this->assertSame('single_choice', $preview['valid_rows'][0]['question_type']);
            $this->assertTrue($preview['valid_rows'][0]['type_auto']);
            $this->assertSame('essay', $preview['valid_rows'][1]['question_type']);
            $this->assertSame('short_answer', $preview['valid_rows'][2]['question_type']);
            $this->assertSame('matching', $preview['valid_rows'][3]['question_type']);
        } finally {
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    public function testMissingSubjectColumnUsesFileNameAndDeeperCues(): void
    {
        $this->db->exec(
            "INSERT INTO subjects (code, name, is_active) VALUES ('PJOK', 'PJOK', 1)
             ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1"
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['[PG] Ibu kota Indonesia adalah ...', 'Jakarta', 'Bandung', 'A'],
            ['Lengkapi kalimat berikut: ibu kota Indonesia adalah ...', '', '', 'Jakarta'],
            ['Jelaskan why Jakarta menjadi ibu kota!', '', '', ''],
        ], null, 'A1');

        $tempFile = tempnam(sys_get_temp_dir(), 'q_auto_subject_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        try {
            $preview = $this->service->preview([
                'name' => 'SOAL PSAS PJOK KELAS 10.xlsx',
                'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'tmp_name' => $tempFile,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tempFile),
            ]);

            $this->assertSame(3, $preview['valid_count']);
            $this->assertSame(0, $preview['invalid_count']);
            $this->assertSame('PJOK', $preview['valid_rows'][0]['subject_code']);
            $this->assertTrue($preview['valid_rows'][0]['subject_auto']);
            $this->assertSame('single_choice', $preview['valid_rows'][0]['question_type']);
            $this->assertStringNotContainsString('[PG]', (string)$preview['valid_rows'][0]['question_text']);
            $this->assertSame('short_answer', $preview['valid_rows'][1]['question_type']);
            $this->assertSame('essay', $preview['valid_rows'][2]['question_type']);
        } finally {
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    public function testCommitAutoFormatsPlainTextMathAndArabic(): void
    {
        $topic = 'AUTO' . strtoupper(bin2hex(random_bytes(4)));
        $text = 'Hitung 1/2 + x^2 dari H2O. مرحبا بالعالم';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            [
                'kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'opsi_c',
                'opsi_d', 'opsi_e', 'opsi_f', 'opsi_g', 'opsi_h', 'kunci_jawaban', 'topik',
            ],
            ['MAT-10', 'essay', $text, '', '', '', '', '', '', '', '', '', $topic],
        ], null, 'A1');

        $tempFile = tempnam(sys_get_temp_dir(), 'q_auto_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        try {
            $preview = $this->service->preview([
                'name' => 'auto.xlsx',
                'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'tmp_name' => $tempFile,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tempFile),
            ]);

            $this->assertSame(1, $preview['valid_count']);
            $this->service->commit($preview['batch_id'], $this->userId);

            $stmt = $this->db->prepare('SELECT question_text FROM questions WHERE topic = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$topic]);
            $stored = (string)$stmt->fetchColumn();

            $this->assertStringContainsString('class="m-frac"', $stored);
            $this->assertStringContainsString('<sup>2</sup>', $stored);
            $this->assertStringContainsString('H<sub>2</sub>O', $stored);
            $this->assertStringContainsString('<p dir="auto">', $stored);
            $this->assertStringContainsString('مرحبا بالعالم', $stored);
        } finally {
            $this->db->prepare('DELETE FROM questions WHERE topic = ?')->execute([$topic]);
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    public function testGeneratesTemplateSuccessfully(): void
    {
        $templatePath = $this->service->generateTemplate();
        $this->assertFileExists($templatePath);
        $this->assertGreaterThan(1000, filesize($templatePath));
        unlink($templatePath);
    }

    public function testTemplateExposesEightOptionsWithoutDifficultyOrPoints(): void
    {
        $templatePath = $this->service->generateTemplate();

        $spreadsheet = IOFactory::load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();
        $headers = array_map(
            static fn($value): string => strtolower(trim((string)$value)),
            $sheet->rangeToArray('A1:M1')[0]
        );
        $guideRows = $spreadsheet->getSheetByName('Petunjuk')->toArray(null, true, false, true);
        $guideText = implode(' ', array_map(
            static fn(array $row): string => implode(' ', array_map('strval', $row)),
            $guideRows
        ));

        $this->assertContains('opsi_h', $headers);
        $this->assertContains('kunci_jawaban', $headers);
        $this->assertContains('topik', $headers);
        $this->assertNotContains('pembahasan', $headers);
        $this->assertStringNotContainsString('pembahasan', mb_strtolower($guideText));
        $this->assertStringContainsString('TIPE SOAL', $guideText);
        $this->assertStringContainsString('CONTOH KUNCI', $guideText);
        $this->assertStringContainsString('BENAR atau SALAH', $guideText);
        $this->assertStringContainsString('Contoh Benar/Salah', $guideText);
        $this->assertStringContainsString('Baris kuning adalah contoh', $guideText);
        $this->assertStringContainsString('SOAL PSAS PJOK KELAS 10.xlsx', $guideText);
        $this->assertStringContainsString('bukan tempat mengisi soal', $guideText);
        $this->assertStringContainsString('Kolom tipe_soal boleh dikosongkan', $guideText);
        $this->assertStringContainsString('Hapus isian kolom B', $guideText);

        $exampleRows = $sheet->toArray(null, true, false, true);
        $tfExamples = [];
        foreach ($exampleRows as $rowIndex => $row) {
            if ($rowIndex === 1) {
                continue;
            }
            if (strtolower(trim((string)($row['B'] ?? ''))) === 'true_false') {
                $tfExamples[] = $row;
            }
        }
        $this->assertCount(2, $tfExamples);
        $this->assertSame(
            ['SALAH', 'BENAR'],
            array_map(static fn(array $row): string => (string)($row['L'] ?? ''), $tfExamples)
        );

        $this->assertNotContains('bobot', $headers);
        $this->assertNotContains('tingkat_kesukaran', $headers);

        unlink($templatePath);
    }

    public function testExportedQuestionCanBeReimportedWithExtraOptions(): void
    {
        $exporter = new QuestionExportService();
        $exportPath = $exporter->generate([[
            'subject_code' => 'MAT-10',
            'question_type' => 'single_choice',
            'question_text' => 'Pilih huruf G dari opsi berikut.',
            'explanation' => 'Jawaban benar adalah G.',
            'topic' => 'Aljabar',
            'options' => [
                ['option_key' => 'G', 'option_text' => 'Tujuh', 'match_text' => null, 'is_correct' => 1],
                ['option_key' => 'A', 'option_text' => 'Satu', 'match_text' => null, 'is_correct' => 0],
                ['option_key' => 'B', 'option_text' => 'Dua', 'match_text' => null, 'is_correct' => 0],
                ['option_key' => 'C', 'option_text' => 'Tiga', 'match_text' => null, 'is_correct' => 0],
                ['option_key' => 'D', 'option_text' => 'Empat', 'match_text' => null, 'is_correct' => 0],
                ['option_key' => 'E', 'option_text' => 'Lima', 'match_text' => null, 'is_correct' => 0],
                ['option_key' => 'F', 'option_text' => 'Enam', 'match_text' => null, 'is_correct' => 0],
            ],
        ]]);

        $exportHeaders = array_map(
            static fn($value): string => strtolower(trim((string)$value)),
            IOFactory::load($exportPath)->getActiveSheet()->rangeToArray('A1:N1')[0]
        );
        $this->assertContains('topik', $exportHeaders);

        $preview = $this->service->preview([
            'name' => 'roundtrip.xlsx',
            'tmp_name' => $exportPath,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($exportPath),
        ]);

        $this->assertSame(1, $preview['valid_count']);
        $this->assertCount(7, $preview['valid_rows'][0]['options']);
        $this->assertSame('Aljabar', $preview['valid_rows'][0]['topic']);

        $optionsByKey = [];
        foreach ($preview['valid_rows'][0]['options'] as $option) {
            $optionsByKey[$option['option_key']] = $option['option_text'];
        }
        $this->assertSame('Tujuh', $optionsByKey['G']);

        unlink($exportPath);
    }

    public function testTemplateUsesActiveSubjectCodesAndListsThem(): void
    {
        $templatePath = $this->service->generateTemplate();
        $book = IOFactory::load($templatePath);

        // Semua kode contoh harus berasal dari mapel yang benar-benar aktif.
        $activeCodes = $this->db->query(
            "SELECT code FROM subjects WHERE is_active = 1"
        )->fetchAll(PDO::FETCH_COLUMN);
        $sheet = $book->getActiveSheet();
        foreach (range(2, 8) as $row) {
            $this->assertContains((string)$sheet->getCell('A' . $row)->getValue(), $activeCodes);
        }
        $this->assertContains('MAT-10', $activeCodes);

        $subjectSheet = $book->getSheetByName('Daftar Mapel');
        $this->assertNotNull($subjectSheet);
        $codes = array_map(
            static fn(array $row): string => (string)($row[0] ?? ''),
            $subjectSheet->toArray()
        );
        $this->assertContains('MAT-10', $codes);

        unlink($templatePath);
    }

    public function testPreviewFindsDataSheetWhenPetunjukIsActive(): void
    {
        $this->db->exec(
            "INSERT INTO subjects (code, name, is_active) VALUES ('PJOK', 'PJOK', 1)
             ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1"
        );

        $templatePath = $this->service->generateTemplate();
        $book = IOFactory::load($templatePath);
        $dataSheet = $book->getSheetByName('Template Bank Soal');
        $this->assertNotNull($dataSheet);
        for ($row = 2; $row <= 9; $row++) {
            $dataSheet->setCellValue('A' . $row, '');
        }
        $book->setActiveSheetIndexByName('Petunjuk');
        $resaved = dirname($templatePath) . '/template_resaved_petunjuk.xlsx';
        (new Xlsx($book))->save($resaved);

        try {
            $preview = $this->service->preview([
                'name' => 'SOAL PSAS PJOK KELAS 10.xlsx',
                'tmp_name' => $resaved,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($resaved),
            ]);

            $this->assertSame('Template Bank Soal', $preview['sheet_name']);
            $this->assertSame(1, $preview['header_row']);
            $this->assertSame(8, $preview['valid_count']);
            $this->assertSame(0, $preview['invalid_count']);
            foreach ($preview['valid_rows'] as $row) {
                $this->assertSame('PJOK', $row['subject_code']);
                $this->assertTrue($row['subject_auto']);
            }
        } finally {
            @unlink($templatePath);
            @unlink($resaved);
        }
    }

    public function testPreviewFindsHeaderBelowTitleRow(): void
    {
        $this->db->exec(
            "INSERT INTO subjects (code, name, is_active) VALUES ('PJOK', 'PJOK', 1)
             ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1"
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Daftar Soal PJOK'],
            [],
            ['kode_mapel', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['PJOK', 'Sebutkan manfaat pemanasan!', 'Melonggarkan otot', 'Menyebabkan cedera', 'A'],
        ], null, 'A1');

        $tempFile = tempnam(sys_get_temp_dir(), 'q_header_row_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        try {
            $preview = $this->service->preview([
                'name' => 'soal.xlsx',
                'tmp_name' => $tempFile,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tempFile),
            ]);

            $this->assertSame(3, $preview['header_row']);
            $this->assertSame(1, $preview['valid_count']);
            $this->assertSame(0, $preview['invalid_count']);
            $this->assertSame(4, $preview['valid_rows'][0]['row_index']);
        } finally {
            @unlink($tempFile);
        }
    }

    public function testPernyataanDirectionIsReadAsSingleChoiceWithoutTypeColumn(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['kode_mapel', 'teks_soal', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci_jawaban'],
            [
                'MAT-10',
                'Pernyataan yang paling tepat mengenai kejadian tersebut adalah....',
                'tendangan sudut',
                'pelanggaran handball, tergantung situasi',
                'lemparan ke dalam',
                'bukan pelanggaran',
                'hanya penjaga gawang',
                'B',
            ],
            [
                'MAT-10',
                'Pernyataan tersebut kurang tepat karena ....',
                'teknik shooting',
                'teknik passing',
                'teknik menggiring',
                'teknik menembak',
                'teknik bajo',
                'B',
            ],
            [
                'MAT-10',
                'Pilih dua pernyataan yang benar tentang pemanasan.',
                'Melonggarkan otot',
                'Menyebabkan cedera',
                'Dilakukan sebelum olahraga',
                'Tidak perlu dilakukan',
                '',
                'A, C',
            ],
            [
                'MAT-10',
                'Nyatakan pernyataan berikut benar atau salah: air mendidih pada 100 derajat Celsius.',
                '',
                '',
                '',
                '',
                '',
                'BENAR',
            ],
        ], null, 'A1');

        $tempFile = tempnam(sys_get_temp_dir(), 'q_arah_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        try {
            $preview = $this->service->preview([
                'name' => 'arah_soal.xlsx',
                'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'tmp_name' => $tempFile,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tempFile),
            ]);

            $this->assertSame(4, $preview['valid_count']);
            $this->assertSame(0, $preview['invalid_count']);
            $this->assertSame([
                'single_choice',
                'single_choice',
                'multiple_choice',
                'true_false',
            ], array_column($preview['valid_rows'], 'question_type'));
            $this->assertSame('B', $preview['valid_rows'][0]['correct_answer']);
            $this->assertSame('B', $preview['valid_rows'][1]['correct_answer']);
            $this->assertSame('A, C', $preview['valid_rows'][2]['correct_answer']);
            $this->assertSame('BENAR', $preview['valid_rows'][3]['correct_answer']);
        } finally {
            @unlink($tempFile);
        }
    }

    public function testCsvWithBomAndNegativeValuesIsReadCorrectly(): void
    {
        $csv = "\xEF\xBB\xBFkode_mapel,tipe_soal,teks_soal,opsi_a,opsi_b,kunci_jawaban\n"
            . "MAT-10,single_choice,Hasil dari -2 + 5 adalah...,-3,3,A\n"
            . "MAT-10,short_answer,Ibu kota Jawa Barat?, , ,Bandung|kota bandung\n";
        $tmpFile = tempnam(sys_get_temp_dir(), 'q_import_csv_') . '.csv';
        file_put_contents($tmpFile, $csv);

        $preview = $this->service->preview([
            'name' => 'soal.csv',
            'tmp_name' => $tmpFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tmpFile),
        ]);

        $this->assertSame(2, $preview['valid_count']);
        $this->assertSame('-3', $preview['valid_rows'][0]['options'][0]['option_text']);
        $this->assertSame(
            ['Bandung', 'kota bandung'],
            array_map(
                static fn(array $option): string => (string)$option['option_text'],
                $preview['valid_rows'][1]['options']
            )
        );

        unlink($tmpFile);
    }

    public function testExcelBlankRowWarningAndPartialRowNeedsFixAndFractionShortAnswer(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['kode_mapel', 'tipe_soal', 'teks_soal', 'opsi_a', 'opsi_b', 'kunci_jawaban'],
            ['MAT-10', 'single_choice', 'Ibu kota Indonesia?', 'Jakarta', 'Bandung', 'A'],
            ['', '', '', '', '', ''],
            ['MAT-10', 'single_choice', '', 'Opsi A', 'Opsi B', 'A'],
            ['MAT-10', 'short_answer', 'Nilai setengah dalam pecahan adalah?', '', '', '1/2'],
            ['MAT-10', 'matching', 'Pasangkan persamaan!', '2x = 4 => x = 2', '3x = 9 => x = 3', ''],
        ], null, 'A1');

        $tempFile = tempnam(sys_get_temp_dir(), 'q_tahap2_excel_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        try {
            $preview = $this->service->preview([
                'name' => 'tahap2_excel.xlsx',
                'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'tmp_name' => $tempFile,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tempFile),
            ]);

            $this->assertSame(4, $preview['total_rows']);
            $this->assertSame(3, $preview['valid_count']);
            $this->assertSame(1, $preview['invalid_count']);

            // Baris kosong di tengah data dilaporkan pada warnings dan tidak menggeser row_index.
            $this->assertNotEmpty(array_filter(
                $preview['warnings'],
                static fn(string $w): bool => str_contains($w, 'Baris #3 kosong')
            ));

            // Baris parsial (#4) tidak hilang diam-diam dan berstatus needs_fix (Perlu perbaikan).
            $this->assertSame(4, $preview['invalid_rows'][0]['row_index']);
            $this->assertSame('needs_fix', $preview['invalid_rows'][0]['status']);
            $this->assertSame('Perlu perbaikan', $preview['invalid_rows'][0]['status_label']);

            // Urutan sumber pada rows terjaga: #2, #4, #5, #6.
            $this->assertSame([2, 4, 5, 6], array_column($preview['rows'], 'row_index'));

            // Pecahan 1/2 pada isian singkat tidak terpecah menjadi '1 | 2'.
            $this->assertSame('1/2', $preview['valid_rows'][1]['correct_answer']);
            $this->assertCount(1, $preview['valid_rows'][1]['options']);

            // Pasangan matching dengan '=' di sisi kiri tetap terpecah pada '=>'.
            $this->assertSame('2x = 4', $preview['valid_rows'][2]['options'][0]['option_text']);
            $this->assertSame('x = 2', $preview['valid_rows'][2]['options'][0]['match_text']);
        } finally {
            @unlink($tempFile);
        }
    }
}
