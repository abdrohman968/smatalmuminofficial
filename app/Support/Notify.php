<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Database;
use App\Repositories\NotificationRepository;

/**
 * Helper notifikasi. Pembuatan/pembacaan notifikasi tidak boleh menggagalkan
 * alur utama (mis. verifikasi setoran), sehingga kegagalan ditelan diam-diam.
 */
final class Notify
{
    public static function push(int $userId, string $category, string $title, string $message, ?string $link = null): void
    {
        if ($userId <= 0) {
            return;
        }
        try {
            (new NotificationRepository(Database::connection()))->create($userId, $category, $title, $message, $link);
        } catch (\Throwable) {
            // abaikan: notifikasi bersifat pelengkap
        }
    }

    public static function unreadCount(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        try {
            return (new NotificationRepository(Database::connection()))->unreadCount($userId);
        } catch (\Throwable) {
            return 0;
        }
    }
}