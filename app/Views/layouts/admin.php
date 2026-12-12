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

// Folder CBT / Ujian: master data + manajemen soal + hasil laporan.
// Sub-bagian selalu terbuka (tanpa dropdown) saat folder CBT dibuka.
$ppdbActive = in_array($activeMenu, ['ppdb_dashboard', 'ppdb_pendaftar', 'ppdb_verifikasi', 'ppdb_seleksi', 'ppdb_periode', 'ppdb_halaman', 'ppdb_laporan', 'ppdb_pengaturan'], true);
$cbtActive = in_array($activeMenu, [
    'students', 'teachers', 'classes', 'majors', 'subjects',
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
    <link rel="stylesheet" href="/assets/css/app.css?v=20261212b">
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
                <svg class="nav-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                Dashboard
            </a>

            <div class="nav-group <?= $contentActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M9 7h6"/></svg>
                    Konten Situs
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <a href="/admin/konten" class="nav-subitem <?= $activeMenu === 'content' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                        Ringkasan
                    </a>
                    <a href="/admin/konten/halaman" class="nav-subitem <?= $activeMenu === 'content_pages' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                        Halaman
                    </a>
                    <a href="/admin/konten/posts" class="nav-subitem <?= $activeMenu === 'content_posts' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8M15 18h-5M10 6h8v4h-8Z"/></svg>
                        Berita &amp; Konten
                    </a>
                    <a href="/admin/konten/kategori" class="nav-subitem <?= $activeMenu === 'content_categories' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8Z"/><circle cx="7" cy="7" r="1.2"/></svg>
                        Kategori
                    </a>
                    <a href="/admin/konten/media" class="nav-subitem <?= $activeMenu === 'content_media' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/></svg>
                        Media
                    </a>
                    <a href="/admin/konten/pesan" class="nav-subitem <?= $activeMenu === 'content_messages' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/><path d="M8 9h8M8 13h5"/></svg>
                        Pesan Kontak
                    </a>
                    <a href="/admin/konten/profil" class="nav-subitem <?= $activeMenu === 'content_profile' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>
                        Profil Sekolah
                    </a>
                    <a href="/admin/konten/faq" class="nav-subitem <?= $activeMenu === 'content_faqs' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.4-3 4"/><path d="M12 17.5h.01"/></svg>
                        Tanya Jawab
                    </a>
                </div>
            </div>

            <div class="nav-group <?= $ppdbActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
                    PPDB / SPMB
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <a href="/admin/ppdb/dashboard" class="nav-subitem <?= $activeMenu === 'ppdb_dashboard' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                        Dashboard
                    </a>
                    <a href="/admin/ppdb" class="nav-subitem <?= $activeMenu === 'ppdb_pendaftar' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                        Data Pendaftar
                    </a>
                    <a href="/admin/ppdb/verifikasi" class="nav-subitem <?= $activeMenu === 'ppdb_verifikasi' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        Verifikasi Berkas
                    </a>
                    <a href="/admin/ppdb/seleksi" class="nav-subitem <?= $activeMenu === 'ppdb_seleksi' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="m5 13 4 4L19 7"/><path d="M21 12a9 9 0 1 1-6.2-8.6"/></svg>
                        Seleksi &amp; Kelulusan
                    </a>
                    <a href="/admin/ppdb/periode" class="nav-subitem <?= $activeMenu === 'ppdb_periode' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        Periode
                    </a>
                    <a href="/admin/ppdb/halaman" class="nav-subitem <?= $activeMenu === 'ppdb_halaman' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10Z"/></svg>
                        Halaman Publik
                    </a>
                    <a href="/admin/ppdb/laporan" class="nav-subitem <?= $activeMenu === 'ppdb_laporan' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 16v-4M12 16V8M17 16v-7"/></svg>
                        Laporan
                    </a>
                    <a href="/admin/ppdb/pengaturan" class="nav-subitem <?= $activeMenu === 'ppdb_pengaturan' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3H9a1.6 1.6 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8V9a1.6 1.6 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1Z"/></svg>
                        Pengaturan
                    </a>
                </div>
            </div>

            <div class="nav-group <?= $cbtActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><rect x="8" y="2" width="8" height="4" rx="1.5"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M8 11h8M8 15h5"/></svg>
                    CBT / Ujian
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <span class="nav-subhead">Master Data</span>
                    <a href="/admin/students" class="nav-subitem <?= $activeMenu === 'students' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>
                        Data Siswa
                    </a>
                    <a href="/admin/teachers" class="nav-subitem <?= $activeMenu === 'teachers' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
                        Data Guru
                    </a>
                    <a href="/admin/classes" class="nav-subitem <?= $activeMenu === 'classes' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                        Data Kelas
                    </a>
                    <a href="/admin/subjects" class="nav-subitem <?= $activeMenu === 'subjects' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                        Mata Pelajaran
                    </a>

                    <span class="nav-subhead">Manajemen Soal</span>
                    <a href="/admin/questions" class="nav-subitem <?= $activeMenu === 'questions' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M9.1 14.6a2 2 0 0 1 3.9.8c0 1.3-2 1.6-2 2.9"/><path d="M11 20.5h.01"/></svg>
                        Bank Soal
                    </a>
                    <a href="/admin/exams" class="nav-subitem <?= $activeMenu === 'exams' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M12 14v3l2 1"/></svg>
                        Jadwal Ujian
                    </a>
                    <a href="/admin/monitoring" class="nav-subitem <?= $activeMenu === 'monitoring' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                        Monitoring
                    </a>

                    <span class="nav-subhead">Hasil &amp; Laporan</span>
                    <a href="/admin/reports/results" class="nav-subitem <?= $activeMenu === 'results' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        Hasil Ujian
                    </a>
                    <a href="/admin/reports/leger" class="nav-subitem <?= $activeMenu === 'leger' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
                        Leger Nilai
                    </a>
                </div>
            </div>

            <div class="nav-group <?= $tasmiActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/></svg>
                    Tasmi'
                    <?php if ($pendingTasmiCount > 0): ?>
                        <span class="nav-badge" aria-label="<?= (int)$pendingTasmiCount ?> setoran menunggu verifikasi" title="<?= (int)$pendingTasmiCount ?> setoran menunggu verifikasi"><?= (int)$pendingTasmiCount ?></span>
                    <?php endif; ?>
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <a href="/admin/tasmi" class="nav-subitem <?= $activeMenu === 'tasmi' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/></svg>
                        Setoran Tasmi
                    </a>
                    <a href="/admin/tasmi/jadwal" class="nav-subitem <?= $activeMenu === 'tasmi_jadwal' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        Jadwal &amp; Ujian
                    </a>
                    <a href="/admin/tasmi/laporan" class="nav-subitem <?= $activeMenu === 'tasmi_laporan' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 14l3-3 3 3 4-5"/></svg>
                        Laporan Tasmi
                    </a>
                </div>
            </div>

            <div class="nav-group <?= $sistemActive ? 'current open' : '' ?>">
                <button type="button" class="nav-item nav-toggle">
                    <svg class="nav-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3H9a1.6 1.6 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8V9a1.6 1.6 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1Z"/></svg>
                    Sistem
                    <svg class="nav-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-sub">
                    <a href="/admin/settings" class="nav-subitem <?= $activeMenu === 'settings' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3H9a1.6 1.6 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8V9a1.6 1.6 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1Z"/></svg>
                        Pengaturan
                    </a>
                    <a href="/admin/audit" class="nav-subitem <?= $activeMenu === 'audit_log' ? 'active' : '' ?>">
                        <svg class="nav-sub-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12h6M9 16h4M14 3v5h5"/><path d="M17 21H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v13a2 2 0 0 1-2 2Z"/></svg>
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
        navigator.serviceWorker.register('/sw.js')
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
