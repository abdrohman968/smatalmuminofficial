<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

/**
 * Kamera pengawasan (gaya ANBK/TKA): snapshot berkala dari kamera siswa
 * disimpan untuk direview pengawas lewat menu Monitoring.
 */
final class ProctorShotService
{
    private string $baseDir;

    public function __construct(private PDO $db, ?string $baseDir = null)
    {
        $this->baseDir = $baseDir ?? dirname(__DIR__, 2) . '/storage/proctor';
    }

    /**
     * Simpan satu snapshot. $binary adalah isi gambar (JPEG/PNG/WebP) yang sudah
     * divalidasi pemanggil.
     */
    public function save(int $sessionId, int $studentId, string $binary, string $extension): int
    {
        $owner = $this->db->prepare(
            "SELECT id FROM exam_sessions WHERE id = ? AND student_id = ? AND status = 'in_progress' AND ends_at > UTC_TIMESTAMP()"
        );
        $owner->execute([$sessionId, $studentId]);
        if (!$owner->fetchColumn()) {
            throw new RuntimeException('Sesi ujian tidak aktif.');
        }

        $dir = $this->baseDir . '/' . $sessionId;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Gagal menyiapkan folder kamera.');
        }

        $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
        if (file_put_contents($dir . '/' . $name, $binary) === false) {
            throw new RuntimeException('Gagal menyimpan snapshot.');
        }

        $insert = $this->db->prepare('INSERT INTO proctor_shots (session_id, image_path, taken_at) VALUES (?, ?, UTC_TIMESTAMP())');
        $insert->execute([$sessionId, $sessionId . '/' . $name]);

        return (int)$this->db->lastInsertId();
    }

    /** Daftar snapshot sesi (terbaru dulu), dibatasi jumlah agar modal tetap ringan. */
    public function listForSession(int $sessionId, int $limit = 60): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, image_path, taken_at FROM proctor_shots WHERE session_id = ? ORDER BY taken_at DESC, id DESC LIMIT ' . (int)$limit
        );
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** Path absolut file snapshot; null bila tidak milik sesi tersebut. */
    public function resolvePath(int $sessionId, int $shotId): ?string
    {
        $stmt = $this->db->prepare('SELECT image_path FROM proctor_shots WHERE id = ? AND session_id = ?');
        $stmt->execute([$shotId, $sessionId]);
        $relative = $stmt->fetchColumn();
        if (!is_string($relative) || $relative === '') {
            return null;
        }
        // Cegah path traversal: nama folder/file dihasilkan sistem, bukan user
        $safe = str_replace(['\\', "\0"], '/', $relative);
        if (str_contains($safe, '..')) {
            return null;
        }
        $full = $this->baseDir . '/' . $safe;
        return is_file($full) ? $full : null;
    }

    /** MIME pada stream: WebP tidak boleh dikirim sebagai image/jpeg. */
    public static function contentType(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
