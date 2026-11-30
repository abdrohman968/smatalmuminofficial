<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;

final class MediaService
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    private const MAX_SIZE = 2 * 1024 * 1024; // 2MB

    public function __construct(private ?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? (defined('BASE_PATH') ? BASE_PATH . '/storage/uploads/questions' : dirname(__DIR__, 2) . '/storage/uploads/questions');
    }

    /** Direktori fisik tempat gambar soal disimpan. */
    public function storageDir(): string
    {
        return (string)$this->storageDir;
    }

    /**
     * Store uploaded image file and return relative storage filename (e.g. "q_a1b2c3d4.jpg").
     */
    public function storeQuestionImage(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new HttpException(422, 'Gagal mengunggah gambar.');
        }

        if (($file['size'] ?? 0) > self::MAX_SIZE) {
            throw new HttpException(413, 'Ukuran gambar maksimal 2 MB.');
        }

        if (PHP_SAPI !== 'cli' && !is_uploaded_file((string)$file['tmp_name'])) {
            throw new HttpException(422, 'File tidak valid.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new HttpException(415, 'Format gambar tidak diizinkan. Gunakan JPG, PNG, WEBP, atau GIF.');
        }

        $ext = self::ALLOWED_MIME[$mime];

        // Ensure target directory exists
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }

        // Generate unpredictable UUID-based filename
        $uniqueName = 'q_' . bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = $this->storageDir . DIRECTORY_SEPARATOR . $uniqueName;

        if (PHP_SAPI === 'cli') {
            copy($file['tmp_name'], $targetPath);
        } else {
            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                throw new HttpException(500, 'Gagal memindahkan file yang diunggah.');
            }
        }

        // Kompres otomatis gambar soal menjaga rasio asli
        try {
            \App\Core\ImageCompressor::optimize($targetPath, $targetPath, 1600, 82);
        } catch (\Throwable) {
            // Abaikan jika fallback
        }

        return $uniqueName;
    }

    /**
     * Simpan gambar yang sudah diekstrak dari dokumen Word (bukan upload
     * langsung) dengan validasi MIME dan ukuran yang sama seperti upload.
     */
    public function storeQuestionImageFromPath(string $path): string
    {
        if (!is_file($path)) {
            throw new HttpException(422, 'Gambar soal hasil impor tidak ditemukan.');
        }
        if (filesize($path) > self::MAX_SIZE) {
            throw new HttpException(413, 'Ukuran gambar soal maksimal 2 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path);
        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new HttpException(415, 'Format gambar soal tidak diizinkan.');
        }

        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }

        $uniqueName = 'q_' . bin2hex(random_bytes(16)) . '.' . self::ALLOWED_MIME[$mime];
        if (!copy($path, $this->storageDir . DIRECTORY_SEPARATOR . $uniqueName)) {
            throw new HttpException(500, 'Gagal menyimpan gambar soal hasil impor.');
        }

        return $uniqueName;
    }

    /**
     * Salin gambar soal ke nama baru agar salinan soal tidak berbagi file
     * dengan soal aslinya (menghindari file terhapus saat salah satu dihapus).
     */
    public function copyImage(?string $filename): ?string    {
        if ($filename === null || trim($filename) === '') {
            return null;
        }

        $source = $this->storageDir . DIRECTORY_SEPARATOR . basename($filename);
        if (!is_file($source)) {
            return null;
        }

        $ext = strtolower((string)pathinfo($source, PATHINFO_EXTENSION));
        // ALLOWED_MIME memetakan MIME => ekstensi, jadi whitelist ekstensi
        // harus diambil dari nilai, bukan kunci array.
        if (!in_array($ext, array_values(self::ALLOWED_MIME), true)) {
            return null;
        }

        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }

        $uniqueName = 'q_' . bin2hex(random_bytes(16)) . '.' . $ext;
        if (!copy($source, $this->storageDir . DIRECTORY_SEPARATOR . $uniqueName)) {
            return null;
        }

        return $uniqueName;
    }

    /**
     * Delete stored question image if exists.
     */
    public function deleteImage(?string $filename): bool
    {
        if ($filename === null || trim($filename) === '') {
            return false;
        }

        $filename = basename($filename);
        $targetPath = $this->storageDir . DIRECTORY_SEPARATOR . $filename;

        if (file_exists($targetPath) && is_file($targetPath)) {
            return unlink($targetPath);
        }

        return false;
    }
}

