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
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | <?= $appName ?></title>
    <link rel="icon" href="<?= htmlspecialchars($faviconPath, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css?v=20261202b">
    <style>
        :root {
            --brand-900: <?= $palette['900'] ?>;
            --brand-800: <?= $palette['800'] ?>;
            --brand-700: <?= $palette['700'] ?>;
            --brand-500: <?= $palette['500'] ?>;
            --brand-100: <?= $palette['100'] ?>;
            --brand-50: <?= $palette['50'] ?>;
        }
    </style>
</head>
<body>
<div class="app">
    <aside class="sidebar" id="appSidebar">
        <a class="sidebar-brand" href="/student/dashboard" style="text-decoration:none">
            <span class="brand-logo">
                <?php if ($logoPath !== ''): ?>
                    <img src="<?= htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>" alt="">
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/><path d="M22 10v6"/></svg>
                <?php endif; ?>
            </span>
            <span class="brand-text">
                <h2 class="brand-name"><?= $appName ?></h2>
            </span>
        </a>

        <nav class="sidebar-nav" aria-label="Navigasi siswa">
            <a href="/student/dashboard" class="nav-item <?= $activeMenu === 'home' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="M9 22V12h6v10"/></svg>
                Beranda
            </a>
            <a href="/student/exams" class="nav-item <?= $activeMenu === 'exams' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><rect x="8" y="2" width="8" height="4" rx="1.5"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 13l2 2 4-4"/></svg>
                Daftar Ujian
            </a>
            <a href="/student/history" class="nav-item <?= $activeMenu === 'history' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                Riwayat Ujian
            </a>
        </nav>
    </aside>

    <div class="sidebar-scrim" id="sidebarScrim"></div>

    <div class="app-main">
        <header class="topbar">
            <div class="flex items-center gap-1">
                <button type="button" class="icon-btn sidebar-toggle" data-sidebar-toggle aria-label="Buka menu">
                    <svg class="ico" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <span class="date-chip">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    <?= strtoupper(date('D, d M Y')) ?>
                </span>
            </div>

            <div class="topbar-actions">
                <button type="button" class="icon-btn" data-fullscreen title="Layar penuh" aria-label="Layar penuh">
                    <svg class="ico" viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v3M21 8V5a2 2 0 0 0-2-2h-3M16 21h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
                </button>
                <div class="account" id="accountMenu">
                    <div class="account-meta">
                        <span>Account</span>
                        <strong><?= $userName ?></strong>
                    </div>
                    <button type="button" class="account-toggle" aria-haspopup="true" aria-expanded="false">
                        <span class="account-avatar">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        </span>
                        <svg class="account-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="account-menu" role="menu">
                        <div class="menu-eyebrow">Identitas</div>
                        <div class="menu-name"><?= $userName ?></div>
                        <form method="post" action="/logout" data-confirm="Keluar dari akun ini?" data-confirm-title="Keluar dari Sistem?" data-confirm-ok="Ya, Keluar" data-confirm-danger="false">
                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="danger" role="menuitem">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>
                                Keluar Sistem
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            <?= $content ?? '' ?>
        </main>
    </div>
</div>

<?php if ($toasts): ?>
    <script>window.__toasts = <?= json_encode($toasts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php endif; ?>

<script src="/assets/js/app.js?v=20261129a"></script>
<?= $scripts ?? '' ?>
</body>
</html>
