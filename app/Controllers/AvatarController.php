<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;

final class AvatarController
{
    public function avatar(Request $request, string $filename): never
    {
        $this->serve('avatars', $filename);
    }

    public function branding(Request $request, string $filename): never
    {
        $this->serve('branding', $filename);
    }

    private function serve(string $folder, string $filename): never
    {
        $filename = basename($filename);
        if ($filename === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $filename)) {
            throw new HttpException(404, 'File tidak ditemukan.');
        }

        $baseDir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/storage/uploads/' . $folder;
        $base = realpath($baseDir);
        $path = $base ? realpath($base . DIRECTORY_SEPARATOR . $filename) : false;

        if (!$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new HttpException(404, 'File tidak ditemukan.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime])) {
            throw new HttpException(415, 'Jenis file tidak diizinkan.');
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($path);
        exit;
    }
}
