<?php
/**
 * Halaman kesalahan HTTP yang memakai identitas sekolah.
 *
 * @var int $status
 * @var string $message
 */

use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$status = (int)($status ?? 404);
$message = trim((string)($message ?? ''));

$pages = [
    401 => [
        'kicker' => 'Akses dibatasi',
        'heading' => 'Anda perlu akses yang sesuai',
        'detail' => 'Halaman ini memerlukan sesi atau izin tertentu. Masuk kembali melalui portal yang sesuai, lalu buka halaman ini lagi.',
    ],
    403 => [
        'kicker' => 'Akses ditolak',
        'heading' => 'Anda tidak diizinkan membuka halaman ini',
        'detail' => 'Akun Anda tidak memiliki izin untuk bagian ini. Jika ini keliru, hubungi administrator sekolah.',
    ],
    404 => [
        'kicker' => 'Halaman tidak ditemukan',
        'heading' => 'Alamat ini tidak tersedia',
        'detail' => 'Halaman mungkin sudah dipindahkan, diganti namanya, atau belum pernah diterbitkan. Periksa kembali tautan yang Anda gunakan.',
    ],
    419 => [
        'kicker' => 'Sesi kedaluwarsa',
        'heading' => 'Halaman perlu dimuat ulang',
        'detail' => 'Sesi formulir Anda sudah berakhir. Muat ulang halaman asal, lalu kirim ulang formulir dari awal.',
    ],
    423 => [
        'kicker' => 'Layanan dijeda',
        'heading' => 'Sistem sedang dalam pemeliharaan',
        'detail' => 'Beberapa layanan sementara tidak dapat diakses. Silakan coba beberapa saat lagi.',
    ],
    429 => [
        'kicker' => 'Terlalu banyak permintaan',
        'heading' => 'Coba lagi beberapa saat lagi',
        'detail' => 'Permintaan dari perangkat Anda terlalu sering dalam waktu singkat. Tunggu sebentar, lalu ulangi.',
    ],
    500 => [
        'kicker' => 'Kesalahan server',
        'heading' => 'Ada kendala saat memuat halaman',
        'detail' => 'Permintaan Anda tidak dapat diproses saat ini. Administrator sistem sudah menerima catatan kendala ini.',
    ],
];

$page = $pages[$status] ?? [
    'kicker' => 'Kesalahan ' . $status,
    'heading' => 'Permintaan tidak dapat diproses',
    'detail' => 'Server tidak dapat menyelesaikan permintaan ini. Periksa kembali alamat atau kembali ke beranda.',
];

if ($message !== '') {
    $generic404 = [
        'halaman tidak ditemukan.',
        'halaman tidak ditemukan',
        'halaman yang anda cari tidak ditemukan.',
        'halaman yang anda cari tidak ditemukan',
    ];

    if ($status !== 404 || !in_array(mb_strtolower($message), $generic404, true)) {
        $page['detail'] = $message;
    }
}

$schoolName = SchoolProfile::name();
$logoPath = SchoolProfile::logoPath();

$quickLinks = [
    ['/informasi', 'Informasi sekolah', 'Berita, pengumuman, agenda'],
    ['/spmb', 'SPMB', 'Alur, syarat, dan jadwal'],
    ['/cbt', 'CBT', 'Panduan dan pintu masuk ujian'],
    ['/kontak', 'Kontak', 'Alamat dan formulir pesan'],
    ['/portal', 'Portal', 'Siswa, guru, dan administrator'],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $e($page['kicker']) ?> | <?= $e($schoolName) ?></title>
    <link rel="icon" href="<?= $e(SchoolProfile::faviconPath()) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/site.css?v=20261211b">
    <link rel="stylesheet" href="/assets/css/error.css?v=20261204a">
</head>
<body class="error-body">
<a class="skip-link" href="#main">Lewati ke konten utama</a>

<header class="err-header">
    <div class="container err-header-inner">
        <a class="err-brand" href="/">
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
                <small>Situs resmi sekolah</small>
            </span>
        </a>

        <nav class="err-nav" aria-label="Navigasi situs">
            <a href="/">Beranda</a>
            <a href="/profil">Profil</a>
            <a href="/informasi">Informasi</a>
            <a href="/spmb">SPMB</a>
            <a href="/cbt">CBT</a>
            <a href="/kontak">Kontak</a>
        </nav>
    </div>
</header>

<main id="main" class="err-main">
    <div class="container err-grid">
        <div class="err-copy">
            <span class="err-code" aria-hidden="true"><?= $e((string)$status) ?></span>
            <span class="err-kicker"><?= $e($page['kicker']) ?></span>
            <h1><?= $e($page['heading']) ?></h1>
            <p class="err-detail"><?= $e($page['detail']) ?></p>

            <div class="err-actions">
                <a href="/" class="btn btn-primary">Kembali ke beranda</a>
                <a href="/informasi" class="btn btn-outline">Buka informasi sekolah</a>
            </div>

            <p class="err-help">
                Jika tautan ini Anda temukan di halaman sekolah, sampaikan alamatnya melalui
                <a href="/kontak">halaman kontak</a> agar dapat diperbaiki.
            </p>
        </div>

        <aside class="err-panel" aria-label="Bantuan navigasi">
            <h2>Cari di situs</h2>
            <form class="err-search" action="/cari" method="get" role="search">
                <label for="q">Kata kunci</label>
                <div class="err-search-row">
                    <input id="q" name="q" type="search" placeholder="Misalnya: SPMB, jadwal ujian" maxlength="80">
                    <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                </div>
            </form>

            <h2 class="err-links-title">Tautan cepat</h2>
            <ul class="err-links">
                <?php foreach ($quickLinks as [$href, $label, $note]): ?>
                    <li>
                        <a href="<?= $e($href) ?>">
                            <?= $e($label) ?>
                            <span><?= $e($note) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>
    </div>
</main>

<footer class="err-footer">
    <div class="container err-footer-inner">
        <span>&copy; <?= date('Y') ?> <?= $e($schoolName) ?></span>
        <span>
            <a href="/kebijakan-privasi">Kebijakan Privasi</a>
            &middot;
            <a href="/kontak">Kontak</a>
        </span>
    </div>
</footer>
</body>
</html>
