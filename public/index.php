<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use App\Core\Router;
use App\Core\Request;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Logger;

if (is_file(BASE_PATH . '/.env')) {
    Dotenv::createImmutable(BASE_PATH)->safeLoad();
}

$config = require BASE_PATH . '/config/app.php';
date_default_timezone_set($config['timezone'] ?? 'Asia/Jakarta');

// Base-path awareness: when the app is served from a subdirectory
// (e.g. http://localhost/ujiantadz.v2), rewrite root-relative URLs in the
// rendered HTML so links, forms and inline JS resolve correctly. Under a
// virtual host the base is empty and no buffer is registered.
$appBasePath = \App\Core\Url::base();
if ($appBasePath !== '') {
    ob_start(static function (string $buffer) use ($appBasePath): string {
        if ($buffer === '') {
            return $buffer;
        }

        foreach (headers_list() as $header) {
            if (stripos($header, 'content-type:') === 0 && stripos($header, 'text/html') === false) {
                return $buffer;
            }
        }

        $buffer = preg_replace('#\b(href|action|src)="/(?!/)#i', '$1="' . $appBasePath . '/', $buffer) ?? $buffer;
        $buffer = preg_replace('#(fetch\(\s*[`\'"])/(?!/)#i', '$1' . $appBasePath . '/', $buffer) ?? $buffer;
        $buffer = preg_replace('#(location(?:\.href)?\s*=\s*[`\'"])/(?!/)#i', '$1' . $appBasePath . '/', $buffer) ?? $buffer;
        $buffer = str_replace('</head>', '<script>window.__APP_BASE=' . json_encode($appBasePath, JSON_UNESCAPED_SLASHES) . ';</script></head>', $buffer);

        return $buffer;
    });
}

// Session Hardening
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_ENV['SESSION_SECURE'] ?? 'false') === 'true');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

// Selaraskan umur file sesi PHP dengan SESSION_LIFETIME aplikasi. Default
// hosting sering 1440 detik (24 menit), sehingga siswa bisa ter-logout di
// tengah ujian meski sesi aplikasi masih berlaku. Buffer 30 menit dipakai
// agar file sesi tidak dihapus sebelum batas idle aplikasi tercapai.
$sessionLifetime = (int)($_ENV['SESSION_LIFETIME'] ?? 7200);
if ($sessionLifetime <= 0) {
    $sessionLifetime = 7200;
}
ini_set('session.gc_maxlifetime', (string)($sessionLifetime + 1800));

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $isSecure,
    'httponly' => true,
    'samesite' => 'Strict',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Izinkan prefetch/prerender Speculation Rules dan bfcache tanpa membuka data
// ke cache bersama: respons tetap private dan wajib revalidasi (no-cache).
// Tanpa ini PHP mengirim "no-store" sehingga prefetch/prerender selalu gagal.
header('Cache-Control: no-cache, private');
header_remove('Pragma');
header_remove('Expires');

// Security Headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
// Sembunyikan versi PHP agar tidak membocorkan detail lingkungan server.
header_remove('X-Powered-By');
// camera=(self): proctoring CBT mengambil snapshot via getUserMedia di halaman
// ujian (same-origin), bukan diblokir total seperti sebelumnya.
header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');

// Strict-Transport-Security hanya saat benar-benar melayani HTTPS.
if ($isSecure) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Opsional: paksa semua trafik ke HTTPS (APP_FORCE_HTTPS=true) — redirect 301
// untuk request biasa saat masih HTTP. Aman untuk hosting dengan HTTPS aktif.
$forceHttps = (($_ENV['APP_FORCE_HTTPS'] ?? 'false') === 'true');
if ($forceHttps && !$isSecure && PHP_SAPI !== 'cli' && !empty($_SERVER['HTTP_HOST'])
    && strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && !str_starts_with((string)($_SERVER['REQUEST_URI'] ?? '/'), '/health')) {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

/**
 * CSP dasar. Script inline memakai nonce; inline event handler masih diizinkan
 * lewat script-src-attr sampai refactor handler selesai. Eksternal yang
 * diizinkan: Google Fonts dan Cloudflare Turnstile (captcha opsional). Gambar
 * dibolehkan dari https: agar konten lama dengan gambar eksternal tetap tampil;
 * object-src diblokir total.
 */
$cspNonce = \App\Core\Csp::nonce();
header("Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' 'nonce-{$cspNonce}' https://challenges.cloudflare.com; "
    . "script-src-attr 'unsafe-inline'; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "font-src 'self' data: https://fonts.gstatic.com; "
    . "img-src 'self' data: blob: https:; "
    . "connect-src 'self'; "
    . "frame-src https://challenges.cloudflare.com; "
    . "object-src 'none'; "
    . "base-uri 'self'; "
    . "form-action 'self'; "
    . "frame-ancestors 'self'");

$request = new Request();
$router = new Router();
require BASE_PATH . '/routes/web.php';

/**
 * Tampilkan halaman kesalahan dengan identitas sekolah.
 * Fallback minimal dipakai bila view gagal dimuat.
 */
$renderErrorPage = static function (int $status, string $message = ''): void {
    try {
        Response::view('errors/http', [
            'status' => $status,
            'message' => $message,
        ]);
        return;
    } catch (\Throwable) {
        // Lanjut ke fallback di bawah.
    }

    $label = match ($status) {
        401 => 'Akses dibatasi',
        403 => 'Akses ditolak',
        404 => 'Halaman tidak ditemukan',
        419 => 'Sesi kedaluwarsa',
        429 => 'Terlalu banyak permintaan',
        500 => 'Terjadi kesalahan server',
        503 => 'Mode pemeliharaan',
        default => 'Kesalahan ' . $status,
    };

    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</title></head><body>'
        . '<h1>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</h1>'
        . '<p>' . htmlspecialchars($message !== '' ? $message : 'Permintaan tidak dapat diproses.', ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p><a href="/">Kembali ke beranda</a></p></body></html>';
};

try {
    // Mode pemeliharaan menutup SEMUA rute non-admin (kini berlaku global,
    // tidak hanya login siswa). Panel admin, health endpoint, dan halaman
    // error tetap tersedia; bila DB gagal dibaca, fail-open agar situs
    // tidak mati total karena pengaturan.
    try {
        $maintenance = \App\Core\Settings::bool('maintenance_mode');
    } catch (\Throwable) {
        $maintenance = false;
    }
    if ($maintenance && !str_starts_with($request->path(), '/admin')
        && $request->path() !== '/health' && $request->path() !== '/api/health') {
        throw new HttpException(503, 'Sistem sedang dalam mode pemeliharaan. Silakan coba beberapa saat lagi.');
    }

    $router->dispatch($request);
} catch (HttpException $e) {
    $isApi = str_starts_with($request->path(), '/api/') || str_contains((string)($request->header('Accept') ?? ''), 'application/json');
    if ($isApi) {
        Response::json(['ok' => false, 'message' => $e->getMessage()], $e->statusCode);
    }

    // Alamat lama yang sudah dipindahkan (misalnya /ppdb ke /spmb).
    if ($e->statusCode === 404) {
        try {
            $lookup = \App\Core\Database::connection()->prepare(
                'SELECT to_path, status_code FROM redirects WHERE from_path = ? LIMIT 1'
            );
            $lookup->execute([$request->path()]);
            $redirect = $lookup->fetch(\PDO::FETCH_ASSOC);

            if (is_array($redirect) && trim((string)$redirect['to_path']) !== '') {
                $status = (int)$redirect['status_code'];
                if (!in_array($status, [301, 302, 307, 308], true)) {
                    $status = 301;
                }
                Response::redirect((string)$redirect['to_path'], $status);
            }
        } catch (\Throwable) {
            // Tabel redirect belum tersedia; lanjutkan ke halaman 404.
        }
    }

    http_response_code($e->statusCode);

    $detail = in_array($e->statusCode, [401, 403, 404, 422, 423, 429, 503], true)
        ? $e->getMessage()
        : '';

    $renderErrorPage($e->statusCode, $detail);
} catch (Throwable $e) {
    Logger::error('Unhandled server exception', ['exception' => $e]);

    $isApi = str_starts_with($request->path(), '/api/') || str_contains((string)($request->header('Accept') ?? ''), 'application/json');
    if ($isApi) {
        Response::json(['ok' => false, 'message' => 'Terjadi kesalahan internal pada server.'], 500);
    }

    http_response_code(500);
    if (!empty($config['debug'])) {
        echo '<!doctype html><html><body style="font-family:monospace;padding:20px;background:#fef2f2;color:#991b1b;">';
        echo '<h2>Unhandled Exception (Debug Mode)</h2>';
        echo '<pre>' . htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') . '</pre>';
        echo '</body></html>';
    } else {
        $renderErrorPage(500);
    }
}
