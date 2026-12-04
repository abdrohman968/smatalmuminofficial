<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;

/**
 * Penyimpanan media konten publik di public/uploads/media.
 *
 * Path yang disimpan di database berupa path publik tanpa domain, misalnya
 * "uploads/media/umum/20261115-ab12cd.jpg". Ini membuat aplikasi tetap
 * berjalan di virtual host maupun subdirektori Laragon.
 */
final class ContentMediaService
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    private const MAX_BYTES = 5 * 1024 * 1024;

    private string $publicDir;

    public function __construct(?string $publicDir = null)
    {
        $this->publicDir = rtrim($publicDir ?? (defined('BASE_PATH') ? BASE_PATH . '/public' : dirname(__DIR__, 2) . '/public'), '/\\');
    }

    /**
     * @return array{path:string,url:string,filename:string,mime:string,width:int,height:int,bytes:int}
     */
    public function store(array $file, string $folder = 'umum', ?string $alt = null): array
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran gambar melebihi batas unggah server.',
                UPLOAD_ERR_NO_FILE => 'Pilih gambar yang akan diunggah.',
                default => 'Gagal mengunggah gambar. Coba lagi.',
            };
            throw new HttpException(422, $message);
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0) {
            throw new HttpException(422, 'Berkas gambar kosong.');
        }
        if ($size > self::MAX_BYTES) {
            throw new HttpException(413, 'Ukuran gambar maksimal 5 MB.');
        }

        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            throw new HttpException(422, 'Berkas unggahan tidak valid.');
        }

        if (!class_exists(\finfo::class)) {
            throw new HttpException(422, 'Deteksi jenis berkas tidak tersedia pada server.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!is_string($mime) || $mime === '') {
            throw new HttpException(422, 'Jenis berkas tidak dapat ditentukan.');
        }

        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new HttpException(422, 'Format gambar harus JPG, PNG, WEBP, atau GIF.');
        }

        $info = @getimagesize($tmp);
        if ($info === false) {
            throw new HttpException(422, 'Berkas yang diunggah bukan gambar yang valid.');
        }

        [$width, $height] = [(int)$info[0], (int)$info[1]];
        if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000) {
            throw new HttpException(422, 'Dimensi gambar tidak didukung.');
        }

        $folder = $this->normalizeFolder($folder);
        $targetDir = $this->publicDir . '/uploads/media/' . $folder;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new HttpException(500, 'Direktori media tidak dapat dibuat.');
        }

        $this->protectDirectory($this->publicDir . '/uploads');

        $extension = self::ALLOWED_MIME[$mime];
        $base = date('Ymd') . '-' . bin2hex(random_bytes(6));
        $filename = $base . '.' . $extension;
        $target = $targetDir . '/' . $filename;

        $moved = is_uploaded_file($tmp)
            ? move_uploaded_file($tmp, $target)
            : rename($tmp, $target);

        if (!$moved) {
            throw new HttpException(500, 'Gagal menyimpan gambar ke direktori media.');
        }

        // Kompres otomatis menjaga rasio asli (preserve aspect ratio)
        try {
            $opt = \App\Core\ImageCompressor::optimize($target, $target, 1920, 82);
            $width = $opt['width'];
            $height = $opt['height'];
            $size = $opt['bytes'];
        } catch (\Throwable) {
            // Jika GD gagal pada berkas tertentu, tetap gunakan ukuran asli
            $size = (int)filesize($target);
        }

        @chmod($target, 0644);

        $relative = 'uploads/media/' . $folder . '/' . $filename;

        return [
            'path' => $relative,
            'url' => '/' . $relative,
            'filename' => $filename,
            'mime' => $mime,
            'width' => $width,
            'height' => $height,
            'bytes' => $size,
        ];
    }

    public function delete(?string $path): bool
    {
        $path = trim((string)$path);
        if ($path === '') {
            return false;
        }

        $relative = ltrim(str_replace('\\', '/', $path), '/');
        if (!str_starts_with($relative, 'uploads/media/')) {
            return false;
        }

        if (str_contains($relative, '..')) {
            return false;
        }

        $file = $this->publicDir . '/' . $relative;
        $real = realpath($file);
        $base = realpath($this->publicDir . '/uploads');

        if ($real === false || $base === false || !str_starts_with($real, $base)) {
            return false;
        }

        return is_file($real) ? @unlink($real) : false;
    }

    public function protectDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $htaccess = $directory . '/.htaccess';
        if (is_dir($directory) && !is_file($htaccess)) {
            $rules = <<<'HTACCESS'
# Media publik tidak boleh mengeksekusi skrip.
<FilesMatch "\.(php|phtml|phar|cgi|pl|py|sh|asp|aspx|jsp)$">
    Require all denied
</FilesMatch>
Options -Indexes
HTACCESS;
            @file_put_contents($htaccess, $rules);
        }
    }

    public function normalizeFolder(string $folder): string
    {
        $folder = strtolower(trim($folder));
        $folder = preg_replace('/[^a-z0-9_-]+/', '-', $folder) ?? '';
        $folder = trim($folder, '-_');

        return $folder !== '' ? mb_substr($folder, 0, 80) : 'umum';
    }
}
