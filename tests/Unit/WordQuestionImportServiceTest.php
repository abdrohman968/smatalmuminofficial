<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use App\Core\HttpException;
use App\Services\AuditService;
use App\Services\MediaService;
use App\Services\WordQuestionImportService;
use PDO;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class WordQuestionImportServiceTest extends TestCase
{
    private PDO $db;
    private WordQuestionImportService $service;
    private int $userId;
    private int $maxQuestionId = 0;
    private string $tempDir = '';
    private string $mediaDir = '';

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
             VALUES ('PAI', 'Pendidikan Agama Islam', 1),
                    ('PJOK', 'PJOK', 1),
                    ('SEJARAH', 'Sejarah', 1)
             ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1"
        );

        $this->userId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $this->maxQuestionId = (int)$this->db->query('SELECT COALESCE(MAX(id), 0) FROM questions')->fetchColumn();

        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'word_import_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0777, true);
        $this->mediaDir = $this->tempDir . DIRECTORY_SEPARATOR . 'media';
        mkdir($this->mediaDir, 0777, true);

        $this->service = new WordQuestionImportService(
            $this->db,
            new AuditService($this->db),
            new MediaService($this->mediaDir)
        );
    }

    protected function tearDown(): void
    {
        if ($this->maxQuestionId > 0) {
            $ids = $this->db->query(
                'SELECT id FROM questions WHERE id > ' . $this->maxQuestionId
            )->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $id) {
                $this->db->exec('DELETE FROM exam_question_pool WHERE question_id = ' . (int)$id);
                $this->db->exec('DELETE FROM question_options WHERE question_id = ' . (int)$id);
                $this->db->exec('DELETE FROM questions WHERE id = ' . (int)$id);
            }
        }

        Database::resetConnection();
        $this->removeDir($this->tempDir);
    }

    public function testPreviewDetectsQuestionsOptionsFormattingAndKeys(): void
    {
        $path = $this->createDocx();

        $preview = $this->service->preview([
            'name' => 'contoh.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame('word', $preview['source']);
        $this->assertSame('PAI', $preview['subject']['code']);
        $this->assertSame(3, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);

        $rows = $preview['valid_rows'];

        $this->assertSame('single_choice', $rows[0]['question_type']);
        $this->assertSame('B', $rows[0]['correct_answer']);
        $this->assertStringContainsString('dir="rtl"', $rows[0]['question_text']);
        $this->assertStringContainsString('<strong>', $rows[0]['options'][1]['option_text']);

        $this->assertSame('single_choice', $rows[1]['question_type']);
        $this->assertStringContainsString('m-frac', $rows[1]['question_text']);
        $this->assertStringContainsString('<sup>2</sup>', $rows[1]['question_text']);

        $this->assertSame('matching', $rows[2]['question_type']);
        $this->assertSame('<p>Ibadah</p>', $rows[2]['options'][0]['match_text']);
    }

    public function testPreviewAddsRtlForArabicWithoutExplicitBidi(): void
    {
        $path = $this->createDocx(false);

        try {
            $preview = $this->service->preview([
                'name' => 'arab_tanpa_bidi.docx',
                'tmp_name' => $path,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($path),
            ]);

            $this->assertSame(3, $preview['valid_count']);
            $this->assertStringContainsString('dir="rtl"', $preview['valid_rows'][0]['question_text']);
            $this->assertStringContainsString('اقرأ بسم الله الرحمن الرحيم', $preview['valid_rows'][0]['question_text']);
        } finally {
            @unlink($path);
        }
    }

    public function testCommitStoresWordBatch(): void
    {
        $path = $this->createDocx();
        $preview = $this->service->preview([
            'name' => 'contoh.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $result = $this->service->commit($preview['batch_id'], $this->userId);
        $this->assertSame(3, $result['imported']);

        $stmt = $this->db->prepare(
            'SELECT question_type, question_text FROM questions WHERE id > ? ORDER BY id ASC'
        );
        $stmt->execute([$this->maxQuestionId]);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->assertCount(3, $questions);
        $this->assertSame('matching', $questions[2]['question_type']);
        $this->assertStringContainsString('m-frac', $questions[1]['question_text']);
    }

    public function testGeneratedTemplateIsPreviewable(): void
    {
        $path = $this->service->generateTemplate();

        try {
            $this->assertSame('docx', pathinfo($path, PATHINFO_EXTENSION));

            $zip = new ZipArchive();
            $this->assertTrue($zip->open($path) === true);
            $documentXml = $zip->getFromName('word/document.xml');
            $this->assertNotFalse($documentXml);
            $this->assertStringContainsString('Format Word otomatis', (string)$documentXml);
            $this->assertStringContainsString('SOAL PSAS PJOK KELAS 10.docx', (string)$documentXml);
            $this->assertStringContainsString('Nomor 1 pada baris sendiri', (string)$documentXml);
            $this->assertStringContainsString('AREA PENULISAN SOAL', (string)$documentXml);
            $this->assertStringContainsString('w:type="page"', (string)$documentXml);
            $this->assertStringContainsString('Kunci: SALAH', (string)$documentXml);
            $this->assertStringContainsString('Jawaban: Kelvin', (string)$documentXml);
            $this->assertStringNotContainsString('[PG]', (string)$documentXml);
            $this->assertStringNotContainsString('[Esai]', (string)$documentXml);
            $this->assertStringNotContainsString('>Kunci jawaban<', (string)$documentXml);
            $this->assertStringNotContainsString('Pembahasan', (string)$documentXml);
            $zip->close();

            $preview = $this->service->preview([
                'name' => 'template_bank_soal.docx',
                'tmp_name' => $path,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($path),
            ]);

            $this->assertSame('word', $preview['source']);
            $this->assertSame(6, $preview['valid_count']);
            $this->assertSame(0, $preview['invalid_count']);
            $this->assertSame([
                'single_choice',
                'multiple_choice',
                'true_false',
                'matching',
                'short_answer',
                'essay',
            ], array_column($preview['valid_rows'], 'question_type'));
            $this->assertSame('B', $preview['valid_rows'][0]['correct_answer']);
            $this->assertSame('A, C', $preview['valid_rows'][1]['correct_answer']);
            $this->assertSame('SALAH', $preview['valid_rows'][2]['correct_answer']);
            $this->assertSame('2 pasangan', $preview['valid_rows'][3]['correct_answer']);
            $this->assertSame('Kelvin', $preview['valid_rows'][4]['correct_answer']);
            $this->assertSame('', $preview['valid_rows'][5]['correct_answer']);
            $this->assertSame(1, $preview['valid_rows'][0]['question_number']);
            $this->assertSame(6, $preview['valid_rows'][5]['question_number']);
            foreach ($preview['valid_rows'] as $row) {
                $this->assertSame('', $row['explanation']);
                $this->assertStringNotContainsString('Identitas dokumen', (string)$row['question_text']);
                $this->assertStringNotContainsString('AREA PENULISAN SOAL', (string)$row['question_text']);
            }
        } finally {
            @unlink($path);
        }
    }

    public function testWordAutoNumberedListFromTemplateIsRead(): void
    {
        $path = $this->createNumberedDocx();

        try {
            $preview = $this->service->preview([
                'name' => 'SOAL PSAS PJOK KELAS 10.docx',
                'tmp_name' => $path,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($path),
            ]);

            $this->assertSame('PJOK', $preview['subject']['code']);
            $this->assertSame(2, $preview['valid_count']);
            $this->assertSame(0, $preview['invalid_count']);
            $this->assertSame(1, $preview['valid_rows'][0]['question_number']);
            $this->assertSame('single_choice', $preview['valid_rows'][0]['question_type']);
            $this->assertSame('A', $preview['valid_rows'][0]['correct_answer']);
            $this->assertSame(2, $preview['valid_rows'][1]['question_number']);
            $this->assertSame('essay', $preview['valid_rows'][1]['question_type']);
        } finally {
            @unlink($path);
        }
    }

    public function testOptionLettersFollowTheDocumentInsteadOfBeingRenumbered(): void
    {
        $path = $this->createParagraphDocx('opsi_tidak_berurutan.docx', [
            'Mata Pelajaran: PAI',
            'Nomor 1',
            'Soal dengan opsi yang tidak berurutan.',
            'A. Opsi A asli',
            'C. Opsi C asli',
            'D. Opsi D asli',
            'Kunci: C',
            'Nomor 2',
            'Soal dengan urutan opsi tertukar.',
            'A. Opsi A asli',
            'C. Opsi C asli',
            'B. Opsi B asli',
            'D. Opsi D asli',
            'Kunci: B',
            'Nomor 3',
            'Soal dengan opsi A ganda.',
            'A. Opsi A pertama',
            'A. Opsi A kedua',
            'B. Opsi B asli',
            'Kunci: A',
        ]);

        try {
            $preview = $this->service->preview([
                'name' => 'SOAL PSAS PAI KELAS 10.docx',
                'tmp_name' => $path,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($path),
            ]);

            $this->assertSame(3, $preview['valid_count']);
            $this->assertSame(0, $preview['invalid_count']);

            $this->assertSame(
                ['A', 'C', 'D'],
                array_column($preview['valid_rows'][0]['options'], 'option_key')
            );
            $this->assertSame(
                ['<p>Opsi A asli</p>', '<p>Opsi C asli</p>', '<p>Opsi D asli</p>'],
                array_column($preview['valid_rows'][0]['options'], 'option_text')
            );
            $this->assertSame('C', $preview['valid_rows'][0]['correct_answer']);
            $this->assertSame(1, (int)$preview['valid_rows'][0]['options'][1]['is_correct']);

            $this->assertSame(
                ['A', 'B', 'C', 'D'],
                array_column($preview['valid_rows'][1]['options'], 'option_key')
            );
            $this->assertSame('<p>Opsi B asli</p>', $preview['valid_rows'][1]['options'][1]['option_text']);
            $this->assertSame('B', $preview['valid_rows'][1]['correct_answer']);

            $this->assertSame(
                ['A', 'B'],
                array_column($preview['valid_rows'][2]['options'], 'option_key')
            );
            $this->assertSame('<p>Opsi A pertama</p>', $preview['valid_rows'][2]['options'][0]['option_text']);
            $this->assertNotEmpty(array_filter(
                (array)$preview['warnings'],
                static fn(string $warning): bool => str_contains($warning, 'Opsi A ditemukan lebih dari satu')
            ));
        } finally {
            @unlink($path);
        }
    }

    public function testAutoNumberedOptionLettersKeepFullOptionText(): void
    {
        $path = $this->createAutoNumberedOptionDocx();

        try {
            $preview = $this->service->preview([
                'name' => 'SOAL PSAS PJOK KELAS 10.docx',
                'tmp_name' => $path,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($path),
            ]);

            $this->assertSame(1, $preview['valid_count']);
            $this->assertSame(0, $preview['invalid_count']);
            $this->assertSame(
                ['A', 'B', 'C'],
                array_column($preview['valid_rows'][0]['options'], 'option_key')
            );
            $this->assertSame(
                ['<p>Opsi pertama</p>', '<p>Opsi kedua</p>', '<p>Opsi ketiga</p>'],
                array_column($preview['valid_rows'][0]['options'], 'option_text')
            );
            $this->assertSame('C', $preview['valid_rows'][0]['correct_answer']);
        } finally {
            @unlink($path);
        }
    }

    /** Docx dengan nomor soal dari numbering Word, bukan teks "1." literal. */
    private function createNumberedDocx(): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'numbered_template.docx';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>'
        );
        $zip->addFromString(
            '_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>'
        );
        $zip->addFromString(
            'word/numbering.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:abstractNum w:abstractNumId="0"><w:lvl w:ilvl="0"><w:start w:val="1"/>'
            . '<w:numFmt w:val="decimal"/><w:lvlText w:val="%1."/></w:lvl></w:abstractNum>'
            . '<w:num w:numId="1"><w:abstractNumId w:val="0"/></w:num></w:numbering>'
        );

        $paragraphs = [
            ['Mata Pelajaran: PJOK', false],
            ['Sebutkan manfaat pemanasan!', true],
            ['A. Melonggarkan otot', false],
            ['B. Menyebabkan cedera', false],
            ['Kunci: A', false],
            ['Jelaskan manfaat pendinginan!', true],
        ];
        $body = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>';
        foreach ($paragraphs as [$text, $numbered]) {
            $numPr = $numbered
                ? '<w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr>'
                : '';
            $body .= '<w:p>' . $numPr . '<w:r><w:t xml:space="preserve">'
                . htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</w:t></w:r></w:p>';
        }
        $body .= '</w:body></w:document>';
        $zip->addFromString('word/document.xml', $body);
        $zip->close();

        return $path;
    }

    private function createAutoNumberedOptionDocx(): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'opsi_numbering.docx';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/>'
            . '</Types>'
        );
        $zip->addFromString(
            '_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>'
        );
        $zip->addFromString(
            'word/numbering.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:abstractNum w:abstractNumId="0"><w:lvl w:ilvl="0"><w:start w:val="1"/>'
            . '<w:numFmt w:val="upperLetter"/><w:lvlText w:val="%1."/></w:lvl></w:abstractNum>'
            . '<w:num w:numId="1"><w:abstractNumId w:val="0"/></w:num></w:numbering>'
        );

        $paragraphs = [
            ['Mata Pelajaran: PJOK', false],
            ['Nomor 1', false],
            ['Soal dengan opsi memakai numbering otomatis Word.', false],
            ['Opsi pertama', true],
            ['Opsi kedua', true],
            ['Opsi ketiga', true],
            ['Kunci: C', false],
        ];
        $body = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>';
        foreach ($paragraphs as [$text, $numbered]) {
            $numPr = $numbered
                ? '<w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr>'
                : '';
            $body .= '<w:p>' . $numPr . '<w:r><w:t xml:space="preserve">'
                . htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</w:t></w:r></w:p>';
        }
        $body .= '</w:body></w:document>';
        $zip->addFromString('word/document.xml', $body);
        $zip->close();

        return $path;
    }

    public function testUnnumberedWordTextIsRecoveredAsEditableEssay(): void
    {
        $path = $this->createRawDocx();

        $preview = $this->service->preview([
            'name' => 'mentah.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertTrue($preview['fallback']);
        $this->assertSame('PAI', $preview['subject']['code']);
        $this->assertGreaterThanOrEqual(1, $preview['valid_count']);
        $this->assertSame('essay', $preview['valid_rows'][0]['question_type']);
        $this->assertStringContainsString('Catatan penting untuk diedit manual', (string)$preview['valid_rows'][0]['question_text']);
        $this->assertNotEmpty(array_filter(
            (array)$preview['warnings'],
            static fn(string $warning): bool => str_contains($warning, 'Pola penomoran soal tidak dikenali')
        ));
    }

    public function testFallbackRawTextCanBeCommittedForManualEditing(): void
    {
        $path = $this->createRawDocx();
        $preview = $this->service->preview([
            'name' => 'mentah.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $result = $this->service->commit($preview['batch_id'], $this->userId);

        $this->assertSame($preview['valid_count'], $result['imported']);
        $stmt = $this->db->prepare(
            'SELECT question_type, question_text FROM questions WHERE id > ? ORDER BY id ASC'
        );
        $stmt->execute([$this->maxQuestionId]);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->assertNotEmpty($questions);
        $this->assertSame('essay', $questions[0]['question_type']);
        $this->assertStringContainsString('Catatan penting untuk diedit manual', (string)$questions[0]['question_text']);
    }

    public function testUnnumberedMarkersAreDetectedAsSixTypes(): void
    {
        $path = $this->createParagraphDocx('campur.docx', [
            'Mata Pelajaran: PAI',
            '[PG] Ibu kota Indonesia adalah ...',
            'A. Jakarta',
            'B. Bandung',
            'Kunci: A',
            '[Esai] Jelaskan pentingnya membaca basmalah!',
            '[Isian Singkat] Unsur penyusun air adalah ...',
            'Jawaban: H2O',
            '[Menjodohkan] Pasangkan istilah dengan artinya.',
            'A. Ibadah = Penyembahan',
            'B. Zakat = Harta yang wajib dikeluarkan',
        ]);

        $preview = $this->service->preview([
            'name' => 'campur.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertFalse($preview['fallback']);
        $this->assertSame(4, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);
        $this->assertSame('single_choice', $preview['valid_rows'][0]['question_type']);
        $this->assertSame('A', $preview['valid_rows'][0]['correct_answer']);
        $this->assertStringNotContainsString('[PG]', (string)$preview['valid_rows'][0]['question_text']);
        $this->assertSame('essay', $preview['valid_rows'][1]['question_type']);
        $this->assertSame('short_answer', $preview['valid_rows'][2]['question_type']);
        $this->assertSame('matching', $preview['valid_rows'][3]['question_type']);
        $this->assertSame('2 pasangan', $preview['valid_rows'][3]['correct_answer']);
    }

    public function testFileNameSubjectWinsOverStaleDocumentHeader(): void
    {
        $path = $this->createParagraphDocx('kop_basah.docx', [
            'Mata Pelajaran: SEJARAH',
            '1. Sebutkan manfaat pemanasan sebelum olahraga!',
            'A. Melonggarkan otot',
            'B. Menyebabkan cedera',
            'Kunci: A',
        ]);

        $preview = $this->service->preview([
            'name' => 'SOAL PSAS PJOK KELAS 10.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame('PJOK', $preview['subject']['code']);
        $this->assertSame(1, $preview['valid_count']);
        $this->assertNotEmpty(array_filter(
            (array)$preview['warnings'],
            static fn(string $warning): bool => str_contains($warning, 'kop dokumen menyebut SEJARAH')
        ));
    }

    public function testDocxPropertySubjectIsDetectedWithoutHeader(): void
    {
        $path = $this->createParagraphDocx('properti.docx', [
            '1. Sebutkan manfaat pendinginan setelah olahraga!',
            'A. Menurunkan denyut jantung',
            'B. Meninggalkan otot tegang',
            'Kunci: A',
        ], 'SOAL PJOK');

        $preview = $this->service->preview([
            'name' => 'berkas_umum.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame('PJOK', $preview['subject']['code']);
        $this->assertNotEmpty(array_filter(
            (array)$preview['warnings'],
            static fn(string $warning): bool => str_contains($warning, 'properti dokumen')
        ));
    }

    public function testDeeperCuesDetectTypesWithoutMarkers(): void
    {
        $path = $this->createParagraphDocx('petunjuk.docx', [
            'Mata Pelajaran: PJOK',
            '1. Pilihlah dua pernyataan yang benar tentang pemanasan.',
            'A. Pemanasan melonggarkan otot',
            'B. Pemanasan menyebabkan cedera',
            'C. Pemanasan dilakukan sebelum olahraga',
            'D. Pemanasan tidak perlu dilakukan',
            'Kunci: A, C',
            '2. Lengkapi kalimat berikut: sebelum olahraga sebaiknya melakukan ...',
            'Jawaban: pemanasan',
            '3. Pasangkan istilah dengan artinya.',
            'A. Pemanasan = Melonggarkan otot',
            'B. Pendinginan = Menenangkan denyut jantung',
            '4. Jelaskan manfaat pemanasan sebelum olahraga!',
        ]);

        $preview = $this->service->preview([
            'name' => 'SOAL PSAS PJOK KELAS 10.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame(4, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);
        $this->assertSame('multiple_choice', $preview['valid_rows'][0]['question_type']);
        $this->assertSame('A, C', $preview['valid_rows'][0]['correct_answer']);
        $this->assertSame('short_answer', $preview['valid_rows'][1]['question_type']);
        $this->assertSame('pemanasan', $preview['valid_rows'][1]['correct_answer']);
        $this->assertSame('matching', $preview['valid_rows'][2]['question_type']);
        $this->assertSame('2 pasangan', $preview['valid_rows'][2]['correct_answer']);
        $this->assertSame('essay', $preview['valid_rows'][3]['question_type']);
    }

    public function testQuestionAreaMarkerExcludesNumberedInstructions(): void
    {
        $path = $this->createParagraphDocx('area_soal.docx', [
            'TEMPLATE PENULISAN SOAL CBT',
            'Format Word otomatis — tanpa penanda jenis/tipe soal',
            '1. Identitas dokumen',
            'Mata Pelajaran: Pendidikan Agama Islam (PAI)',
            '2. Aturan penulisan umum',
            '• Nomor ditulis di awal baris: 1., 2., 3., dan seterusnya.',
            '3. Cara sistem mengenali bentuk soal',
            'AREA PENULISAN SOAL',
            'Nomor 1',
            'Apa fungsi utama Pancasila sebagai dasar negara?',
            'A. Pedoman penyelenggaraan negara',
            'B. Lambang organisasi',
            'Kunci: A',
            'Nomor 2',
            'Jelaskan hubungan antara iman dan amal saleh dalam kehidupan seorang muslim!',
        ]);

        $preview = $this->service->preview([
            'name' => 'SOAL PSAS PAI KELAS 10.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame('PAI', $preview['subject']['code']);
        $this->assertSame(2, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);
        $this->assertSame(1, $preview['valid_rows'][0]['question_number']);
        $this->assertSame('single_choice', $preview['valid_rows'][0]['question_type']);
        $this->assertSame('A', $preview['valid_rows'][0]['correct_answer']);
        $this->assertStringNotContainsString('Identitas dokumen', (string)$preview['valid_rows'][0]['question_text']);
        $this->assertSame(2, $preview['valid_rows'][1]['question_number']);
        $this->assertSame('essay', $preview['valid_rows'][1]['question_type']);
    }

    public function testNomorStandaloneDetectsSixTypesWithoutMarkers(): void
    {
        $path = $this->createParagraphDocx('nomor_tanpa_tipe.docx', [
            'Mata Pelajaran: PAI',
            'AREA PENULISAN SOAL',
            'Nomor 1',
            'Apa fungsi utama Pancasila sebagai dasar negara?',
            'A. Pedoman penyelenggaraan negara',
            'B. Lambang organisasi',
            'C. Dasar kegiatan ekonomi',
            'D. Identitas daerah',
            'Kunci: A',
            'Nomor 2',
            'Pilih dua pernyataan yang benar tentang air.',
            'A. Air membeku pada 0 derajat Celsius',
            'B. Air mendidih pada 50 derajat Celsius',
            'C. Air adalah senyawa H2O',
            'D. Air tidak dapat melarutkan garam',
            'Kunci: A, C',
            'Nomor 3',
            'Air mendidih pada suhu 100 derajat Celsius pada tekanan 1 atm.',
            'A. Benar',
            'B. Salah',
            'Kunci: SALAH',
            'Nomor 4',
            'Pasangkan istilah dengan artinya.',
            'A. Ibadah = Penyembahan',
            'B. Zakat = Harta yang wajib dikeluarkan',
            'Nomor 5',
            'Satuan SI untuk suhu adalah ...',
            'Jawaban: Kelvin',
            'Nomor 6',
            'Jelaskan hubungan antara iman dan amal saleh dalam kehidupan seorang muslim!',
        ]);

        $preview = $this->service->preview([
            'name' => 'SOAL PSAS PAI KELAS 10.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame(6, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);
        $this->assertSame([
            'single_choice',
            'multiple_choice',
            'true_false',
            'matching',
            'short_answer',
            'essay',
        ], array_column($preview['valid_rows'], 'question_type'));
        $this->assertSame('A', $preview['valid_rows'][0]['correct_answer']);
        $this->assertSame('A, C', $preview['valid_rows'][1]['correct_answer']);
        $this->assertSame('SALAH', $preview['valid_rows'][2]['correct_answer']);
        $this->assertSame('Kelvin', $preview['valid_rows'][4]['correct_answer']);
        $this->assertSame('', $preview['valid_rows'][5]['correct_answer']);
    }

    public function testUploadLimitFollowsConfiguredMegabytes(): void
    {
        $previous = $_ENV['MAX_UPLOAD_MB'] ?? null;
        $_ENV['MAX_UPLOAD_MB'] = '1';
        try {
            $this->expectException(HttpException::class);
            $this->expectExceptionMessage('Ukuran file Word maksimal 1 MB');

            $this->service->preview([
                'name' => 'besar.docx',
                'tmp_name' => __FILE__,
                'error' => UPLOAD_ERR_OK,
                'size' => 2 * 1024 * 1024,
            ]);
        } finally {
            if ($previous === null) {
                unset($_ENV['MAX_UPLOAD_MB']);
            } else {
                $_ENV['MAX_UPLOAD_MB'] = $previous;
            }
        }
    }

    public function testPreviewStoredReusesSavedCopy(): void
    {
        $path = $this->createDocx();

        $preview = $this->service->previewStored($path, 'contoh.docx');

        $this->assertSame('word', $preview['source']);
        $this->assertSame(3, $preview['valid_count']);
        $this->assertFalse($preview['fallback']);
    }

    public function testNumberedStatementsStayInsideOneQuestion(): void
    {
        $path = $this->createParagraphDocx('pernyataan_berurutan.docx', [
            'Nomor 1',
            'Sebutkan organisasi bola basket dunia!',
            'A. FIBA',
            'B. FIVB',
            'Kunci: A',
            'Perhatikan Pernyataan berikut!',
            '1) Basket memiliki organisasi internasional FIBA;',
            '2) Bola voli memiliki organisasi internasional FIVB;',
            '3) Organisasi bola basket Indonesia adalah PERBASI;',
            '4) Organisasi bola voli Indonesia adalah PBVSI;',
            '5) William G. Morgan adalah pencipta bola basket.',
            'Pernyataan yang benar adalah...',
            'A. 1, 2, dan 3',
            'B. 1, 2, dan 4',
            'C. 1, 2, 3, dan 4',
            'D. 2, 3, 4, dan 5',
            'E. 1, 3, 4, dan 5',
            'Kunci: C',
            'Nomor 3',
            'Jelaskan perbedaan FIBA dan FIVB!',
        ], 'SOAL PSAS PJOK KELAS 10.docx');

        $preview = $this->service->preview([
            'name' => 'SOAL PJOK KELAS 10.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame(3, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);
        $this->assertSame([1, 2, 3], array_map('intval', array_column($preview['valid_rows'], 'question_number')));

        $question = $preview['valid_rows'][1];
        $stem = strip_tags((string)$question['question_text']);
        $this->assertStringContainsString('Perhatikan Pernyataan berikut!', $stem);
        $this->assertStringContainsString('Basket memiliki organisasi internasional FIBA', $stem);
        $this->assertStringContainsString('William G. Morgan adalah pencipta bola basket', $stem);
        $this->assertStringContainsString('Pernyataan yang benar adalah', $stem);
        $this->assertSame('single_choice', $question['question_type']);
        $this->assertSame(['A', 'B', 'C', 'D', 'E'], array_column($question['options'], 'option_key'));
        $this->assertSame('C', $question['correct_answer']);
        $this->assertSame(1, (int)$question['options'][2]['is_correct']);
    }

    public function testStatementModeEndsAtOptionsSoNextNumberStartsQuestion(): void
    {
        $path = $this->createParagraphDocx('pernyataan_tanpa_prompt.docx', [
            'Nomor 1',
            'Sebutkan organisasi internasional bola basket dunia!',
            'A. FIBA',
            'B. FIVB',
            'Kunci: A',
            'Perhatikan Pernyataan berikut!',
            '1) Basket memiliki organisasi internasional FIBA;',
            '2) Bola voli memiliki organisasi internasional FIVB;',
            'A. 1, 2, dan 3',
            'B. 1, 2, dan 4',
            'C. 1, 2, 3, dan 4',
            'Kunci: C',
            'Nomor 3',
            'Jelaskan perbedaan FIBA dan FIVB!',
        ], 'SOAL PSAS PJOK KELAS 10.docx');

        $preview = $this->service->preview([
            'name' => 'SOAL PJOK KELAS 10.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame(3, $preview['valid_count']);
        $this->assertSame([1, 2, 3], array_map('intval', array_column($preview['valid_rows'], 'question_number')));

        $stem = strip_tags((string)$preview['valid_rows'][1]['question_text']);
        $this->assertStringContainsString('Perhatikan Pernyataan berikut!', $stem);
        $this->assertStringContainsString('Bola voli memiliki organisasi internasional FIVB', $stem);
        $this->assertSame('C', $preview['valid_rows'][1]['correct_answer']);
    }

    public function testOrderedStatementsFollowOptionsAndKeyWithoutKeywordIntro(): void
    {
        $path = $this->createParagraphDocx('urutan_tindakan.docx', [
            'Perhatikan beberapa tindakan berikut!',
            '1) Bola dipantulkan ke lantai menggunakan satu tangan.',
            '2) Bola diberikan kepada teman dari depan dada.',
            '3) Bola dilempar ke arah ring untuk memperoleh angka.',
            '4) Salah satu kaki menjadi poros ketika pemain memutar badan.',
            'Urutan nama teknik yang tepat berdasarkan pernyataan tersebut adalah..',
            'A. dribbling – chest pass – shooting – pivot',
            'B. passing – dribbling – pivot – shooting',
            'C. shooting – chest pass – dribbling – pivot',
            'D. dribbling – shooting – chest pass – pivot',
            'E. pivot – passing – shooting – dribblingchest pass',
            'Kunci: A',
            'Perhatikan pasangan berikut ini',
            '1) FIFA - Bola basket',
            '2) FIBA - Bola  Basket',
            '3) FIVB - Bola voli',
            '4) PSSI - Sepakbola indonesia',
            'Pasangan yang seluruhnya menunjukkan organisasi yang tepat adalah ....',
            'A. 1, 2, dan 3',
            'B. 1, 3, dan 4',
            'C. 2, 3, dan 4',
            'D. 2, 3, 4, dan 5',
            'E. 1, 2, 3, 4, dan 5',
            'Kunci: C',
        ], 'SOAL PJOK URUTAN.docx');

        $preview = $this->service->preview([
            'name' => 'SOAL PJOK URUTAN.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame(2, $preview['total_rows']);
        $this->assertSame(2, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);
        $this->assertSame([1, 2], array_map('intval', array_column($preview['valid_rows'], 'question_number')));

        $first = $preview['valid_rows'][0];
        $firstStem = strip_tags((string)$first['question_text']);
        foreach ([
            'Bola dipantulkan ke lantai menggunakan satu tangan',
            'Bola diberikan kepada teman dari depan dada',
            'Bola dilempar ke arah ring untuk memperoleh angka',
            'Salah satu kaki menjadi poros ketika pemain memutar badan',
            'Urutan nama teknik yang tepat',
        ] as $fragment) {
            $this->assertStringContainsString($fragment, $firstStem);
        }
        $this->assertSame('single_choice', $first['question_type']);
        $this->assertSame(['A', 'B', 'C', 'D', 'E'], array_column($first['options'], 'option_key'));
        $this->assertSame('A', $first['correct_answer']);

        $second = $preview['valid_rows'][1];
        $secondStem = strip_tags((string)$second['question_text']);
        foreach ([
            'FIFA - Bola basket',
            'FIBA - Bola  Basket',
            'FIVB - Bola voli',
            'PSSI - Sepakbola indonesia',
            'Pasangan yang seluruhnya menunjukkan organisasi yang tepat',
        ] as $fragment) {
            $this->assertStringContainsString($fragment, $secondStem);
        }
        $this->assertSame('single_choice', $second['question_type']);
        $this->assertSame(['A', 'B', 'C', 'D', 'E'], array_column($second['options'], 'option_key'));
        $this->assertSame('C', $second['correct_answer']);

        foreach ($preview['warnings'] as $warning) {
            $this->assertStringNotContainsString('Tidak ada kunci jawaban', $warning);
        }
    }

    public function testNumberedListWithoutKnownIntroIsStillOneQuestion(): void
    {
        $path = $this->createParagraphDocx('urutan_netral.docx', [
            'Berikut uraiannya:',
            '1) Pengukuran dilakukan dari sisi kanan.',
            '2) Hasil dicatat pada tiga percobaan.',
            '3) Rata-rata dihitung dari semua percobaan.',
            'Pilih urutan yang benar.',
            'A. 1, 2, 3',
            'B. 2, 1, 3',
            'Kunci: B',
        ], 'SOAL PJOK URUTAN.docx');

        $preview = $this->service->preview([
            'name' => 'SOAL PJOK URUTAN.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame(1, $preview['total_rows']);
        $this->assertSame(1, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);

        $stem = strip_tags((string)$preview['valid_rows'][0]['question_text']);
        $this->assertStringContainsString('Berikut uraiannya:', $stem);
        $this->assertStringContainsString('Rata-rata dihitung dari semua percobaan', $stem);
        $this->assertSame(['A', 'B'], array_column($preview['valid_rows'][0]['options'], 'option_key'));
        $this->assertSame('B', $preview['valid_rows'][0]['correct_answer']);
    }

    public function testLowercaseLetterPairListStaysInsideOneQuestion(): void
    {
        $path = $this->createParagraphDocx('pasangan_huruf.docx', [
            'Perhatikan pasangan organisasi berikut !',
            'a) FIBA - bola voli indonesia',
            'b) FIFA - Bola voli dunia',
            'c) FIVB - Bola voli dunia',
            'd) PBVSI - Bola basket indonesia',
            'e) PERBASI - Sepak bola Indonesia',
            'Pasangan yang tepat adalah...',
            'A. a',
            'B. b',
            'C. c',
            'D. d',
            'E. e',
            'Kunci: C',
        ], 'SOAL PJOK URUTAN.docx');

        $preview = $this->service->preview([
            'name' => 'SOAL PJOK URUTAN.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame(1, $preview['total_rows']);
        $this->assertSame(1, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);

        $row = $preview['valid_rows'][0];
        $stem = strip_tags((string)$row['question_text']);
        foreach ([
            'FIBA - bola voli indonesia',
            'FIFA - Bola voli dunia',
            'FIVB - Bola voli dunia',
            'PBVSI - Bola basket indonesia',
            'PERBASI - Sepak bola Indonesia',
            'Pasangan yang tepat adalah',
        ] as $fragment) {
            $this->assertStringContainsString($fragment, $stem);
        }
        $this->assertSame('single_choice', $row['question_type']);
        $this->assertSame(['A', 'B', 'C', 'D', 'E'], array_column($row['options'], 'option_key'));
        $this->assertSame('C', $row['correct_answer']);

        foreach ($preview['warnings'] as $warning) {
            $this->assertStringNotContainsString('Tidak ada kunci jawaban', $warning);
        }
    }

    public function testPernyataanDirectionIsReadAsSingleChoice(): void
    {
        $path = $this->createParagraphDocx('arah_pilgan.docx', [
            'Mata Pelajaran: PJOK',
            '1. Dalam pertandingan sepak bola, seorang pemain selain penjaga gawang menyentuh bola dengan tangan secara sengaja. Wasit kemudian menghentikan permainan. Pernyataan yang paling tepat mengenai kejadian tersebut adalah....',
            'A. selalu menghasilkan tendangan sudut',
            'B. dapat merupakan pelanggaran handball, tergantung situasi dan ketentuan yang berlaku',
            'C. selalu menghasilkan lemparan ke dalam',
            'D. tidak pernah dianggap pelanggaran jika bola bergerak cepat',
            'E. hanya merupakan pelanggaran jika dilakukan penjaga gawang',
            'Kunci: B',
            '2. Dalam permainan bola voli, tim penerima berhasil memenangkan sebuah reli. Selain memperoleh angka, tim tersebut juga mendapatkan hak untuk melakukan servis. Sebelum servis berikutnya dilakukan, pemain melakukan perpindahan posisi sesuai urutan rotasi. Pernyataan yang paling tepat adalah ....',
            'A. rotasi dilakukan setiap kali tim mencetak angka',
            'B. rotasi dilakukan ketika tim memperoleh hak servis dari lawan sesuai ketentuan',
            'C. rotasi hanya dilakukan setelah pertandingan selesai',
            'D. rotasi dilakukan hanya oleh pemain depan',
            'E. rotasi berarti mengganti seluruh pemain dalam satu regu',
            'Kunci: B',
            '3. Seorang siswa mengatakan bahwa chest pass dan bounce pass sama-sama merupakan teknik untuk membawa bola menuju ring. Pernyataan tersebut kurang tepat karena ....',
            'A. chest pass dan bounce pass merupakan teknik shooting yang dilakukan dengan cara berbeda',
            'B. chest pass dan bounce pass merupakan teknik passing, sedangkan tujuan utamanya adalah mengoper bola kepada teman',
            'C. chest pass digunakan untuk menggiring bola, sedangkan bounce pass digunakan untuk menembak',
            'D. chest pass dilakukan menggunakan kaki, sedangkan bounce pass dilakukan menggunakan tangan',
            'E. keduanya hanya boleh dilakukan oleh pemain yang berada di bawah ring',
            'Kunci: B',
        ]);

        $preview = $this->service->preview([
            'name' => 'SOAL PJOK ARAH.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        $this->assertSame(3, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);
        foreach ($preview['valid_rows'] as $row) {
            $this->assertSame('single_choice', $row['question_type']);
            $this->assertSame('B', $row['correct_answer']);
            $this->assertSame(['A', 'B', 'C', 'D', 'E'], array_column($row['options'], 'option_key'));
            $this->assertSame(['B'], array_column(
                array_filter($row['options'], static fn(array $option): bool => (int)$option['is_correct'] === 1),
                'option_key'
            ));
        }
    }

    public function testUploadErrorMentionsPhpLimit(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('upload_max_filesize');

        $this->service->preview([
            'name' => 'besar.docx',
            'tmp_name' => '',
            'error' => UPLOAD_ERR_INI_SIZE,
            'size' => 0,
        ]);
    }

    /**
     * @param array<int, string> $paragraphs
     */
    private function createParagraphDocx(string $name, array $paragraphs, string $coreTitle = ''): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . $name;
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
        if ($coreTitle !== '') {
            $zip->addFromString(
                'docProps/core.xml',
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
                . 'xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>'
                . htmlspecialchars($coreTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</dc:title></cp:coreProperties>'
            );
        }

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

    public function testAlternateContentNumberedOrderingThreeColumnMatchingAndNeedsFixSlot(): void
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'tahap2_kompleks.docx';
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
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
            . ' xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"'
            . ' xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape"><w:body>'
            . '<w:p><w:r><w:t>Mata Pelajaran: PAI</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>1. Nilai dari </w:t></w:r>'
            . '<mc:AlternateContent><mc:Choice Requires="wps"><w:r><w:t>pecahan 1/2</w:t></w:r></mc:Choice>'
            . '<mc:Fallback><w:r><w:t>fallback</w:t></w:r></mc:Fallback></mc:AlternateContent>'
            . '<w:r><w:t> adalah ...</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Jawaban: 1/2</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>2. Urutkan langkah-langkah wudhu berikut ini:</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>1) Niat</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>2) Membasuh wajah</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>3) Membasuh kedua tangan</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>4) Mengusap kepala</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>A. 1-2-3-4</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>B. 4-3-2-1</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Kunci: A</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>3. Cocokkan istilah berikut dengan artinya:</w:t></w:r></w:p>'
            . '<w:tbl>'
            . '<w:tr><w:tc><w:p><w:r><w:t>No</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Istilah</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Arti</w:t></w:r></w:p></w:tc></w:tr>'
            . '<w:tr><w:tc><w:p><w:r><w:t>1</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Shalat</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Doa</w:t></w:r></w:p></w:tc></w:tr>'
            . '<w:tr><w:tc><w:p><w:r><w:t>2</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Zakat</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Suci</w:t></w:r></w:p></w:tc></w:tr>'
            . '</w:tbl>'
            . '<w:p><w:r><w:t>4. Soal ini belum punya kunci jawaban.</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>A. Pilihan satu</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>B. Pilihan dua</w:t></w:r></w:p>'
            . '</w:body></w:document>'
        );
        $zip->close();

        $preview = $this->service->preview([
            'name' => 'tahap2_kompleks.docx',
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($path),
        ]);

        // 4 nomor soal utama tetap 4 slot (tidak pecah dan tidak hilang).
        $this->assertSame(4, $preview['total_rows']);
        $this->assertSame(3, $preview['valid_count']);
        $this->assertSame(1, $preview['invalid_count']);
        $this->assertSame([1, 2, 3, 4], array_column($preview['rows'], 'question_number'));

        // Soal #1: mc:AlternateContent Choice terbaca dan pecahan 1/2 tidak terpecah.
        $q1 = $preview['valid_rows'][0];
        $this->assertStringContainsString('pecahan', strip_tags((string)$q1['question_text']));
        $this->assertStringNotContainsString('fallback', strip_tags((string)$q1['question_text']));
        $this->assertSame('short_answer', $q1['question_type']);
        $this->assertSame('1/2', $q1['correct_answer']);

        // Soal #2: urutkan 1)..4) tetap dalam 1 soal utama.
        $q2 = $preview['valid_rows'][1];
        $this->assertSame('single_choice', $q2['question_type']);
        $this->assertStringContainsString('Niat', strip_tags((string)$q2['question_text']));
        $this->assertStringContainsString('Mengusap kepala', strip_tags((string)$q2['question_text']));

        // Soal #3: tabel 3 kolom (No | Istilah | Arti) terbaca sebagai 1 soal matching dengan 2 pasangan.
        $q3 = $preview['valid_rows'][2];
        $this->assertSame('matching', $q3['question_type']);
        $this->assertCount(2, $q3['options']);
        $this->assertSame('<p>Shalat</p>', $q3['options'][0]['option_text']);
        $this->assertSame('<p>Doa</p>', $q3['options'][0]['match_text']);

        // Soal #4: tetap di slot #4 dengan status needs_fix (Perlu perbaikan) dan konten tersimpan.
        $q4 = $preview['invalid_rows'][0];
        $this->assertSame(4, $q4['question_number']);
        $this->assertSame('needs_fix', $q4['status']);
        $this->assertSame('Perlu perbaikan', $q4['status_label']);
        $this->assertStringContainsString('belum punya kunci', strip_tags((string)$q4['question_text']));
    }

    private function createRawDocx(): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'mentah.docx';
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
            . '<w:p><w:r><w:t>Mata Pelajaran: PAI</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Catatan penting untuk diedit manual oleh guru.</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Langkah berikutnya:</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Periksa naskah sebelum dipakai pada ujian.</w:t></w:r></w:p>'
            . '</w:body></w:document>'
        );
        $zip->close();

        return $path;
    }

    private function createDocx(bool $bidi = true): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'soal.docx';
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

        $zip->addFromString('word/document.xml', $this->documentXml($bidi));
        $zip->close();

        return $path;
    }

    private function documentXml(bool $bidi = true): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
            . ' xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"><w:body>'
            . '<w:p><w:r><w:t>Mata Pelajaran: PAI</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>1. Apa hukum membaca basmalah sebelum shalat?</w:t></w:r></w:p>'
            . '<w:p>' . ($bidi ? '<w:pPr><w:bidi/></w:pPr>' : '') . '<w:r><w:t>اقرأ بسم الله الرحمن الرحيم</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>a. Wajib</w:t></w:r></w:p>'
            . '<w:p><w:r><w:rPr><w:b/></w:rPr><w:t>b. Sunnah</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>c. Makruh</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>d. Haram</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>2. Hitung hasil dari </w:t></w:r>'
            . '<m:oMath><m:f><m:num><m:r><m:t>1</m:t></m:r></m:num><m:den><m:r><m:t>2</m:t></m:r></m:den></m:f></m:oMath>'
            . '<w:r><w:t> + </w:t></w:r>'
            . '<m:oMath><m:sSup><m:e><m:r><m:t>x</m:t></m:r></m:e><m:sup><m:r><m:t>2</m:t></m:r></m:sup></m:sSup></m:oMath>'
            . '</w:p>'
            . '<w:p><w:r><w:t>a. 1</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>b. 2</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Kunci: B</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>3. Jodohkan istilah dengan artinya.</w:t></w:r></w:p>'
            . '<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Shalat</w:t></w:r></w:p></w:tc>'
            . '<w:tc><w:p><w:r><w:t>Ibadah</w:t></w:r></w:p></w:tc></w:tr>'
            . '<w:tr><w:tc><w:p><w:r><w:t>Zakat</w:t></w:r></w:p></w:tc>'
            . '<w:tc><w:p><w:r><w:t>Harta</w:t></w:r></w:p></w:tc></w:tr></w:tbl>'
            . '<w:p><w:r><w:t>KUNCI JAWABAN</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>1. B</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>2. B</w:t></w:r></w:p>'
            . '</w:body></w:document>';
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
