<?php
/**
 * Kerangka halaman masuk portal (siswa, guru, administrator).
 *
 * Halaman ini sengaja tidak memakai layout publik penuh: fokus pada satu
 * tugas masuk, tetapi tetap memuat identitas dan tautan penting sekolah.
 *
 * @var string $authMode     "student" atau "admin"
 * @var string $authTitle    Judul dokumen
 * @var string $authKicker   Label kecil di atas judul kartu
 * @var string $authHeading  Judul kartu
 * @var string $authLead     Kalimat pengantar kartu
 * @var string $authContent  Isi kartu (formulir)
 * @var string $authSwitch   Tautan ke portal lain
 * @var string|null $authError Pesan kesalahan masuk
 */

use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

$authMode = ($authMode ?? 'student') === 'admin' ? 'admin' : 'student';
$isAdmin = $authMode === 'admin';
$schoolName = SchoolProfile::name();
$logoPath = SchoolProfile::logoPath();
$authError = trim((string)($authError ?? ''));

$asideKicker = $isAdmin ? 'Portal administrator' : 'Portal siswa';
$asideHeading = $isAdmin
    ? 'Kelola konten, ujian, dan data sekolah.'
    : 'Ujian dan hasil belajar.';
$asideLead = $isAdmin
    ? 'Area terbatas untuk administrator dan guru. Setiap perubahan dicatat dalam log aktivitas sekolah.'
    : 'Masuk dengan NIS, NISN, PIN, atau password sekolah untuk ujian CBT dan melihat hasil yang dirilis guru.';
$asidePoints = $isAdmin
    ? [
        'Kelola bank soal, jadwal, dan sesi ujian.',
        'Verifikasi pendaftaran SPMB dan data murid.',
        'Perbarui konten situs serta pengaturan sekolah.',
    ]
    : [
        'CBT sesuai jadwal sekolah.',
        'Hasil tampil setelah dirilis guru.',
    ];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $e($authTitle) ?> | <?= $e($schoolName) ?></title>
    <link rel="icon" href="<?= $e(SchoolProfile::faviconPath()) ?>">
    <style>
        /* Warna latar dan opsi transisi halaman ditulis sebelum CSS utama agar
           sudah berlaku pada byte pertama: navigasi tidak pernah menampilkan
           kedip putih, dan transisi lintas dokumen tidak terlewat saat CSS
           masih diunduh. */
        html { background: #F0EDE3; }
        @view-transition { navigation: auto; }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/site.css?v=20261211c">
    <link rel="stylesheet" href="/assets/css/auth.css?v=20261210a">
</head>
<body class="auth-body">
<div class="auth-shell">
    <aside class="auth-aside">
        <a class="auth-brand" href="/">
            <span class="brand-mark" aria-hidden="true">
                <?php if ($logoPath !== ''): ?>
                    <img src="<?= $e(SchoolProfile::mediaUrl($logoPath)) ?>" alt="">
                <?php else: ?>
                    <svg viewBox="0 0 48 48" role="presentation">
                        <path d="M24 4 6 13v10c0 10.5 7.6 18.1 18 21 10.4-2.9 18-10.5 18-21V13L24 4Z" fill="none" stroke="currentColor" stroke-width="2.2"/>
                        <path d="M24 13v17M17 20h14M17 27h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                <?php endif; ?>
            </span>
            <span>
                <strong><?= $e($schoolName) ?></strong>
                <small>Portal sekolah</small>
            </span>
        </a>

        <div class="auth-aside-main">
            <span class="auth-kicker"><?= $e($asideKicker) ?></span>
            <h2><?= $e($asideHeading) ?></h2>
            <p><?= $e($asideLead) ?></p>
            <ul class="auth-points">
                <?php foreach ($asidePoints as $point): ?>
                    <li><?= $e($point) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="auth-aside-foot">
            <nav class="auth-utility" aria-label="Tautan sekolah">
                <a href="/">Beranda</a>
                <a href="/informasi">Informasi</a>
                <a href="/kontak">Kontak</a>
            </nav>
            <p class="auth-copy">&copy; <?= date('Y') ?> <?= $e($schoolName) ?>. Hak cipta dilindungi.</p>
        </div>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <a class="auth-back" href="/">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m11 18-6-6 6-6"/></svg>
                Kembali ke beranda
            </a>

            <?php if (trim((string)($authKicker ?? '')) !== ''): ?>
            <span class="auth-card-kicker"><?= $e($authKicker) ?></span>
            <?php endif; ?>
            <h1><?= $e($authHeading) ?></h1>
            <p class="auth-lead"><?= $e($authLead) ?></p>

            <?php if ($authError !== ''): ?>
                <div class="auth-alert" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16.5h.01"/></svg>
                    <span><?= $e($authError) ?></span>
                </div>
            <?php endif; ?>

            <?= $authContent ?>

            <?php if (trim((string)($authSwitch ?? '')) !== ''): ?>
                <div class="auth-switch"><?= $authSwitch ?></div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    'use strict';

    document.querySelectorAll('.auth-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.dataset.target);
            if (!input) {
                return;
            }

            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.classList.toggle('is-visible', show);
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            button.setAttribute('aria-label', show
                ? (button.dataset.hideLabel || 'Sembunyikan password')
                : (button.dataset.showLabel || 'Tampilkan password'));
            input.focus();
        });
    });
})();
</script>
</body>
</html>
