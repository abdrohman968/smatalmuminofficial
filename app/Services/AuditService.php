<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Core\Auth;
use App\Core\Logger;

final class AuditService
{
    public function __construct(private PDO $db) {}

    public function log(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $details = []
    ): void {
        try {
            $userId = Auth::id();
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $ua = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);

            $stmt = $this->db->prepare("INSERT INTO activity_logs 
                (user_id, action, entity_type, entity_id, ip_address, user_agent, details, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())");

            $safeDetails = Logger::redact($details);

            $stmt->execute([
                $userId,
                $action,
                $entityType,
                $entityId,
                $ip,
                $ua,
                !empty($safeDetails) ? json_encode($safeDetails, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (\Throwable $e) {
            Logger::error('Failed to write activity log', ['error' => $e->getMessage()]);
        }
    }
}

