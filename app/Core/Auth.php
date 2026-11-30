<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function requireLogin(): array
    {
        self::checkSessionTimeout();
        $user = self::user();
        if (!$user) {
            throw new HttpException(401, 'Silakan login terlebih dahulu.');
        }

        if (($user['role'] ?? '') === 'student' && isset($user['id'])) {
            $stmt = Database::connection()->prepare('SELECT last_login_at FROM users WHERE id = ?');
            $stmt->execute([(int)$user['id']]);
            $current = $stmt->fetchColumn();
            $marker = $user['login_marker'] ?? null;

            if ($marker === null) {
                $_SESSION['user']['login_marker'] = ($current === false || $current === null) ? null : (string)$current;
            } elseif ($current === false || $current === null || !hash_equals((string)$marker, (string)$current)) {
                self::logout();
                throw new HttpException(401, 'Sesi login diakhiri pengawas. Silakan masuk kembali untuk melanjutkan ujian.');
            }
        }

        return self::user();
    }

    public static function requireRole(string ...$roles): array
    {
        $user = self::requireLogin();
        if (!in_array($user['role'] ?? '', $roles, true)) {
            Logger::warning('Unauthorized role access attempt', [
                'user_id' => $user['id'],
                'role' => $user['role'],
                'required' => $roles,
            ]);
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }
        return $user;
    }

    public static function login(array $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'username' => $user['username'] ?? '',
            'name' => $user['full_name'] ?? '',
            'role' => $user['role'] ?? '',
            'photo_path' => $user['photo_path'] ?? null,
            'bio' => $user['bio'] ?? null,
            'login_marker' => $user['last_login_at'] ?? null,
        ];
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        $_SESSION['last_activity'] = time();

        Logger::info('User authenticated successfully', [
            'user_id' => $user['id'],
            'role' => $user['role'] ?? '',
        ]);
    }

    /**
     * Sesi diakhiri otomatis setelah idle. Durasi default diambil dari
     * SESSION_LIFETIME (.env, detik; default 7200) sehingga pengaturan itu
     * kini benar-benar berlaku, bukan lagi hardcoded.
     */
    public static function checkSessionTimeout(?int $maxIdleSeconds = null): void
    {
        $maxIdleSeconds ??= (int)($_ENV['SESSION_LIFETIME'] ?? 7200);
        if ($maxIdleSeconds <= 0) {
            $maxIdleSeconds = 7200;
        }

        if (isset($_SESSION['user'])) {
            $now = time();
            if (isset($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity'] > $maxIdleSeconds)) {
                $userId = self::id();
                self::logout();
                Logger::info('User session expired due to inactivity', ['user_id' => $userId]);
                throw new HttpException(401, 'Sesi Anda telah kedaluwarsa karena tidak ada aktivitas. Silakan masuk kembali.');
            }
            $_SESSION['last_activity'] = $now;
        }
    }

    public static function logout(): void
    {
        $userId = self::id();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        if ($userId) {
            Logger::info('User logged out', ['user_id' => $userId]);
        }
    }
}
