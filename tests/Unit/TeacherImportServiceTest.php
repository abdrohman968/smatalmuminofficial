<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\AuditService;
use App\Services\TeacherImportService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PDO;

final class TeacherImportServiceTest extends TestCase
{
    private PDO $db;
    private TeacherImportService $service;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->service = new TeacherImportService($this->db, new AuditService($this->db));
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    private function buildFile(array $rows): array
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(array_merge([
            ['NIP', 'Nama Lengkap', 'Email', 'Username', 'Password', 'Status'],
        ], $rows));

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_teacher_import_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpFile);

        return [
            'name' => 'guru_test.xlsx',
            'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'tmp_name' => $tmpFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tmpFile),
        ];
    }

    public function testPreviewAndCommitExcelFile(): void
    {
        $suffix = bin2hex(random_bytes(3));
        $nip1 = 'IMP-NIP-' . $suffix . '-1';
        $nip2 = 'IMP-NIP-' . $suffix . '-2';
        $user1 = 'guru_imp_' . $suffix . '_1';
        $user2 = 'guru_imp_' . $suffix . '_2';

        $file = $this->buildFile([
            [$nip1, 'Guru Import Satu', 'guru1_' . $suffix . '@test.id', $user1, 'Pass#123', 'Aktif'],
            [$nip2, 'Guru Import Dua', 'guru2_' . $suffix . '@test.id', $user2, 'Pass#123', 'Nonaktif'],
            ['', 'Guru Tanpa NIP', 'guru3_' . $suffix . '@test.id', 'guru_imp_' . $suffix . '_3', 'Pass#123', 'Aktif'],
            [$nip1, 'Guru Duplikat', 'guru4_' . $suffix . '@test.id', 'guru_imp_' . $suffix . '_4', 'Pass#123', 'Aktif'],
        ]);

        $preview = $this->service->preview($file);
        $this->assertNotEmpty($preview['batch_id']);
        $this->assertSame(4, $preview['total_rows']);
        $this->assertSame(2, $preview['valid_count']);
        $this->assertSame(2, $preview['invalid_count']);
        $this->assertSame('NIP kosong', $preview['invalid_rows'][0]['errors']);
        $this->assertStringContainsString('duplikat di dalam file Excel', $preview['invalid_rows'][1]['errors']);

        $commit = $this->service->commit($preview['batch_id'], 'skip');
        $this->assertSame(2, $commit['imported']);
        $this->assertSame(0, $commit['updated']);
        $this->assertSame(0, $commit['skipped']);

        $stmt = $this->db->prepare("SELECT u.username, u.is_active, t.employee_number
            FROM teachers t JOIN users u ON u.id = t.user_id
            WHERE t.employee_number IN (?, ?) ORDER BY t.employee_number");
        $stmt->execute([$nip1, $nip2]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->assertCount(2, $rows);
        $this->assertSame($user1, $rows[0]['username']);
        $this->assertSame('1', (string)$rows[0]['is_active']);
        $this->assertSame($user2, $rows[1]['username']);
        $this->assertSame('0', (string)$rows[1]['is_active']);

        // Re-import file yang sama dengan strategi update -> memperbarui, bukan menduplikasi.
        $again = $this->service->preview($this->buildFile([
            [$nip1, 'Guru Import Satu (Revisi)', 'guru1_' . $suffix . '@test.id', $user1, 'Pass#123', 'Aktif'],
        ]));
        $update = $this->service->commit($again['batch_id'], 'update');
        $this->assertSame(0, $update['imported']);
        $this->assertSame(1, $update['updated']);

        $name = $this->db->prepare("SELECT u.full_name FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.employee_number = ?");
        $name->execute([$nip1]);
        $this->assertSame('Guru Import Satu (Revisi)', $name->fetchColumn());

        // Bersihkan data uji (teachers ikut terhapus lewat ON DELETE CASCADE).
        $this->db->prepare('DELETE FROM users WHERE username IN (?, ?)')->execute([$user1, $user2]);
        @unlink($file['tmp_name']);
    }

    public function testDefaultsUsernameAndPasswordToNipAndGeneratesTemplate(): void
    {
        $suffix = bin2hex(random_bytes(3));
        $nip = 'IMP-NIP-' . $suffix . '-3';

        $preview = $this->service->preview($this->buildFile([
            [$nip, 'Guru Default Akun', '', '', '', ''],
        ]));

        $this->assertSame(1, $preview['valid_count']);
        $this->assertSame($nip, $preview['valid_preview'][0]['username']);
        $this->assertTrue($preview['valid_preview'][0]['password_generated']);
        $this->assertNotSame($nip, $preview['valid_preview'][0]['password']);
        $this->assertGreaterThanOrEqual(8, strlen((string)$preview['valid_preview'][0]['password']));
        $this->assertSame(1, $preview['valid_preview'][0]['is_active']);

        // Template harus berupa Excel (.xlsx) dengan sheet Petunjuk.
        $template = $this->service->generateTemplate();
        $this->assertNotEmpty($template);

        $tmp = tempnam(sys_get_temp_dir(), 'tpl_teacher_') . '.xlsx';
        file_put_contents($tmp, $template);
        $book = IOFactory::load($tmp);
        $this->assertGreaterThanOrEqual(2, $book->getSheetCount());
        $this->assertSame('NIP', $book->getSheet(0)->getCell('A1')->getValue());
        $this->assertSame('Petunjuk', $book->getSheet(1)->getTitle());
        @unlink($tmp);
    }
}
