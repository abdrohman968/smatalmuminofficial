<?php
/**
 * Kerangka halaman alur SPMB (formulir, cek status, konfirmasi).
 *
 * Halaman ini sengaja ringan: tanpa menu situs lengkap agar calon murid
 * fokus pada satu tugas, tetapi tetap memakai bahasa visual situs sekolah.
 *
 * @var string $ppdbTitle
 * @var string $ppdbContent
 * @var string $ppdbActive
 */

use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$schoolName = SchoolProfile::name();
$logoPath = SchoolProfile::logoPath();
$ppdbActive = $ppdbActive ?? '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= $e($ppdbTitle) ?></title>
    <link rel="icon" href="<?= $e(SchoolProfile::faviconPath()) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/site.css?v=20261211b">
    <link rel="stylesheet" href="/assets/css/ppdb.css?v=20261116e">
</head>
<body class="ppdb-page">
<a class="skip-link" href="#main">Lewati ke konten utama</a>

<header class="ppdb-header">
    <div class="container ppdb-header-inner">
        <a class="ppdb-brand" href="/">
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
                <span class="ppdb-brand-name"><?= $e($schoolName) ?></span>
                <span class="ppdb-brand-sub">Penerimaan murid baru</span>
            </span>
        </a>

        <nav class="ppdb-nav" aria-label="Navigasi SPMB">
            <a href="/spmb">Informasi SPMB</a>
            <a href="/spmb/status"<?= $ppdbActive === 'check' ? ' aria-current="page"' : '' ?>>Cek status</a>
            <a href="/" class="btn btn-outline btn-sm">Beranda</a>
        </nav>
    </div>
</header>

<main id="main">
    <?= $ppdbContent ?>

    <div class="container ppdb-links">
        <a href="/spmb">Informasi SPMB</a>
        <a href="/spmb/status">Cek status pendaftaran</a>
        <a href="/kontak">Hubungi sekolah</a>
    </div>
</main>

<footer class="ppdb-footer">
    <div class="container ppdb-footer-inner">
        <span>&copy; <?= date('Y') ?> <?= $e($schoolName) ?></span>
        <span class="ppdb-footer-links">
            <a href="/kebijakan-privasi">Kebijakan Privasi</a>
            <a href="/kontak">Kontak</a>
        </span>
    </div>
</footer>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    'use strict';

    document.querySelectorAll('.file-box input[type="file"]').forEach(function (input) {
        var box = input.closest('.file-box');
        var status = box ? box.querySelector('[data-file-status]') : null;
        if (!box || !status) {
            return;
        }

        var emptyLabel = status.textContent;

        input.addEventListener('change', function () {
            if (input.files && input.files.length > 0) {
                status.textContent = input.files[0].name;
                box.classList.add('has-file');
                return;
            }

            status.textContent = emptyLabel;
            box.classList.remove('has-file');
        });
    });
})();
</script>
</body>
</html>
