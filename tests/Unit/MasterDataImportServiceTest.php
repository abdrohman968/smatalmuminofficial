<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use App\Services\AuditService;
use App\Services\MasterDataImportService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;
use PDO;

final class MasterDataImportServiceTest extends TestCase
{
    private PDO $db;
    private MasterDataImportService $service;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->service = new MasterDataImportService($this->db, new AuditService($this->db));
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    /**
     * @param array<int,array<int,string>> $rows
     */
    private function buildFile(array $headers, array $rows, string $filename): array
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray(array_merge([$headers], $rows));

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_master_import_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpFile);

        return [
            'name' => $filename,
            'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'tmp_name' => $tmpFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tmpFile),
        ];
    }

    private function firstMajor(): array
    {
        $row = $this->db->query('SELECT name FROM majors ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $this->assertNotEmpty($row, 'Database uji harus memiliki minimal satu jurusan.');

        return $row;
    }

    public function testPreviewAndCommitMajors(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $code1 = 'TST-' . $suffix . '-1';
        $code2 = 'TST-' . $suffix . '-2';
        $name1 = 'Jurusan Uji Satu ' . $suffix;
        $name2 = 'Jurusan Uji Dua ' . $suffix;

        $file = $this->buildFile(
            ['Kode', 'Nama Jurusan', 'Status'],
            [
                [$code1, $name1, 'Aktif'],
                ['', $name2, 'Nonaktif'],
                [$code2, $name1, 'Aktif'],
                ['ONLYCODE-' . $suffix, '', 'Aktif'],
            ],
            'jurusan.xlsx'
        );

        $preview = $this->service->previewMajors($file);
        $this->assertNotEmpty($preview['batch_id']);
        $this->assertSame(4, $preview['total_rows']);
        $this->assertSame(2, $preview['valid_count']);
        $this->assertSame(2, $preview['invalid_count']);
        $this->assertStringContainsString('duplikat di dalam file Excel', $preview['invalid_rows'][0]['errors']);
        $this->assertStringContainsString('Nama jurusan kosong', $preview['invalid_rows'][1]['errors']);

        // Kode otomatis dibuat dari nama bila kolom kode kosong.
        $this->assertNotSame('', $preview['valid_preview'][1]['code']);
        $this->assertSame(0, $preview['valid_preview'][1]['is_active']);

        $commit = $this->service->commitMajors($preview['batch_id'], 'skip');
        $this->assertSame(2, $commit['imported']);
        $this->assertSame(0, $commit['updated']);
        $this->assertSame(0, $commit['skipped']);

        $stmt = $this->db->prepare('SELECT code, name, is_active FROM majors WHERE code = ?');
        $stmt->execute([$code1]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertNotEmpty($row);
        $this->assertSame($name1, $row['name']);
        $this->assertSame('1', (string)$row['is_active']);

        $generated = $this->db->prepare('SELECT name, is_active FROM majors WHERE code = ?');
        $generated->execute([$preview['valid_preview'][1]['code']]);
        $generatedRow = $generated->fetch(PDO::FETCH_ASSOC);
        $this->assertNotEmpty($generatedRow);
        $this->assertSame($name2, $generatedRow['name']);

        // Commit ulang dengan strategi update memperbarui, bukan menduplikasi.
        $name1b = $name1 . ' Revisi';
        $again = $this->service->previewMajors($this->buildFile(
            ['Kode', 'Nama Jurusan', 'Status'],
            [[$code1, $name1b, 'Nonaktif']],
            'jurusan-revisi.xlsx'
        ));
        $update = $this->service->commitMajors($again['batch_id'], 'update');
        $this->assertSame(0, $update['imported']);
        $this->assertSame(1, $update['updated']);

        $check = $this->db->prepare('SELECT name, is_active FROM majors WHERE code = ?');
        $check->execute([$code1]);
        $updated = $check->fetch(PDO::FETCH_ASSOC);
        $this->assertSame($name1b, $updated['name']);
        $this->assertSame('0', (string)$updated['is_active']);

        $this->db->prepare('DELETE FROM majors WHERE code IN (?, ?)')->execute([$code1, $preview['valid_preview'][1]['code']]);
        @unlink($file['tmp_name']);
    }

    public function testPreviewAndCommitClasses(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $majorName = $this->firstMajor()['name'];
        $className = 'XII UJI ' . $suffix;
        $year = '2031/2032';

        $file = $this->buildFile(
            ['Nama Kelas', 'Jurusan', 'Tahun Ajaran', 'Status'],
            [
                [$className, $majorName, $year, 'Aktif'],
                ['X UJI ' . $suffix, 'Jurusan Tidak Ada ' . $suffix, $year, 'Aktif'],
                [$className, $majorName, $year, 'Aktif'],
            ],
            'kelas.xlsx'
        );

        $preview = $this->service->previewClasses($file);
        $this->assertSame(3, $preview['total_rows']);
        $this->assertSame(1, $preview['valid_count']);
        $this->assertSame(2, $preview['invalid_count']);
        $this->assertStringContainsString('tidak ditemukan', $preview['invalid_rows'][0]['errors']);
        $this->assertStringContainsString('duplikat di dalam file Excel', $preview['invalid_rows'][1]['errors']);
        $this->assertSame(12, $preview['valid_preview'][0]['grade_level']);
        $this->assertSame($year, $preview['valid_preview'][0]['academic_year']);

        $commit = $this->service->commitClasses($preview['batch_id'], 'skip');
        $this->assertSame(1, $commit['imported']);

        $check = $this->db->prepare('SELECT academic_year, grade_level FROM classes WHERE name = ?');
        $check->execute([$className]);
        $row = $check->fetch(PDO::FETCH_ASSOC);
        $this->assertNotEmpty($row);
        $this->assertSame($year, $row['academic_year']);
        $this->assertSame('12', (string)$row['grade_level']);

        $this->db->prepare('DELETE FROM classes WHERE name = ?')->execute([$className]);
        @unlink($file['tmp_name']);
    }

    public function testPreviewAndCommitSubjects(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $code = 'UJI-' . $suffix;
        $name = 'Mata Pelajaran Uji ' . $suffix;
        $majorName = $this->firstMajor()['name'];

        $file = $this->buildFile(
            ['Kode', 'Nama Mata Pelajaran', 'Grup', 'Jurusan', 'Kelas', 'Status'],
            [
                [$code, $name, 'Pesantren', $majorName, '', 'Aktif'],
                ['', 'Mapel Tanpa Kode ' . $suffix, '', '', '', ''],
            ],
            'mapel.xlsx'
        );

        $preview = $this->service->previewSubjects($file);
        $this->assertSame(2, $preview['total_rows']);
        $this->assertSame(2, $preview['valid_count']);
        $this->assertSame(0, $preview['invalid_count']);
        $this->assertSame($code, $preview['valid_preview'][0]['code']);
        $this->assertNotEmpty($preview['valid_preview'][1]['code']);
        $this->assertNotNull($preview['valid_preview'][0]['major_id']);
        $this->assertSame('pesantren', $preview['valid_preview'][0]['curriculum_group']);
        $this->assertSame('dinas', $preview['valid_preview'][1]['curriculum_group']);

        $commit = $this->service->commitSubjects($preview['batch_id'], 'skip');
        $this->assertSame(2, $commit['imported']);

        $check = $this->db->prepare('SELECT name, curriculum_group, major_id, is_active FROM subjects WHERE code = ?');
        $check->execute([$code]);
        $row = $check->fetch(PDO::FETCH_ASSOC);
        $this->assertNotEmpty($row);
        $this->assertSame($name, $row['name']);
        $this->assertSame('pesantren', $row['curriculum_group']);
        $this->assertNotNull($row['major_id']);
        $this->assertSame('1', (string)$row['is_active']);

        $this->db->prepare('DELETE FROM subjects WHERE code IN (?, ?)')
            ->execute([$code, $preview['valid_preview'][1]['code']]);
        @unlink($file['tmp_name']);
    }

    public function testTemplatesAreExcelWithGuideSheet(): void
    {
        $templates = [
            'majors' => [$this->service->templateMajors(), 'Kode', 'Nama Jurusan'],
            'classes' => [$this->service->templateClasses(), 'Nama Kelas', 'Jurusan'],
            'subjects' => [$this->service->templateSubjects(), 'Kode', 'Nama Mata Pelajaran'],
        ];

        foreach ($templates as $entity => [$content, $firstHeader, $secondHeader]) {
            $this->assertNotEmpty($content, "Template {$entity} kosong.");
            $this->assertSame('PK', substr($content, 0, 2), "Template {$entity} bukan file xlsx.");

            $tmp = tempnam(sys_get_temp_dir(), 'tpl_master_' . $entity . '_') . '.xlsx';
            file_put_contents($tmp, $content);
            $book = IOFactory::load($tmp);

            $this->assertGreaterThanOrEqual(2, $book->getSheetCount());
            $this->assertSame($firstHeader, $book->getSheet(0)->getCell('A1')->getValue());
            $this->assertSame($secondHeader, $book->getSheet(0)->getCell('B1')->getValue());
            if ($entity === 'subjects') {
                $this->assertSame('Grup', $book->getSheet(0)->getCell('C1')->getValue());
            }
            $this->assertSame('Petunjuk', $book->getSheet(1)->getTitle());
            @unlink($tmp);
        }
    }
}
