<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use App\Core\Auth;
use App\Core\Crypto;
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
        $credential = trim((string)($request->input('credential') ?? $request->input('nisn') ?? $request->input('identifier') ?? ''));
        $old = [];

        // Dua lapis rate limit: per akun (5) dan per IP (50). Satu IP sekolah
        // (NAT) dipakai puluhan siswa, jadi batas per akun mencegah tebak
        // password tanpa mengunci seluruh kelas saat beberapa siswa salah ketik.
        $ipKey = 'login-ip:' . $request->ip();
        $accountKey = 'login-account:' . $request->ip() . ':' . mb_strtolower(mb_substr($credential, 0, 120));
        $perIp = max(1, (int)($_ENV['LOGIN_MAX_ATTEMPTS_PER_IP'] ?? 50));
        $perAccount = max(1, (int)($_ENV['LOGIN_MAX_ATTEMPTS_PER_ACCOUNT'] ?? 5));

        if (RateLimiter::enabled() && RateLimiter::tooManyAttempts($ipKey, $perIp)) {
            $waitSeconds = RateLimiter::availableIn($ipKey);
            Logger::warning('Login rate limit exceeded (ip)', ['ip' => $request->ip()]);
            $this->failLogin($back, 'login', "Terlalu banyak percobaan masuk dari jaringan ini. Silakan coba lagi dalam {$waitSeconds} detik.", $old);
        }

        if (RateLimiter::enabled() && $credential !== '' && RateLimiter::tooManyAttempts($accountKey, $perAccount)) {
            $waitSeconds = RateLimiter::availableIn($accountKey);
            Logger::warning('Login rate limit exceeded (account)', ['ip' => $request->ip()]);
            $this->failLogin($back, 'login', "Terlalu banyak percobaan untuk akun ini. Silakan coba lagi dalam {$waitSeconds} detik.", $old);
        }

        if (Settings::bool('maintenance_mode')) {
            $this->failLogin($back, 'login', 'Sistem sedang dalam mode pemeliharaan. Silakan coba beberapa saat lagi.', $old);
        }

        if ($credential === '') {
            $this->failLogin($back, 'login', 'Isi NIS, NISN, PIN, atau password.', $old);
        }

        $user = $this->findStudentByNumber($credential);
        $passwordMatches = [];

        if ($user === null) {
            $passwordMatches = $this->findStudentsByPassword($credential);
        }

        if ($user === null && count($passwordMatches) > 1) {
            $this->recordFailedStudentLogin($ipKey, $accountKey, $request, $back, 'PIN/password ini dipakai lebih dari satu akun. Masuk dengan NIS atau NISN.', $old);
        }

        if ($user === null && count($passwordMatches) === 1) {
            $user = $passwordMatches[0];
        }

        if ($user === null) {
            $this->recordFailedStudentLogin($ipKey, $accountKey, $request, $back, 'NIS, NISN, PIN, atau password tidak sesuai. Periksa kembali lalu coba lagi.', $old);
        }

        // Hanya counter akun yang direset. Counter IP sengaja dibiarkan agar
        // penyerang tidak bisa menghapusnya dengan login ke akun miliknya.
        if (RateLimiter::enabled()) {
            RateLimiter::clear($accountKey);
        }
        $this->completeLogin($user);

        Response::redirect($next !== '' ? $next : '/student/dashboard');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findStudentByNumber(string $number): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.full_name, u.role, u.photo_path, u.bio, u.last_login_at,
                    s.student_number, s.nisn
             FROM users u
             JOIN students s ON s.user_id = u.id
             WHERE (s.student_number = ? OR s.nisn = ?)
               AND u.role = 'student' AND u.is_active = 1
             ORDER BY CASE WHEN s.student_number = ? THEN 0 ELSE 1 END
             LIMIT 1"
        );
        $stmt->execute([$number, $number, $number]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * PIN dan password memakai nilai yang sama. Nilai dibandingkan dengan
     * salinan password awal yang terenkripsi agar satu kolom isian bisa
     * menerima NIS, NISN, PIN, atau password tanpa memindai hash bcrypt.
     *
     * @return list<array<string, mixed>>
     */
    private function findStudentsByPassword(string $credential): array
    {
        $stmt = $this->db->query(
            "SELECT u.id, u.username, u.full_name, u.role, u.photo_path, u.bio, u.last_login_at,
                    u.password_recovery, s.student_number, s.nisn
             FROM users u
             JOIN students s ON s.user_id = u.id
             WHERE u.role = 'student' AND u.is_active = 1 AND u.password_recovery IS NOT NULL"
        );

        $matches = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $plain = Crypto::decrypt((string)$row['password_recovery']);
            unset($row['password_recovery']);
            if ($plain === null || $plain === '') {
                continue;
            }
            if (hash_equals($plain, $credential)) {
                $matches[] = $row;
                if (count($matches) > 1) {
                    break;
                }
            }
        }

        return $matches;
    }

    /**
     * @param array<string, string> $old
     */
    private function recordFailedStudentLogin(string $ipKey, string $accountKey, Request $request, string $back, string $message, array $old): never
    {
        if (RateLimiter::enabled()) {
            RateLimiter::hit($ipKey, 300);
            RateLimiter::hit($accountKey, 300);
        }
        Logger::warning('Failed student login attempt', [
            'ip' => $request->ip(),
        ]);
        $this->failLogin($back, 'login', $message, $old);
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
        $this->db->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')->execute([$loginAt, $user['id']]);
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
