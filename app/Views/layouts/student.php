<?php
/**
 * Shared student shell - portal peserta CBT.
 *
 * @var string $title
 * @var string $activeMenu
 * @var string $content
 * @var string|null $csrf
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Settings;

$user = Auth::user() ?? [];
$settings = Settings::all();
$palette = Settings::palette();
$appName = htmlspecialchars((string)($settings['app_name'] ?? 'CBT Sekolah'), ENT_QUOTES, 'UTF-8');
$userName = htmlspecialchars((string)($user['name'] ?? 'Siswa'), ENT_QUOTES, 'UTF-8');
$csrfToken = $csrf ?? Csrf::token();
$activeMenu = $activeMenu ?? 'home';

/* Judul tab browser: nama menu aktif | nama aplikasi. */
$pageTitleMap = [
    'home' => 'Beranda',
    'exams' => 'Daftar Ujian',
    'history' => 'Riwayat Ujian',
    'tasmi' => "Tasmi' Saya",
    'notifications' => 'Notifikasi',
    'account' => 'Akun Saya',
];
$pageTitle = trim((string)($title ?? '')) !== ''
    ? (string)$title
    : ($pageTitleMap[$activeMenu] ?? 'Portal Siswa');
$successMsg = $_SESSION['flash_success'] ?? $_GET['success'] ?? null;
$errorMsg = $_SESSION['flash_error'] ?? $_GET['error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
$toasts = [];
if (!empty($_SESSION['toast']) && is_array($_SESSION['toast'])) {
    $toasts[] = $_SESSION['toast'];
    unset($_SESSION['toast']);
}
if ($successMsg !== null && trim((string)$successMsg) !== '') {
    $toasts[] = ['variant' => 'success', 'message' => (string)$successMsg, 'timeout' => 5000];
}
if ($errorMsg !== null && trim((string)$errorMsg) !== '') {
    $toasts[] = ['variant' => 'danger', 'message' => (string)$errorMsg, 'timeout' => 8000];
}
$logoPath = trim((string)($settings['logo_path'] ?? ''));
$faviconPath = trim((string)($settings['favicon_path'] ?? '')) ?: '/assets/favicon.svg';
$examMode = !empty($examMode);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="<?= $palette['700'] ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= $appName ?>">
    <meta name="description" content="Portal CBT SMA Terpadu Al-Mu'min">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="<?= htmlspecialchars($faviconPath, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="/assets/images/icon-192.png">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | <?= $appName ?></title>
    <style>
        /* Warna latar dan opsi transisi halaman ditulis sebelum CSS utama agar
           sudah berlaku pada byte pertama: navigasi tidak pernah menampilkan
           kedip putih, dan transisi lintas dokumen tidak terlewat saat CSS
           masih diunduh. */
        html { background: #f6f8f9; }
        @view-transition { navigation: auto; }
    </style>
    <script type="speculationrules" nonce="<?= \App\Core\Csp::nonce() ?>">
    {
        "prerender": [{
            "where": {
                "and": [
                    { "href_matches": "/*" },
                    { "not": { "href_matches": ["/logout*", "/*/template*", "/*/ekspor*", "/*/export*", "/*/download*", "/*/cetak*", "/*/print*", "/student/exam/*", "/student/notifikasi*"] } },
                    { "not": { "selector_matches": "[download], [data-no-prefetch], [data-no-prerender]" } }
                ]
            },
            "eagerness": "moderate"
        }]
    }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css?v=20261212k">
    <style>
        :root {
            --brand-900: <?= $palette['900'] ?>;
            --brand-800: <?= $palette['800'] ?>;
            --brand-700: <?= $palette['700'] ?>;
            --brand-500: <?= $palette['500'] ?>;
            --brand-100: <?= $palette['100'] ?>;
            --brand-50: <?= $palette['50'] ?>;
        }
        .exam-locked-blur { filter: blur(8px); pointer-events: none; user-select: none; }
        .student-wallet-shell { display: block; min-height: 100vh; min-height: 100dvh; padding-bottom: calc(84px + env(safe-area-inset-bottom, 0px)); background: linear-gradient(180deg, var(--brand-50) 0%, #f8fafc 220px); }
        .student-wallet-shell .app-main { margin-left: 0 !important; width: 100% !important; max-width: 100% !important; }
        .student-wallet-shell .topbar { background: linear-gradient(135deg, var(--brand-900), var(--brand-700)); color: #fff; border-bottom: none; }
        .student-wallet-shell .topbar .date-chip { background: rgba(255,255,255,0.16); color: #fff; border-color: rgba(255,255,255,0.22); }
        .student-wallet-shell .topbar .icon-btn { color: #fff; background: rgba(255,255,255,0.14); border-color: rgba(255,255,255,0.2); }
        .student-wallet-shell .account-meta span { color: rgba(255,255,255,0.78); }
        .student-wallet-shell .account-meta strong { color: #fff; }
        .student-bottom-nav {
            position: fixed; left: 50%; bottom: calc(12px + env(safe-area-inset-bottom, 0px)); transform: translateX(-50%);
            view-transition-name: app-bottom-nav;
            width: min(560px, calc(100% - 24px));
            background: rgba(255,255,255,0.96); backdrop-filter: blur(12px);
            border: 1px solid rgba(15,23,42,0.08); border-radius: 20px;
            box-shadow: 0 12px 32px rgba(15,23,42,0.14);
            display: grid; grid-template-columns: repeat(5, 1fr); gap: 4px;
            padding: 8px; z-index: 90;
        }
        .student-bottom-item {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 4px; padding: 8px 4px; border-radius: 14px; text-decoration: none;
            font-size: 11.5px; font-weight: 700; color: #64748b; border: none; background: transparent; cursor: pointer;
            transition: all .18s ease;
        }
        .student-bottom-item svg { width: 24px; height: 24px; padding: 5px; box-sizing: content-box; border-radius: 11px; background: rgba(47,138,99,.10); color: var(--brand-700); stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .student-bottom-item.active svg { background: rgba(255,255,255,.18); color: #fff; }
        .student-bottom-item.active { background: linear-gradient(135deg, var(--brand-700), var(--brand-500)); color: #fff; box-shadow: 0 6px 16px rgba(15,23,42,0.16); }
        .student-bottom-item.is-profile { color: #0f172a; }
        .student-bottom-item.is-profile.active { color: #ffffff; }
        .student-bottom-profile-wrap { position: relative; display: flex; }
        .student-bottom-profile-wrap .student-bottom-item { width: 100%; }
        .student-profile-popover {
            position: absolute; right: 0; bottom: calc(100% + 12px); min-width: 220px;
            background: #ffffff; color: #0f172a; border: 1px solid rgba(15,23,42,0.12);
            border-radius: 16px; padding: 12px; box-shadow: 0 16px 36px rgba(15,23,42,0.18);
            display: none; z-index: 100;
        }
        .student-profile-popover.open { display: block; }
        .student-profile-popover .pop-label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .04em; }
        .student-profile-popover .pop-name { font-size: 14px; font-weight: 800; color: #0f172a; margin: 2px 0 10px; }
        .student-profile-popover .pop-logout {
            width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px;
            padding: 10px 12px; border-radius: 10px; border: none; cursor: pointer;
            background: #fee2e2; color: #b91c1c; font-weight: 700; font-size: 13px;
        }
        .student-profile-popover .pop-logout:hover { background: #fecaca; }
        .exam-only-shell { display: block; min-height: 100vh; background: #f8fafc; color: #0f172a; }
        .exam-only-shell .app-main { margin-left: 0 !important; width: 100% !important; max-width: 100% !important; }
        .notif-bell { position: relative; }
        .notif-dot {
            position: absolute; top: -5px; right: -5px; min-width: 16px; height: 16px; padding: 0 4px;
            border-radius: 999px; background: #dc2626; color: #fff; font-size: 10px; font-weight: 800;
            line-height: 1; display: inline-flex; align-items: center; justify-content: center;
            border: 2px solid rgba(255,255,255,0.85);
        }
    </style>
</head>
<body>
<div class="app <?= $examMode ? 'exam-only-shell' : 'student-wallet-shell' ?>">
    <div class="app-main">
        <?php if (!$examMode): ?>
        <header class="topbar">
            <div class="flex items-center gap-2">
                <a href="/student/dashboard" class="flex items-center gap-2" style="text-decoration:none;color:#fff;font-weight:800;font-size:15px;">
                    <?php if ($logoPath !== ''): ?>
                        <img src="<?= htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>" alt="" style="width:28px;height:28px;border-radius:8px;object-fit:cover;background:#fff;">
                    <?php endif; ?>
                    <span><?= $appName ?></span>
                </a>
                <span class="date-chip">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    <?= strtoupper(date('D, d M Y')) ?>
                </span>
            </div>

            <div class="topbar-actions">
                <?php $unreadNotif = \App\Support\Notify::unreadCount((int)($user['id'] ?? 0)); ?>
                <a href="/student/notifikasi" class="icon-btn notif-bell" title="Notifikasi" aria-label="Notifikasi<?= $unreadNotif > 0 ? ' (' . (int)$unreadNotif . ' belum dibaca)' : '' ?>">
                    <svg class="ico" viewBox="0 0 24 24"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                    <?php if ($unreadNotif > 0): ?><span class="notif-dot"><?= $unreadNotif > 9 ? '9+' : (int)$unreadNotif ?></span><?php endif; ?>
                </a>
                <button type="button" class="icon-btn" data-fullscreen title="Layar penuh" aria-label="Layar penuh">
                    <svg class="ico" viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v3M21 8V5a2 2 0 0 0-2-2h-3M16 21h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
                </button>
            </div>
        </header>
        <?php endif; ?>

        <main class="content">
            <?= $content ?? '' ?>
        </main>
    </div>

    <?php if (!$examMode): ?>
    <nav class="student-bottom-nav" aria-label="Navigasi utama siswa">
        <a href="/student/dashboard" class="student-bottom-item <?= $activeMenu === 'home' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="7" rx="1"/><rect x="3" y="14" width="9" height="7" rx="1"/><rect x="16" y="14" width="5" height="7" rx="1"/></svg>
            <span>Beranda</span>
        </a>
        <a href="/student/exams" class="student-bottom-item <?= $activeMenu === 'exams' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M10.5 3 8 9l4 13 4-13-2.5-6"/><path d="M17 3a2 2 0 0 1 1.6.8l3 4a2 2 0 0 1 .013 2.382l-7.99 10.986a2 2 0 0 1-3.247 0l-7.99-10.986A2 2 0 0 1 2.4 7.8l2.998-3.997A2 2 0 0 1 7 3z"/><path d="M2 9h20"/></svg>
            <span>Ujian</span>
        </a>
        <a href="/student/history" class="student-bottom-item <?= $activeMenu === 'history' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M10 18v-7"/><path d="M11.119 2.205a2 2 0 0 1 1.762 0l7.84 3.846A.5.5 0 0 1 20.5 7h-17a.5.5 0 0 1-.22-.949z"/><path d="M14 18v-7"/><path d="M18 18v-7"/><path d="M3 22h18"/><path d="M6 18v-7"/></svg>
            <span>Riwayat</span>
        </a>
        <a href="/student/tasmi" class="student-bottom-item <?= $activeMenu === 'tasmi' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M11 14h2a2 2 0 0 0 0-4h-3c-.6 0-1.1.2-1.4.6L3 16"/><path d="m14.45 13.39 5.05-4.694C20.196 8 21 6.85 21 5.75a2.75 2.75 0 0 0-4.797-1.837.276.276 0 0 1-.406 0A2.75 2.75 0 0 0 11 5.75c0 1.2.802 2.248 1.5 2.946L16 11.95"/><path d="m2 15 6 6"/><path d="m7 20 1.6-1.4c.3-.4.8-.6 1.4-.6h4c1.1 0 2.1-.4 2.8-1.2l4.6-4.4a1 1 0 0 0-2.75-2.91"/></svg>
            <span>Tasmi'</span>
        </a>
        <div class="student-bottom-profile-wrap" id="studentBottomProfileWrap">
            <button type="button" class="student-bottom-item is-profile <?= $activeMenu === 'profile' ? 'active' : '' ?>" id="studentProfileBtn" aria-haspopup="true" aria-expanded="false" onclick="toggleStudentProfileMenu(event)">
                <svg viewBox="0 0 24 24"><path d="M17 3a2 2 0 0 1 2 2v15a1 1 0 0 1-1.496.868l-4.512-2.578a2 2 0 0 0-1.984 0l-4.512 2.578A1 1 0 0 1 5 20V5a2 2 0 0 1 2-2z"/><path d="m9 10 2 2 4-4"/></svg>
                <span>Profil</span>
            </button>
            <div class="student-profile-popover" id="studentProfilePopover" role="menu">
                <div class="pop-label">Peserta Ujian</div>
                <div class="pop-name"><?= $userName ?></div>
                <a href="/student/profile" style="display:block;width:100%;text-align:center;padding:9px 12px;border-radius:10px;background:#eff6ff;color:#1d4ed8;font-weight:700;font-size:13px;text-decoration:none;margin-bottom:8px;">Lihat Profil &amp; Foto</a>
                <form method="post" action="/logout" data-confirm="Keluar dari akun ini?" data-confirm-title="Keluar dari Sistem?" data-confirm-ok="Ya, Keluar" data-confirm-danger="false" style="margin:0;">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="pop-logout" role="menuitem">
                        <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>
                        Keluar Sistem
                    </button>
                </form>
            </div>
        </div>
    </nav>
    <script nonce="<?= \App\Core\Csp::nonce() ?>">
    function toggleStudentProfileMenu(e) {
        e.stopPropagation();
        const pop = document.getElementById('studentProfilePopover');
        const btn = document.getElementById('studentProfileBtn');
        if (!pop || !btn) return;
        const open = pop.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('studentBottomProfileWrap');
        const pop = document.getElementById('studentProfilePopover');
        const btn = document.getElementById('studentProfileBtn');
        if (wrap && pop && !wrap.contains(e.target)) {
            pop.classList.remove('open');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
    });
    </script>
    <?php endif; ?>
</div>

<?php if ($toasts): ?>
    <script nonce="<?= \App\Core\Csp::nonce() ?>">window.__toasts = <?= json_encode($toasts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php endif; ?>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js?v=20261212a')
            .then((reg) => console.log('SW registered:', reg.scope))
            .catch((err) => console.log('SW registration failed:', err));
    });
}
</script>

<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/history-manager.js"></script>
<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/app.js?v=20261211b"></script>
<script nonce="<?= \App\Core\Csp::nonce() ?>">
// Halaman terautentikasi boleh di-cache privat (prefetch Speculation Rules),
// tetapi tombol kembali harus tetap divalidasi ulang ke server: setelah
// logout, riwayat tidak boleh menampilkan data portal dari cache/bfcache.
window.addEventListener('pageshow', function (event) {
    var nav = performance.getEntriesByType('navigation')[0];
    if (event.persisted || (nav && nav.type === 'back_forward')) {
        window.location.reload();
    }
});
</script>
<?= $scripts ?? '' ?>
</body>
</html>
