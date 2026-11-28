<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\AuditService;
use App\Services\StudentImportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PDO;

final class StudentImportServiceTest extends TestCase
{
    private PDO $db;
    private StudentImportService $service;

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
        $this->service = new StudentImportService($this->db, $audit);
    }

    protected function tearDown(): void
    {
        $this->service->clearCredentials();
        Database::resetConnection();
    }

    public function testPreviewAndCommitExcelFile(): void
    {
        // 1. Create a dummy class in DB
        $className = 'XII-IMP-' . bin2hex(random_bytes(2));
        $stmtClass = $this->db->prepare("INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, '2026/2027', 12, 1)");
        $stmtClass->execute([$className]);
        $classId = (int)$this->db->lastInsertId();

        $nis1 = 'IMP_' . bin2hex(random_bytes(3));
        $nis2 = 'IMP_' . bin2hex(random_bytes(3));
        $user1 = 'usr_' . bin2hex(random_bytes(3));
        $user2 = 'usr_' . bin2hex(random_bytes(3));

        // 2. Build temporary XLSX file
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['NIS', 'NISN', 'Nama Lengkap', 'Kelas', 'Jenis Kelamin', 'Username', 'Password', 'Email'],
            [$nis1, '0089991111', 'Siswa Import Satu', $className, 'L', $user1, 'Pass#123', 'imp1@test.id'],
            [$nis2, '0089991112', 'Siswa Import Dua', $className, 'P', $user2, 'Pass#123', 'imp2@test.id'],
            ['', '0089991113', 'Siswa Tanpa NIS', $className, 'L', 'user_imp_3', 'Pass#123', 'imp3@test.id'], // Invalid row (missing NIS)
        ]);

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_import_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpFile);

        $fileArray = [
            'name' => 'siswa_test.xlsx',
            'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'tmp_name' => $tmpFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tmpFile),
        ];

        // 3. Test Preview
        $preview = $this->service->preview($fileArray);
        $this->assertNotEmpty($preview['batch_id']);
        $this->assertSame(3, $preview['total_rows']);
        $this->assertSame(2, $preview['valid_count']);
        $this->assertSame(1, $preview['invalid_count']);
        $this->assertSame('NIS kosong', $preview['invalid_rows'][0]['errors']);
        $this->assertFalse($preview['valid_preview'][0]['password_generated']);

        // 4. Test Commit
        $commitResult = $this->service->commit($preview['batch_id'], 'skip');
        $this->assertSame(2, $commitResult['imported']);
        $this->assertSame(0, $commitResult['skipped']);
        $this->assertCount(2, $commitResult['credentials']);
        $this->assertSame('file', $commitResult['credentials'][0]['source']);
        $this->assertSame('Pass#123', $commitResult['credentials'][0]['password']);
        $this->assertCount(2, $this->service->credentials());

        // Verify inserted into database
        $checkStmt = $this->db->prepare('SELECT COUNT(*) FROM students WHERE student_number IN (?, ?)');
        $checkStmt->execute([$nis1, $nis2]);
        $this->assertSame(2, (int)$checkStmt->fetchColumn());

        // 5. Test Template generation
        $template = $this->service->generateTemplate();
        $this->assertNotEmpty($template);

        // Cleanup
        $this->db->prepare('DELETE FROM students WHERE student_number IN (?, ?)')->execute([$nis1, $nis2]);
        $this->db->prepare('DELETE FROM users WHERE username IN (?, ?)')->execute([$user1, $user2]);
        $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$classId]);
        @unlink($tmpFile);
    }

    public function testGeneratedPasswordWhenColumnIsEmpty(): void
    {
        $className = 'XII-GEN-' . bin2hex(random_bytes(2));
        $this->db->prepare("INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, '2026/2027', 12, 1)")
            ->execute([$className]);
        $classId = (int)$this->db->lastInsertId();

        $nis = 'GEN_' . bin2hex(random_bytes(3));
        $username = 'gen_' . bin2hex(random_bytes(3));

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['NIS', 'NISN', 'Nama Lengkap', 'Kelas', 'Jenis Kelamin', 'Username', 'Password'],
            [$nis, '0089993333', 'Siswa Password Otomatis', $className, 'P', $username, ''],
        ]);
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_import_gen_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpFile);

        $preview = $this->service->preview([
            'name' => 'siswa_generated.xlsx',
            'tmp_name' => $tmpFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tmpFile),
        ], $classId);

        $this->assertSame(1, $preview['valid_count']);
        $row = $preview['valid_preview'][0];
        $this->assertTrue($row['password_generated']);
        $this->assertNotSame($nis, $row['password']);
        $this->assertGreaterThanOrEqual(8, strlen((string)$row['password']));

        $commit = $this->service->commit($preview['batch_id'], 'skip');
        $this->assertSame(1, $commit['imported']);
        $this->assertCount(1, $commit['credentials']);
        $this->assertSame('generated', $commit['credentials'][0]['source']);
        $this->assertSame($row['password'], $commit['credentials'][0]['password']);

        $hash = (string)$this->db->query(
            "SELECT password_hash FROM users WHERE username = " . $this->db->quote($username)
        )->fetchColumn();
        $this->assertTrue(password_verify((string)$row['password'], $hash));

        $file = $this->service->generateCredentialsFile($commit['credentials']);
        $this->assertSame('PK', substr($file, 0, 2));

        $this->db->prepare('DELETE FROM students WHERE student_number = ?')->execute([$nis]);
        $this->db->prepare('DELETE FROM users WHERE username = ?')->execute([$username]);
        $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$classId]);
        @unlink($tmpFile);
    }

    public function testHeaderFileKeepsExtraColumnsWhenTargetClassSelected(): void    {
        $className = 'XII-TGT-' . bin2hex(random_bytes(2));
        $this->db->prepare("INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, '2026/2027', 12, 1)")
            ->execute([$className]);
        $classId = (int)$this->db->lastInsertId();

        $nis = 'TGT_' . bin2hex(random_bytes(3));
        $username = 'tgt_' . bin2hex(random_bytes(3));

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['NIS', 'NISN', 'Nama Lengkap', 'Kelas', 'Jenis Kelamin', 'Username', 'Password', 'Email'],
            [$nis, '0089992222', 'Siswa Kelas Tujuan', '', 'P', $username, 'Pass#123', 'tgt@test.id'],
        ]);
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_import_target_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpFile);

        $preview = $this->service->preview([
            'name' => 'siswa_target.xlsx',
            'tmp_name' => $tmpFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tmpFile),
        ], $classId);

        $this->assertSame(1, $preview['valid_count']);
        $row = $preview['valid_preview'][0];
        $this->assertSame($className, $row['kelas_name']);
        $this->assertSame('0089992222', $row['nisn']);
        $this->assertSame($username, $row['username']);
        $this->assertSame('F', $row['gender']);

        $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$classId]);
        @unlink($tmpFile);
    }
}
