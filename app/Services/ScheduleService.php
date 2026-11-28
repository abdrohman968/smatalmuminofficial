<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use PDO;

/**
 * Pekerjaan terjadwal ringan (dipanggil `php bin/console schedule` via cron):
 *
 * 1. Auto-finish sesi ujian yang waktunya sudah lewat (lazy expiry menunggu
 *    seseorang membuka sesi — scheduler menutup celah itu).
 * 2. Purge snapshot kamera proctor yang melewati masa retensi
 *    (PROCTOR_RETENTION_DAYS, default 30 hari): baris DB + file fisik + folder
 *    sesi yang kosong.
 * 3. Pembersihan file counter rate-limiter yang sudah lebih dari sehari.
 * 4. Purge jejak audit activity_logs lebih tua dari AUDIT_RETENTION_DAYS
 *    (default 365 hari) — dibatasi 500 baris per jalan.
 *
 * Setiap tugas aman dijalankan berkali-kali (idempoten) dan kegagalan satu
 * item tidak menghentikan batch.
 */
final class ScheduleService
{
    public function __construct(private PDO $db, ?string $proctorDir = null)
    {
        $this->proctorDir = $proctorDir ?? (defined('BASE_PATH') ? BASE_PATH . '/storage/proctor' : dirname(__DIR__, 2) . '/storage/proctor');
    }

    private string $proctorDir;

    /** @return array{expired_sessions:int, proctor_purged:int, rate_limit_files_purged:int, audit_purged:int} */
    public function run(): array
    {
        $expired = $this->expireDueSessions();
        $proctor = $this->purgeProctorShots();
        $rateLimit = $this->purgeRateLimitFiles();
        $audit = $this->purgeAuditLogs();

        $result = [
            'expired_sessions' => $expired,
            'proctor_purged' => $proctor,
            'rate_limit_files_purged' => $rateLimit,
            'audit_purged' => $audit,
        ];

        $this->writeHeartbeat($result);

        Logger::info('schedule.run', $result);

        return $result;
    }

    private function expireDueSessions(): int
    {
        return (new \App\Services\ExamService(
            $this->db,
            new \App\Services\TokenService($this->db)
        ))->expireDueSessions();
    }

    private function purgeProctorShots(): int
    {
        $retentionDays = max(1, (int)($_ENV['PROCTOR_RETENTION_DAYS'] ?? 30));
        $cutoff = gmdate('Y-m-d H:i:s', time() - $retentionDays * 86400);

        $stmt = $this->db->prepare(
            'SELECT id, image_path FROM proctor_shots WHERE taken_at < ? LIMIT 500'
        );
        $stmt->execute([$cutoff]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $purged = 0;
        $delete = $this->db->prepare('DELETE FROM proctor_shots WHERE id = ?');
        foreach ($rows as $row) {
            $path = $this->proctorDir . '/' . str_replace('\\', '/', (string)$row['image_path']);
            if (!str_contains($path, '..') && is_file($path)) {
                @unlink($path);
            }
            $delete->execute([(int)$row['id']]);
            $purged++;
        }

        // Folder sesi yang kosong dibuang agar storage tidak menumpuk.
        foreach (glob($this->proctorDir . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $remaining = glob($dir . '/*');
            if ($remaining === [] || $remaining === false) {
                @rmdir($dir);
            }
        }

        return $purged;
    }

    private function purgeRateLimitFiles(): int
    {
        $dir = defined('BASE_PATH') ? BASE_PATH . '/storage/logs/rate_limits' : dirname(__DIR__, 2) . '/storage/logs/rate_limits';
        if (!is_dir($dir)) {
            return 0;
        }

        $purged = 0;
        $cutoff = time() - 86400; // counter lebih dari sehari tidak dipakai lagi
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            if (@filemtime($file) !== false && filemtime($file) < $cutoff && @unlink($file)) {
                $purged++;
            }
        }

        return $purged;
    }

    /**
     * Purge jejak audit lebih tua dari AUDIT_RETENTION_DAYS (default 365
     * hari). LIMIT 500 per jalan; jalankan cron beberapa kali untuk backlog
     * besar. Penampil Log Aktivitas tetap hanya-baca untuk admin.
     */
    private function purgeAuditLogs(): int
    {
        $retentionDays = max(1, (int)($_ENV['AUDIT_RETENTION_DAYS'] ?? 365));
        $cutoff = gmdate('Y-m-d H:i:s', time() - $retentionDays * 86400);

        $stmt = $this->db->prepare('DELETE FROM activity_logs WHERE created_at < ? LIMIT 500');
        $purged = 0;
        while (true) {
            $stmt->execute([$cutoff]);
            $affected = $stmt->rowCount();
            $purged += $affected;
            if ($affected < 500) {
                break;
            }
        }

        return $purged;
    }
    private function writeHeartbeat(array $result): void
    {
        $dir = defined('BASE_PATH') ? BASE_PATH . '/storage/logs' : dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents(
            $dir . '/schedule.last',
            json_encode(['ran_at' => time(), 'result' => $result], JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }
}
