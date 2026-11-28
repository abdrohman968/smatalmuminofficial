<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use FilesystemIterator;
use ZipArchive;

/**
 * Backup lengkap: dump database + arsip storage/uploads dan storage/proctor.
 *
 * DatabaseBackupService hanya menghasilkan .sql. Layanan ini membungkusnya
 * dengan arsip berkas, manifest SHA-256, rotasi, dan pemulihan berkas.
 */
final class BackupBundleService
{
    private DatabaseBackupService $databaseBackup;

    public function __construct(
        private PDO $db,
        private string $backupDir,
        private string $appDir,
        ?DatabaseBackupService $databaseBackup = null
    ) {
        $this->databaseBackup = $databaseBackup ?? new DatabaseBackupService($db);
    }

    /**
     * @return array{stamp: string, created_at: string, database: array<string,mixed>, files: array<string,mixed>, kept: int}
     */
    public function create(?string $stamp = null, bool $includeProctor = true, int $keep = 7): array
    {
        $stamp ??= date('Ymd-His');
        if (!preg_match('/^\d{8}-\d{6}$/', $stamp)) {
            throw new RuntimeException('Stamp backup harus berformat YYYYMMDD-HHMMSS.');
        }
        $this->ensureDir($this->backupDir);

        $sqlPath = $this->backupDir . '/backup-' . $stamp . '.sql';
        $zipPath = $this->backupDir . '/files-' . $stamp . '.zip';
        $manifestPath = $this->backupDir . '/manifest-' . $stamp . '.json';

        $this->databaseBackup->dumpToFile($sqlPath);
        $entries = $this->archiveFiles($zipPath, $includeProctor);

        $bundle = [
            'stamp' => $stamp,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'database' => [
                'file' => basename($sqlPath),
                'sha256' => (string)hash_file('sha256', $sqlPath),
                'bytes' => (int)filesize($sqlPath),
            ],
            'files' => [
                'file' => basename($zipPath),
                'sha256' => (string)hash_file('sha256', $zipPath),
                'bytes' => (int)filesize($zipPath),
                'entries' => $entries,
            ],
        ];

        $this->writeJson($manifestPath, $bundle);
        $this->write($this->backupDir . '/LATEST', $stamp . PHP_EOL);
        $bundle['kept'] = $this->prune($keep);

        return $bundle;
    }

    /**
     * Periksa keberadaan dan SHA-256 kedua berkas sebelum dipakai untuk restore.
     *
     * @return array{stamp: string, database: array<string,mixed>, files: array<string,mixed>}
     */
    public function verify(string $stamp = 'latest'): array
    {
        $manifestPath = $this->manifestPath($stamp);
        $raw = @file_get_contents($manifestPath);
        if ($raw === false) {
            throw new RuntimeException('Manifest backup tidak dapat dibaca: ' . basename($manifestPath));
        }

        try {
            $bundle = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new RuntimeException('Manifest backup rusak: ' . $e->getMessage());
        }

        foreach (['database', 'files'] as $part) {
            $meta = $bundle[$part] ?? null;
            if (!is_array($meta) || !isset($meta['file'], $meta['sha256'])) {
                throw new RuntimeException('Manifest backup tidak memuat metadata ' . $part . '.');
            }
            $path = $this->backupDir . '/' . basename((string)$meta['file']);
            if (!is_file($path)) {
                throw new RuntimeException('Berkas backup tidak ada: ' . basename($path));
            }
            $actual = (string)hash_file('sha256', $path);
            if (!hash_equals((string)$meta['sha256'], $actual)) {
                throw new RuntimeException('Integritas ' . $part . ' tidak cocok dengan manifest.');
            }
        }

        $sqlPath = $this->backupDir . '/' . basename((string)$bundle['database']['file']);
        $head = (string)file_get_contents($sqlPath, false, null, 0, 4096);
        if (!str_contains($head, '-- Cadangan database') || !str_contains($head, 'FOREIGN_KEY_CHECKS')) {
            throw new RuntimeException('Dump database tidak dikenali sebagai backup aplikasi ini.');
        }

        $zip = new ZipArchive();
        $zipPath = $this->backupDir . '/' . basename((string)$bundle['files']['file']);
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Arsip berkas backup tidak dapat dibuka.');
        }
        $zip->close();

        return [
            'stamp' => (string)($bundle['stamp'] ?? basename($manifestPath, '.json')),
            'database' => $bundle['database'],
            'files' => $bundle['files'],
        ];
    }

    /**
     * @return list<array{stamp: string, created_at: string, database_bytes: int, files_bytes: int}>
     */
    public function list(): array
    {
        $manifests = glob($this->backupDir . '/manifest-*.json') ?: [];
        sort($manifests);
        $result = [];
        foreach ($manifests as $path) {
            $raw = @file_get_contents($path);
            if ($raw === false) {
                continue;
            }
            $data = json_decode($raw, true);
            if (!is_array($data)) {
                continue;
            }
            $result[] = [
                'stamp' => (string)($data['stamp'] ?? basename($path, '.json')),
                'created_at' => (string)($data['created_at'] ?? ''),
                'database_bytes' => (int)($data['database']['bytes'] ?? 0),
                'files_bytes' => (int)($data['files']['bytes'] ?? 0),
            ];
        }
        return $result;
    }

    /** Hapus bundle terlama sampai tersisa `$keep` bundle terakhir. */
    public function prune(int $keep): int
    {
        $keep = max(1, $keep);
        $manifests = glob($this->backupDir . '/manifest-*.json') ?: [];
        sort($manifests);
        if (count($manifests) <= $keep) {
            return 0;
        }

        $deleted = 0;
        $removedStamps = [];
        foreach (array_slice($manifests, 0, count($manifests) - $keep) as $path) {
            $raw = @file_get_contents($path);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            $files = [basename($path)];
            if (is_array($data)) {
                foreach (['database', 'files'] as $part) {
                    if (isset($data[$part]['file'])) {
                        $files[] = basename((string)$data[$part]['file']);
                    }
                }
            }
            foreach ($files as $file) {
                if (@unlink($this->backupDir . '/' . $file)) {
                    $deleted++;
                }
            }
            $removedStamps[] = basename($path, '.json');
        }

        $latestPath = $this->backupDir . '/LATEST';
        if (is_file($latestPath) && in_array(trim((string)@file_get_contents($latestPath)), $removedStamps, true)) {
            $remaining = $this->list();
            $newest = $remaining === [] ? '' : end($remaining)['stamp'];
            $this->write($latestPath, $newest . PHP_EOL);
        }

        return $deleted;
    }

    /** Pulihkan isi arsip berkas ke `$destination` setelah verifikasi hash. */
    public function restoreFiles(string $stamp, string $destination): int
    {
        $manifest = $this->verify($stamp);
        $zipPath = $this->backupDir . '/' . basename((string)$manifest['files']['file']);
        $this->ensureDir($destination);

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Arsip berkas backup tidak dapat dibuka.');
        }

        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string)$zip->getNameIndex($i);
            if ($name === '' || str_contains($name, '..') || str_contains($name, '\\') || str_starts_with($name, '/')) {
                $zip->close();
                throw new RuntimeException('Arsip backup memuat nama berkas tidak aman.');
            }
            $names[] = $name;
        }

        $extracted = 0;
        foreach ($names as $name) {
            if ($zip->extractTo($destination, $name)) {
                $extracted++;
            }
        }
        $zip->close();

        return $extracted;
    }

    private function archiveFiles(string $path, bool $includeProctor): int
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Arsip berkas backup tidak dapat dibuat.');
        }

        $sources = [
            ['storage/uploads', 'storage/uploads'],
        ];
        if ($includeProctor) {
            $sources[] = ['storage/proctor', 'storage/proctor'];
        }

        $count = 0;
        foreach ($sources as [$folder, $prefix]) {
            $source = $this->appDir . '/' . $folder;
            if (!is_dir($source)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $item) {
                $relative = substr($item->getPathname(), strlen($source) + 1);
                $local = $prefix . '/' . str_replace('\\', '/', $relative);
                if ($item->isDir()) {
                    $zip->addEmptyDir($local);
                } elseif ($item->isFile()) {
                    $zip->addFile($item->getPathname(), $local);
                    $count++;
                }
            }
        }
        $zip->close();

        return $count;
    }

    private function manifestPath(string $stamp): string
    {
        if ($stamp === 'latest' || $stamp === '') {
            $pointer = $this->backupDir . '/LATEST';
            $stamp = is_file($pointer) ? trim((string)@file_get_contents($pointer)) : '';
            if ($stamp === '') {
                $manifests = glob($this->backupDir . '/manifest-*.json') ?: [];
                if ($manifests === []) {
                    throw new RuntimeException('Belum ada backup yang dibuat.');
                }
                sort($manifests);
                $stamp = basename(end($manifests), '.json');
            }
        }
        if (!preg_match('/^\d{8}-\d{6}$/', $stamp)) {
            throw new RuntimeException('Stamp backup tidak valid: ' . $stamp);
        }
        return $this->backupDir . '/manifest-' . $stamp . '.json';
    }

    private function writeJson(string $path, array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $this->write($path, $json . PHP_EOL);
    }

    private function write(string $path, string $content): void
    {
        if (@file_put_contents($path, $content, LOCK_EX) === false) {
            throw new RuntimeException('Gagal menulis berkas: ' . basename($path));
        }
    }

    private function ensureDir(string $path): void
    {
        if (!is_dir($path) && !@mkdir($path, 0755, true) && !is_dir($path)) {
            throw new RuntimeException('Direktori backup tidak dapat dibuat: ' . $path);
        }
    }
}
