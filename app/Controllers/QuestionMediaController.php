<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;

final class QuestionMediaController
{
    public function __construct(private PDO $db) {}

    /**
     * Signature harus (Request, string): Router::invokeHandler selalu meneruskan
     * objek Request sebagai argumen pertama sebelum parameter route.
     */
    public function show(Request $request, string $filename): never
    {
        $user = Auth::requireLogin();
        $filename = basename($filename);

        // Strict filename check: only letters, digits, dots, hyphens, and underscores
        if ($filename === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $filename)) {
            throw new HttpException(404, 'File tidak ditemukan.');
        }

        // Student authorization check: student must be actively in an in-progress session containing this exact image
        if ($user['role'] === 'student') {
            $stmt = $this->db->prepare(
                "SELECT 1
                 FROM exam_sessions s
                 JOIN students st ON st.id = s.student_id
                 JOIN exam_session_questions sq ON sq.session_id = s.id
                 WHERE st.user_id = ?
                   AND s.status = 'in_progress'
                   AND s.ends_at > UTC_TIMESTAMP()
                   AND sq.image_path_snapshot = ?
                 LIMIT 1"
            );
            $stmt->execute([$user['id'], $filename]);
            if (!$stmt->fetchColumn()) {
                throw new HttpException(403, 'Akses gambar soal ditolak.');
            }
        } elseif (!in_array($user['role'], ['admin', 'teacher'], true)) {
            throw new HttpException(403, 'Akses ditolak.');
        }

        $baseDir = defined('BASE_PATH') ? BASE_PATH . '/storage/uploads/questions' : dirname(__DIR__, 2) . '/storage/uploads/questions';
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
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
