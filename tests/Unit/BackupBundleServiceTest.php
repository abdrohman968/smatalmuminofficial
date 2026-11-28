<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\BackupBundleService;
use PDO;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

final class BackupBundleServiceTest extends TestCase
{
    private PDO $db;
    private string $root;
    private string $backups;
    private BackupBundleService $service;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'backup_bundle_' . bin2hex(random_bytes(6));
        $this->backups = $this->root . '/backups';
        mkdir($this->backups, 0777, true);
        mkdir($this->root . '/storage/uploads/nested', 0777, true);
        mkdir($this->root . '/storage/proctor', 0777, true);
        file_put_contents($this->root . '/storage/uploads/nested/gambar.txt', 'gambar soal');
        file_put_contents($this->root . '/storage/proctor/snap.txt', 'snapshot');
        $this->service = new BackupBundleService($this->db, $this->backups, $this->root);
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->root)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($this->root);
    }

    public function testCreateMakesVerifiableBundleWithUploadsAndProctor(): void
    {
        $bundle = $this->service->create('20261129-060000', true, 7);

        $this->assertFileExists($this->backups . '/backup-20261129-060000.sql');
        $this->assertFileExists($this->backups . '/files-20261129-060000.zip');
        $this->assertFileExists($this->backups . '/manifest-20261129-060000.json');
        $this->assertSame('20261129-060000', trim((string)file_get_contents($this->backups . '/LATEST')));
        $this->assertSame(
            (string)hash_file('sha256', $this->backups . '/backup-20261129-060000.sql'),
            $bundle['database']['sha256']
        );

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($this->backups . '/files-20261129-060000.zip') === true);
        $this->assertNotFalse($zip->locateName('storage/uploads/nested/gambar.txt'));
        $this->assertNotFalse($zip->locateName('storage/proctor/snap.txt'));
        $zip->close();

        $verified = $this->service->verify('latest');
        $this->assertSame('20261129-060000', $verified['stamp']);
    }

    public function testVerifyRejectsModifiedDump(): void
    {
        $this->service->create('20261129-060001', true, 7);
        file_put_contents(
            $this->backups . '/backup-20261129-060001.sql',
            (string)file_get_contents($this->backups . '/backup-20261129-060001.sql') . '-- diubah',
            FILE_APPEND
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Integritas database');
        $this->service->verify('latest');
    }

    public function testVerifyRejectsMissingFilesArchive(): void
    {
        $this->service->create('20261129-060002', true, 7);
        unlink($this->backups . '/files-20261129-060002.zip');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Berkas backup tidak ada');
        $this->service->verify('20261129-060002');
    }

    public function testPruneKeepsOnlyNewestBundles(): void
    {
        $this->service->create('20261129-060010', true, 2);
        $this->service->create('20261129-060011', true, 2);
        $this->service->create('20261129-060012', true, 2);

        $this->assertFileDoesNotExist($this->backups . '/manifest-20261129-060010.json');
        $this->assertFileDoesNotExist($this->backups . '/backup-20261129-060010.sql');
        $this->assertFileExists($this->backups . '/manifest-20261129-060012.json');
        $this->assertSame('20261129-060012', trim((string)file_get_contents($this->backups . '/LATEST')));
        $this->assertCount(2, $this->service->list());
    }

    public function testCreateCanSkipProctorArchive(): void
    {
        $bundle = $this->service->create('20261129-060020', false, 7);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($this->backups . '/files-20261129-060020.zip') === true);
        $this->assertNotFalse($zip->locateName('storage/uploads/nested/gambar.txt'));
        $this->assertFalse($zip->locateName('storage/proctor/snap.txt'));
        $zip->close();
        $this->assertSame(1, $bundle['files']['entries']);
    }

    public function testRestoreFilesRejectsUnsafeZipAndRestoresSafeFiles(): void
    {
        $this->service->create('20261129-060030', true, 7);
        unlink($this->root . '/storage/uploads/nested/gambar.txt');
        $restored = $this->service->restoreFiles('20261129-060030', $this->root);
        $this->assertGreaterThanOrEqual(2, $restored);
        $this->assertFileExists($this->root . '/storage/uploads/nested/gambar.txt');

        $unsafe = $this->backups . '/files-20261129-060030.zip';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($unsafe, ZipArchive::OVERWRITE) === true);
        $zip->addFromString('../bocor.txt', 'tidak boleh');
        $zip->close();
        $manifestPath = $this->backups . '/manifest-20261129-060030.json';
        $manifest = json_decode((string)file_get_contents($manifestPath), true);
        $manifest['files']['sha256'] = (string)hash_file('sha256', $unsafe);
        file_put_contents($manifestPath, json_encode($manifest));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('nama berkas tidak aman');
        $this->service->restoreFiles('20261129-060030', $this->root);
    }
}
