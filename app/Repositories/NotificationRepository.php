<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class NotificationRepository
{
    public function __construct(private PDO $db) {}

    public function create(int $userId, string $category, string $title, string $message, ?string $link = null): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO user_notifications (user_id, category, title, message, link)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            mb_substr($category, 0, 40),
            mb_substr($title, 0, 160),
            mb_substr($message, 0, 500),
            $link !== null && $link !== '' ? mb_substr($link, 0, 255) : null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> */
    public function forUser(int $userId, int $limit = 50): array
    {
        $limit = max(1, min($limit, 100));
        $stmt = $this->db->prepare(
            "SELECT id, category, title, message, link, read_at, created_at
             FROM user_notifications
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT {$limit}"
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM user_notifications WHERE user_id = ? AND read_at IS NULL'
        );
        $stmt->execute([$userId]);

        return (int)$stmt->fetchColumn();
    }

    public function markAllRead(int $userId): int
    {
        $stmt = $this->db->prepare(
            'UPDATE user_notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL'
        );
        $stmt->execute([$userId]);

        return $stmt->rowCount();
    }

    public function markRead(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE user_notifications SET read_at = NOW() WHERE id = ? AND user_id = ? AND read_at IS NULL'
        );
        $stmt->execute([$id, $userId]);

        return $stmt->rowCount() > 0;
    }
}