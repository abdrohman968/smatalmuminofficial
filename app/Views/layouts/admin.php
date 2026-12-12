<?php
/**
 * Shared admin shell - visual reference /visual (Smart Belva CBT).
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
$userNameRaw = (string)($user['name'] ?? 'Pengguna');
$userName = htmlspecialchars($userNameRaw, ENT_QUOTES, 'UTF-8');
$role = (string)($user['role'] ?? 'admin');
$csrfToken = $csrf ?? Csrf::token();
$activeMenu = $activeMenu ?? 'dashboard';

/* Judul tab browser: nama menu aktif | nama aplikasi. Nilai $title dari view
   tetap dipakai bila ingin judul spesifik halaman. */
$pageTitleMap = [
    'dashboard' => 'Dashboard',
    'students' => 'Data Siswa',
    'teachers' => 'Data Guru',
    'classes' => 'Data Kelas',
    'majors' => 'Data Jurusan',
    'subjects' => 'Mata Pelajaran',
    'tasmi' => 'Setoran Tasmi',
    'tasmi_jadwal' => 'Jadwal Tasmi',
    'questions' => 'Bank Soal',
    'exams' => 'Jadwal Ujian',
    'monitoring' => 'Monitoring',
    'results' => 'Hasil Ujian',
    'leger' => 'Leger Nilai',
    'reports' => 'Rekap & Penilaian',
    'settings' => 'Pengaturan',
    'audit_log' => 'Log Aktivitas',
    'users' => 'Pengguna',
    'account' => 'Akun Saya',
    'content' => 'Konten Situs',
    'content_pages' => 'Halaman',
    'content_posts' => 'Berita & Konten',
    'content_categories' => 'Kategori',
    'content_media' => 'Media',
    'content_messages' => 'Pesan Kontak',
    'content_profile' => 'Profil Sekolah',
    'content_faqs' => 'Tanya Jawab',
    'ppdb_dashboard' => 'Dashboard PPDB',
    'ppdb_pendaftar' => 'Data Pendaftar',
    'ppdb_verifikasi' => 'Verifikasi Berkas',
    'ppdb_seleksi' => 'Seleksi & Kelulusan',
    'ppdb_periode' => 'Periode',
    'ppdb_halaman' => 'Halaman Publik',
    'ppdb_laporan' => 'Laporan PPDB',
    'ppdb_pengaturan' => 'Pengaturan PPDB',
];
$pageTitle = trim((string)($title ?? '')) !== ''
    ? (string)$title
    : ($pageTitleMap[$activeMenu] ?? 'Panel Admin');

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

// Folder Master Data: data siswa, guru, kelas, jurusan, mata pelajaran.
$masterActive = in_array($activeMenu, [
    'students', 'teachers', 'classes', 'majors', 'subjects',
], true);
// Folder CBT / Ujian: manajemen soal + hasil laporan.
$ppdbActive = in_array($activeMenu, ['ppdb_dashboard', 'ppdb_pendaftar', 'ppdb_verifikasi', 'ppdb_seleksi', 'ppdb_periode', 'ppdb_halaman', 'ppdb_laporan', 'ppdb_pengaturan'], true);
$cbtActive = in_array($activeMenu, [
    'questions', 'exams', 'monitoring',
    'results', 'leger',
], true);
$tasmiActive = in_array($activeMenu, ['tasmi', 'tasmi_jadwal', 'tasmi_laporan'], true);
$sistemActive = in_array($activeMenu, ['settings', 'audit_log'], true);
$contentActive = in_array($activeMenu, [
    'content', 'content_pages', 'content_posts', 'content_categories',
    'content_media', 'content_messages', 'content_profile', 'content_faqs',
], true);

$logoPath = trim((string)($settings['logo_path'] ?? ''));
$faviconPath = trim((string)($settings['favicon_path'] ?? '')) ?: '/assets/favicon.svg';

/* Badge setoran tasmi' yang menunggu verifikasi. Dihitung sesuai lingkup
   pengguna (guru hanya kelas yang diampu); kegagalan query tidak boleh
   menggagalkan render halaman. */
$pendingTasmiCount = 0;
try {
    $tasmiBadgeRepo = new \App\Repositories\TasmiRepository(\App\Core\Database::connection());
    $badgeScope = null;
    if ($role !== 'admin') {
        $badgeTeacherId = $tasmiBadgeRepo->findTeacherIdByUserId((int)($user['id'] ?? 0));
        if ($badgeTeacherId !== null) {
            $badgeClasses = $tasmiBadgeRepo->homeroomClassIds($badgeTeacherId);
            if ($badgeClasses !== []) {
                $badgeScope = $badgeClasses;
            }
        }
    }
    $pendingTasmiCount = $tasmiBadgeRepo->pendingCount($badgeScope);
} catch (\Throwable $e) {
    $pendingTasmiCount = 0;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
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
        "prefetch": [{
            "where": {
                "and": [
                    { "href_matches": "/*" },
                    { "not": { "href_matches": ["/logout*", "/*/template*", "/*/ekspor*", "/*/export*", "/*/download*", "/*/cetak*", "/*/print*"] } },
                    { "not": { "selector_matches": "[download], [data-no-prefetch]" } }
                ]
            },
            "eagerness": "moderate"
        }]
    }
    </script>
    <link rel="icon" href="<?= htmlspecialchars($faviconPath, ENT_QUOTES, 'UTF-8') ?>">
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
    </style>
</head>
<body>
<div class="app">
    <aside class="sidebar" id="appSidebar">
        <a class="sidebar-brand" href="/admin/dashboard" style="text-decoration:none">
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

        <nav class="sidebar-nav" aria-label="Navigasi utama">

            <a href="/admin/dashboard" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-1.804 5.411a2 2 0 0 1-1.265 1.265L7.76 16.24l1.804-5.411a2 2 0 0 1 1.265-1.265z"/></svg>
                Dashboard
            </a>

            <div class="nav-group <?= $masterActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/></svg>
                    Master Data
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <a href="/admin/students" class="nav-subitem <?= $activeMenu === 'students' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>
                        Data Siswa
                    </a>
                    <a href="/admin/teachers" class="nav-subitem <?= $activeMenu === 'teachers' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
                        Data Guru
                    </a>
                    <a href="/admin/classes" class="nav-subitem <?= $activeMenu === 'classes' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"/><path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12"/><path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17"/></svg>
                        Data Kelas
                    </a>
                    <a href="/admin/subjects" class="nav-subitem <?= $activeMenu === 'subjects' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M12 5v16"/><path d="M20.001 19A2 2 0 0 0 22 17V5a2 2 0 0 0-1.999-2L16 3.002A5 5 0 0 0 12 5a5 5 0 0 0-4-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 1.999 2H8a5 5 0 0 1 4 2 5 5 0 0 1 4-2z"/></svg>
                        Mata Pelajaran
                    </a>
                </div>
            </div>

            <div class="nav-group <?= $contentActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                    Konten Situs
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <a href="/admin/konten" class="nav-subitem <?= $activeMenu === 'content' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="7" rx="1"/><rect x="3" y="14" width="9" height="7" rx="1"/><rect x="16" y="14" width="5" height="7" rx="1"/></svg>
                        Ringkasan
                    </a>
                    <a href="/admin/konten/halaman" class="nav-subitem <?= $activeMenu === 'content_pages' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                        Halaman
                    </a>
                    <a href="/admin/konten/posts" class="nav-subitem <?= $activeMenu === 'content_posts' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0V9"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8Z"/></svg>
                        Berita &amp; Konten
                    </a>
                    <a href="/admin/konten/kategori" class="nav-subitem <?= $activeMenu === 'content_categories' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg>
                        Kategori
                    </a>
                    <a href="/admin/konten/media" class="nav-subitem <?= $activeMenu === 'content_media' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                        Media
                    </a>
                    <a href="/admin/konten/pesan" class="nav-subitem <?= $activeMenu === 'content_messages' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11"/></svg>
                        Pesan Kontak
                    </a>
                    <a href="/admin/konten/profil" class="nav-subitem <?= $activeMenu === 'content_profile' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M14 21v-3a2 2 0 0 0-4 0v3"/><path d="M18 4.933V21"/><path d="m4 6 7.106-3.79a2 2 0 0 1 1.788 0L20 6"/><path d="m6 11-3.52 2.147a1 1 0 0 0-.48.854V19a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-5a1 1 0 0 0-.48-.853L18 11"/><path d="M6 4.933V21"/><circle cx="12" cy="9" r="2"/></svg>
                        Profil Sekolah
                    </a>
                    <a href="/admin/konten/faq" class="nav-subitem <?= $activeMenu === 'content_faqs' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 2.4-3 4"/><path d="M12 17h.01"/></svg>
                        Tanya Jawab
                    </a>
                </div>
            </div>

            <div class="nav-group <?= $ppdbActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><path d="M2 21a8 8 0 0 1 13.292-6"/><circle cx="10" cy="8" r="4"/><path d="M16 19h6"/><path d="M19 16v6"/></svg>
                    PPDB / SPMB
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <a href="/admin/ppdb/dashboard" class="nav-subitem <?= $activeMenu === 'ppdb_dashboard' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                        Dashboard
                    </a>
                    <a href="/admin/ppdb" class="nav-subitem <?= $activeMenu === 'ppdb_pendaftar' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/></svg>
                        Data Pendaftar
                    </a>
                    <a href="/admin/ppdb/verifikasi" class="nav-subitem <?= $activeMenu === 'ppdb_verifikasi' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><path d="m9 14 2 2 4-4"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg>
                        Verifikasi Berkas
                    </a>
                    <a href="/admin/ppdb/seleksi" class="nav-subitem <?= $activeMenu === 'ppdb_seleksi' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M13 5h8"/><path d="M13 12h8"/><path d="M13 19h8"/><path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/></svg>
                        Seleksi &amp; Kelulusan
                    </a>
                    <a href="/admin/ppdb/periode" class="nav-subitem <?= $activeMenu === 'ppdb_periode' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/></svg>
                        Periode
                    </a>
                    <a href="/admin/ppdb/halaman" class="nav-subitem <?= $activeMenu === 'ppdb_halaman' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                        Halaman Publik
                    </a>
                    <a href="/admin/ppdb/laporan" class="nav-subitem <?= $activeMenu === 'ppdb_laporan' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M9 17v-2"/><path d="M12 17v-4"/><path d="M15 17v-6"/></svg>
                        Laporan
                    </a>
                    <a href="/admin/ppdb/pengaturan" class="nav-subitem <?= $activeMenu === 'ppdb_pengaturan' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915"/><circle cx="12" cy="12" r="3"/></svg>
                        Pengaturan
                    </a>
                </div>
            </div>

            <div class="nav-group <?= $cbtActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><path d="M13.4 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7.4"/><path d="M2 6h4"/><path d="M2 10h4"/><path d="M2 14h4"/><path d="M2 18h4"/><path d="M21.378 5.626a1 1 0 1 0-3.004-3.004l-5.01 5.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/></svg>
                    CBT / Ujian
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <span class="nav-subhead">Manajemen Soal</span>
                    <a href="/admin/questions" class="nav-subitem <?= $activeMenu === 'questions' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/><path d="M9 9.5a3 2.5 0 0 1 6 0c0 2-2 2-3 3.5"/><path d="M12 17h.01"/></svg>
                        Bank Soal
                    </a>
                    <a href="/admin/exams" class="nav-subitem <?= $activeMenu === 'exams' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M21 7.5V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h5"/><path d="M17.5 17.5 16 16.3V14"/><circle cx="16" cy="16" r="6"/></svg>
                        Jadwal Ujian
                    </a>
                    <a href="/admin/monitoring" class="nav-subitem <?= $activeMenu === 'monitoring' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                        Monitoring
                    </a>

                    <span class="nav-subhead">Hasil &amp; Laporan</span>
                    <a href="/admin/reports/results" class="nav-subitem <?= $activeMenu === 'results' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M10 14.66V17a1 1 0 0 1-1 1 2 2 0 0 0-2 2v2"/><path d="M14 14.66V17a1 1 0 0 0 1 1 2 2 0 0 1 2 2v2"/><path d="M17.916 10H19.5A2.5 2.5 0 0 0 22 7.5V5a1 1 0 0 0-1-1h-3"/><path d="M4 22h16"/><path d="M6 9a6 6 0 0 0 12 0V3a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1z"/><path d="M6.084 10H4.5A2.5 2.5 0 0 1 2 7.5V5a1 1 0 0 1 1-1h3"/></svg>
                        Hasil Ujian
                    </a>
                    <a href="/admin/reports/leger" class="nav-subitem <?= $activeMenu === 'leger' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M12 3v18"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/></svg>
                        Leger Nilai
                    </a>
                </div>
            </div>

            <div class="nav-group <?= $tasmiActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><path d="M18 5h4"/><path d="M20 3v4"/><path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401"/></svg>
                    Tasmi'
                    <?php if ($pendingTasmiCount > 0): ?>
                        <span class="nav-badge" aria-label="<?= (int)$pendingTasmiCount ?> setoran menunggu verifikasi" title="<?= (int)$pendingTasmiCount ?> setoran menunggu verifikasi"><?= (int)$pendingTasmiCount ?></span>
                    <?php endif; ?>
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <a href="/admin/tasmi" class="nav-subitem <?= $activeMenu === 'tasmi' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M12 5v16"/><path d="m16 12 2 2 4-4"/><path d="M22 6V5a2 2 0 0 0-1.999-2L16 3.002A5 5 0 0 0 12 5a5 5 0 0 0-4-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 1.999 2H8a5 5 0 0 1 4 2 5 5 0 0 1 4-2h4.001A2 2 0 0 0 22 17v-1.344"/></svg>
                        Setoran Tasmi
                    </a>
                    <a href="/admin/tasmi/jadwal" class="nav-subitem <?= $activeMenu === 'tasmi_jadwal' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
                        Jadwal &amp; Ujian
                    </a>
                    <a href="/admin/tasmi/laporan" class="nav-subitem <?= $activeMenu === 'tasmi_laporan' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M16 7h6v6"/><path d="m22 7-8.5 8.5-5-5L2 17"/></svg>
                        Laporan Tasmi
                    </a>
                </div>
            </div>

            <div class="nav-group <?= $sistemActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915"/><circle cx="12" cy="12" r="3"/></svg>
                    Sistem
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <a href="/admin/settings" class="nav-subitem <?= $activeMenu === 'settings' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915"/><circle cx="12" cy="12" r="3"/></svg>
                        Pengaturan
                    </a>
                    <a href="/admin/audit" class="nav-subitem <?= $activeMenu === 'audit_log' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 21h12a2 2 0 0 0 2-2v-2H10v2a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v3h4"/><path d="M19 17V5a2 2 0 0 0-4 0v10"/><path d="M15 8h-4"/><path d="M15 12h-4"/></svg>
                        Log Aktivitas
                    </a>
                </div>
            </div>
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
                        <a href="/account" role="menuitem">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/></svg>
                            Pengaturan Akun
                        </a>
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
// logout, riwayat tidak boleh menampilkan data panel dari cache/bfcache.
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
