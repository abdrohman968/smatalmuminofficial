<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Services\AuditService;
use App\Services\GreetingService;

final class AuthController
{
    public function __construct(private PDO $db, private AuditService $audit) {}

    public function showLogin(Request $request): void
    {
        $next = $this->safeNext((string)$request->query('next', ''));

        if (Auth::check()) {
            $this->redirectByRole((string)Auth::role(), $next);
        }

        $error = $_SESSION['login_error'] ?? $request->query('error', '');
        $old = $_SESSION['login_old'] ?? [];
        unset($_SESSION['login_error'], $_SESSION['login_old']);

        Response::view('auth/student-login', [
            'csrf' => Csrf::token(),
            'next' => $next,
            'error' => is_string($error) ? $error : '',
            'old' => is_array($old) ? $old : [],
        ]);
    }

    public function showAdminLogin(Request $request): void
    {
        if (Auth::check() && in_array(Auth::role(), ['admin', 'teacher'], true)) {
            Response::redirect('/admin/dashboard');
        }

        $error = $_SESSION['admin_login_error'] ?? $request->query('error', '');
        $old = $_SESSION['admin_login_old'] ?? [];
        unset($_SESSION['admin_login_error'], $_SESSION['admin_login_old']);

        Response::view('auth/admin-login', [
            'csrf' => Csrf::token(),
            'error' => is_string($error) ? $error : '',
            'old' => is_array($old) ? $old : [],
        ]);
    }

    public function login(Request $request): never
    {
        Csrf::verify($request->csrfToken());

        $next = $this->safeNext((string)$request->input('next', ''));
        $back = '/login' . ($next !== '' ? '?next=' . rawurlencode($next) : '');
        $identifier = trim((string)($request->input('nisn') ?? $request->input('identifier') ?? ''));
        $old = ['nisn' => $identifier];

        // Dua lapis rate limit: per akun (5) dan per IP (50). Satu IP sekolah
        // (NAT) dipakai puluhan siswa, jadi batas per akun mencegah tebak
        // password tanpa mengunci seluruh kelas saat beberapa siswa salah ketik.
        $ipKey = 'login-ip:' . $request->ip();
        $accountKey = 'login-account:' . $request->ip() . ':' . mb_strtolower(mb_substr($identifier, 0, 120));
        $perIp = max(1, (int)($_ENV['LOGIN_MAX_ATTEMPTS_PER_IP'] ?? 50));
        $perAccount = max(1, (int)($_ENV['LOGIN_MAX_ATTEMPTS_PER_ACCOUNT'] ?? 5));

        if (RateLimiter::enabled() && RateLimiter::tooManyAttempts($ipKey, $perIp)) {
            $waitSeconds = RateLimiter::availableIn($ipKey);
            Logger::warning('Login rate limit exceeded (ip)', ['ip' => $request->ip()]);
            $this->failLogin($back, 'login', "Terlalu banyak percobaan masuk dari jaringan ini. Silakan coba lagi dalam {$waitSeconds} detik.", $old);
        }

        if (RateLimiter::enabled() && $identifier !== '' && RateLimiter::tooManyAttempts($accountKey, $perAccount)) {
            $waitSeconds = RateLimiter::availableIn($accountKey);
            Logger::warning('Login rate limit exceeded (account)', ['ip' => $request->ip()]);
            $this->failLogin($back, 'login', "Terlalu banyak percobaan untuk akun ini. Silakan coba lagi dalam {$waitSeconds} detik.", $old);
        }

        if (Settings::bool('maintenance_mode')) {
            $this->failLogin($back, 'login', 'Sistem sedang dalam mode pemeliharaan. Silakan coba beberapa saat lagi.', $old);
        }

        $password = (string)$request->input('password', '');

        if ($identifier === '' || $password === '') {
            $this->failLogin($back, 'login', 'NIS/NISN dan PIN/password wajib diisi.', $old);
        }

        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.full_name, u.role, u.password_hash, u.photo_path, u.bio, u.last_login_at,
                    s.student_number, s.nisn
             FROM users u
             JOIN students s ON s.user_id = u.id
             WHERE (s.student_number = ? OR s.nisn = ?)
               AND u.role = 'student' AND u.is_active = 1
             ORDER BY CASE WHEN s.student_number = ? THEN 0 ELSE 1 END
             LIMIT 1"
        );
        $stmt->execute([$identifier, $identifier, $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            if (RateLimiter::enabled()) {
                RateLimiter::hit($ipKey, 300);
                if ($identifier !== '') {
                    RateLimiter::hit($accountKey, 300);
                }
            }
            Logger::warning('Failed student login attempt', ['identifier' => $identifier, 'ip' => $request->ip()]);
            $this->failLogin($back, 'login', 'NIS/NISN atau PIN/password tidak sesuai. Periksa kembali lalu coba lagi.', $old);
        }

        // Hanya counter akun yang direset. Counter IP sengaja dibiarkan agar
        // penyerang tidak bisa menghapusnya dengan login ke akun miliknya.
        if (RateLimiter::enabled()) {
            RateLimiter::clear($accountKey);
        }
        $this->completeLogin($user);

        Response::redirect($next !== '' ? $next : '/student/dashboard');
    }

    public function adminLogin(Request $request): never
    {
        Csrf::verify($request->csrfToken());

        $username = trim((string)$request->input('username', ''));
        $old = ['username' => $username];

        $ipKey = 'admin-login-ip:' . $request->ip();
        $accountKey = 'admin-login-account:' . $request->ip() . ':' . mb_strtolower(mb_substr($username, 0, 120));
        $perIp = max(1, (int)($_ENV['ADMIN_LOGIN_MAX_ATTEMPTS_PER_IP'] ?? 30));
        $perAccount = max(1, (int)($_ENV['ADMIN_LOGIN_MAX_ATTEMPTS_PER_ACCOUNT'] ?? 5));

        if (RateLimiter::enabled() && RateLimiter::tooManyAttempts($ipKey, $perIp)) {
            $waitSeconds = RateLimiter::availableIn($ipKey);
            Logger::warning('Admin login rate limit exceeded (ip)', ['ip' => $request->ip()]);
            $this->failLogin('/admin/login', 'admin_login', "Terlalu banyak percobaan masuk dari jaringan ini. Silakan coba lagi dalam {$waitSeconds} detik.", $old);
        }

        if (RateLimiter::enabled() && $username !== '' && RateLimiter::tooManyAttempts($accountKey, $perAccount)) {
            $waitSeconds = RateLimiter::availableIn($accountKey);
            Logger::warning('Admin login rate limit exceeded (account)', ['ip' => $request->ip()]);
            $this->failLogin('/admin/login', 'admin_login', "Terlalu banyak percobaan untuk akun ini. Silakan coba lagi dalam {$waitSeconds} detik.", $old);
        }

        $password = (string)$request->input('password', '');

        if ($username === '' || $password === '') {
            $this->failLogin('/admin/login', 'admin_login', 'Username dan password wajib diisi.', $old);
        }

        $stmt = $this->db->prepare(
            "SELECT id, username, full_name, role, password_hash, photo_path, bio, last_login_at
             FROM users
             WHERE username = ? AND role IN ('admin', 'teacher') AND is_active = 1
             LIMIT 1"
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            if (RateLimiter::enabled()) {
                RateLimiter::hit($ipKey, 300);
                if ($username !== '') {
                    RateLimiter::hit($accountKey, 300);
                }
            }
            Logger::warning('Failed admin login attempt', ['username' => $username, 'ip' => $request->ip()]);
            $this->failLogin('/admin/login', 'admin_login', 'Username atau password administrator tidak sesuai.', $old);
        }

        if (RateLimiter::enabled()) {
            RateLimiter::clear($accountKey);
        }
        $this->completeLogin($user);

        Response::redirect('/admin/dashboard');
    }

    public function logout(Request $request): never
    {
        Csrf::verify($request->csrfToken());
        $this->audit->log('logout', 'users', Auth::id(), ['role' => Auth::role()]);
        Auth::logout();
        Response::redirect('/');
    }

    private function completeLogin(array $user): void
    {
        $loginAt = date('Y-m-d H:i:s');
        $this->db->prepare('UPDATE users SET last_login_at = ?, password_recovery = NULL WHERE id = ?')->execute([$loginAt, $user['id']]);
        $user['last_login_at'] = $loginAt;

        Auth::login($user);

        $this->audit->log('login', 'users', (int)$user['id'], ['role' => $user['role'] ?? '']);

        $_SESSION['toast'] = GreetingService::login($user);
    }

    /**
     * Kembalikan pengguna ke formulir masuk dengan pesan yang tampil inline,
     * bukan halaman error mentah. Isian yang aman dipertahankan.
     *
     * @param array<string, string> $old
     */
    private function failLogin(string $path, string $scope, string $message, array $old = []): never
    {
        $_SESSION[$scope . '_error'] = $message;
        $_SESSION[$scope . '_old'] = $old;

        Response::redirect($path, 302);
    }

    private function redirectByRole(string $role, string $next = ''): never
    {
        if ($role === 'student' && $next !== '') {
            Response::redirect($next);
        }

        Response::redirect($role === 'student' ? '/student/dashboard' : '/admin/dashboard');
    }

    /**
     * Hanya izinkan tujuan internal di area siswa, mencegah open redirect.
     */
    private function safeNext(string $next): string
    {
        $next = trim($next);

        if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return '';
        }

        return str_starts_with($next, '/student/') ? $next : '';
    }
}
