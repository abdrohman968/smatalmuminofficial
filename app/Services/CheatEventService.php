<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Core\HttpException;
use App\Core\RateLimiter;

final class CheatEventService
{
    private const ALLOWED = ['visibility_hidden', 'fullscreen_exit', 'window_blur', 'copy_attempt', 'paste_attempt', 'context_menu', 'connection_lost', 'connection_restored'];
    private const RATE_LIMIT_MAX = 30;
    private const RATE_LIMIT_WINDOW = 60;

    public function __construct(private PDO $db) {}

    public function record(int $sessionId, int $studentId, string $eventType, array $details = []): int
    {
        if (!in_array($eventType, self::ALLOWED, true)) {
            throw new HttpException(422, 'Jenis peristiwa tidak dikenal.');
        }

        $owner = $this->db->prepare(
            "SELECT s.id, e.max_tab_warnings
             FROM exam_sessions s
             JOIN exams e ON e.id = s.exam_id
             WHERE s.id = ? AND s.student_id = ? AND s.status = 'in_progress' AND s.ends_at > UTC_TIMESTAMP()"
        );
        $owner->execute([$sessionId, $studentId]);
        $session = $owner->fetch();
        if (!$session) {
            throw new HttpException(409, 'Sesi ujian tidak aktif.');
        }

        // Maksimal 30 event per menit per sesi. Cek sebelum hit agar event
        // ke-31 tidak ikut tersimpan; hit memakai signature (key, decaySeconds).
        $rateKey = "cheat_event_{$sessionId}";
        if (RateLimiter::enabled()) {
            if (RateLimiter::tooManyAttempts($rateKey, self::RATE_LIMIT_MAX)) {
                throw new HttpException(429, 'Terlalu banyak peristiwa pengawasan. Coba lagi sebentar.');
            }
            RateLimiter::hit($rateKey, self::RATE_LIMIT_WINDOW);
        }

        // Batasi ukuran metadata; jangan menerima data pribadi/isi layar dari browser.
        $safeDetails = [
            'visibility' => isset($details['visibility']) ? mb_substr((string)$details['visibility'], 0, 20) : null,
            'fullscreen' => isset($details['fullscreen']) ? (bool)$details['fullscreen'] : null,
            'client_time' => isset($details['client_time']) ? mb_substr((string)$details['client_time'], 0, 40) : null,
            'offline_seconds' => isset($details['offline_seconds']) ? min(86400, max(0, (int)$details['offline_seconds'])) : null,
        ];

        $insert = $this->db->prepare('INSERT INTO cheat_events (session_id, event_type, occurred_at, details) VALUES (?, ?, UTC_TIMESTAMP(), ?)');
        $insert->execute([$sessionId, $eventType, json_encode($safeDetails, JSON_UNESCAPED_UNICODE)]);

        $count = $this->db->prepare("SELECT COUNT(*) FROM cheat_events WHERE session_id=? AND event_type IN ('visibility_hidden','fullscreen_exit','window_blur')");
        $count->execute([$sessionId]);
        $warnings = (int)$count->fetchColumn();

        $threshold = (int)$session['max_tab_warnings'];

        // Flagged for review if threshold met, but NO auto-disqualification (review by human proctor)
        $update = $this->db->prepare('UPDATE exam_sessions SET warning_count=?, flagged_for_review=?, last_heartbeat_at=UTC_TIMESTAMP() WHERE id=?');
        $update->execute([$warnings, $warnings >= max(1, $threshold) ? 1 : 0, $sessionId]);

        return $warnings;
    }

    public function recordHeartbeat(int $sessionId, int $studentId): void
    {
        $stmt = $this->db->prepare("UPDATE exam_sessions SET last_heartbeat_at = UTC_TIMESTAMP() WHERE id = ? AND student_id = ? AND status = 'in_progress'");
        $stmt->execute([$sessionId, $studentId]);
    }
}
