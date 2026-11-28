<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;

/**
 * Penyimpanan dokumen pendaftaran PPDB (KK, akta, ijazah/SKL, foto).
 * Mendukung JPG/PNG/WEBP/PDF, maksimal 2 MB per berkas, disimpan di
 * storage/uploads/ppdb dengan nama acak.
 */
final class PpdbDocService
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const MAX_SIZE = 2 * 1024 * 1024; // 2MB

    public function __construct(private ?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? (defined('BASE_PATH') ? BASE_PATH . '/storage/uploads/ppdb' : dirname(__DIR__, 2) . '/storage/uploads/ppdb');
    }

    /** Simpan dokumen; kembalikan nama file relatif atau null bila kosong. */
    public function store(array $file): ?string
    {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new HttpException(422, 'Gagal mengunggah dokumen.');
        }

        if (($file['size'] ?? 0) > self::MAX_SIZE) {
            throw new HttpException(413, 'Ukuran dokumen maksimal 2 MB.');
        }

        if (($file['size'] ?? 0) <= 0) {
            throw new HttpException(422, 'Dokumen kosong tidak dapat diunggah.');
        }

        if (PHP_SAPI !== 'cli' && !is_uploaded_file((string)$file['tmp_name'])) {
            throw new HttpException(422, 'File tidak valid.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new HttpException(415, 'Format dokumen tidak diizinkan. Gunakan JPG, PNG, WEBP, atau PDF.');
        }

        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }

        $uniqueName = 'p_' . bin2hex(random_bytes(16)) . '.' . self::ALLOWED_MIME[$mime];
        $targetPath = $this->storageDir . DIRECTORY_SEPARATOR . $uniqueName;

        if (PHP_SAPI === 'cli') {
            copy($file['tmp_name'], $targetPath);
        } else {
            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                throw new HttpException(500, 'Gagal memindahkan file yang diunggah.');
            }
        }

        return $uniqueName;
    }

    public function delete(?string $filename): bool
    {
        if ($filename === null || trim($filename) === '') {
            return false;
        }

        $filename = basename($filename);
        $targetPath = $this->storageDir . DIRECTORY_SEPARATOR . $filename;

        if (is_file($targetPath)) {
            return unlink($targetPath);
        }

        return false;
    }

    public function path(string $filename): string
    {
        return $this->storageDir . DIRECTORY_SEPARATOR . basename($filename);
    }

    public function dir(): string
    {
        return $this->storageDir;
    }
}
