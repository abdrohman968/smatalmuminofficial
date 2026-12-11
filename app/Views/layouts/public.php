<?php
/**
 * Layout publik website sekolah.
 *
 * @var array $profile
 * @var array $settings
 * @var array $spmb
 * @var array $navPages
 * @var array $profilePages
 * @var array $informationPages
 * @var string $currentPath
 * @var string|null $title
 * @var string $metaTitle
 * @var string $metaDescription
 * @var string $canonical
 * @var string $ogImage
 * @var array $jsonLd
 * @var array $breadcrumbs
 * @var string $active
 * @var string $bodyClass
 * @var string $content
 * @var array|null $user
 * @var string|null $flashSuccess
 * @var string|null $flashError
 * @var bool $maintenance
 */

use App\Core\Csrf;
use App\Core\SchoolProfile;
use App\Core\Settings;
use App\Core\Url;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$schoolName = (string)($profile['name'] ?? $settings['school_name'] ?? "SMA Terpadu Al-Mu'min");
$shortName = (string)($profile['short_name'] ?? '');
$logoPath = SchoolProfile::logoPath();
$phone = SchoolProfile::phone();
$email = trim((string)($profile['email'] ?? ''));
$address = SchoolProfile::addressLine();
$social = SchoolProfile::social();
$pageTitle = trim($metaTitle) !== '' ? $metaTitle : trim((string)($title ?? '')) . ' | ' . $schoolName;
$pageDescription = trim($metaDescription);
$isHome = $currentPath === '/';
$portalHref = $user ? ((($user['role'] ?? '') === 'student') ? '/student/dashboard' : '/admin/dashboard') : '/portal';
$portalLabel = $user ? 'Dashboard' : 'Portal';

// Navigasi utama dikelompokkan agar header tidak penuh. Halaman program
// (Prestasi, Tasmi', CBT) masuk ke satu dropdown "Akademik"; halaman kustom
// yang tampil di navigasi ikut ke "Informasi" alih-alih menambah item baru.
$informationChildren = [];
foreach (is_array($informationPages ?? null) ? $informationPages : [] as $page) {
    $informationChildren[] = [
        'path' => (string)($page['path'] ?? ''),
        'title' => (string)($page['title'] ?? ''),
    ];
}

$extraNavPages = array_slice(array_values(array_filter(
    is_array($navPages ?? null) ? $navPages : [],
    static function (array $page): bool {
        $path = (string)($page['path'] ?? '');
        if ($path === '' || $path === '/profil' || $path === '/informasi') {
            return false;
        }
        if ((int)($page['parent_id'] ?? 0) > 0) {
            return false;
        }

        return !str_starts_with($path, '/profil/') && !str_starts_with($path, '/informasi/');
    }
)), 0, 3);

$knownNavPaths = ['/', '/profil', '/informasi', '/prestasi', '/tasmi', '/cbt', '/spmb', '/kontak'];
foreach ($extraNavPages as $extraPage) {
    $extraPath = (string)($extraPage['path'] ?? '');
    $alreadyListed = in_array($extraPath, $knownNavPaths, true)
        || in_array($extraPath, array_column($informationChildren, 'path'), true);
    if ($extraPath === '' || $alreadyListed) {
        continue;
    }
    $informationChildren[] = [
        'path' => $extraPath,
        'title' => (string)($extraPage['title'] ?? ''),
    ];
}

$mainNav = [
    ['key' => 'home', 'label' => 'Beranda', 'href' => '/'],
    ['key' => 'profil', 'label' => 'Profil', 'href' => '/profil', 'children' => $profilePages ?? []],
    ['key' => 'informasi', 'label' => 'Informasi', 'href' => '/informasi', 'children' => $informationChildren],
    [
        'key' => 'akademik',
        'label' => 'Akademik',
        'children' => [
            ['path' => '/prestasi', 'title' => 'Prestasi'],
            ['path' => '/tasmi', 'title' => "Tasmi' Al-Qur'an"],
            ['path' => '/cbt', 'title' => 'CBT - Ujian Berbasis Komputer'],
        ],
    ],
    ['key' => 'spmb', 'label' => 'SPMB', 'href' => '/spmb'],
    ['key' => 'kontak', 'label' => 'Kontak', 'href' => '/kontak'],
];

$isActive = static function (array $item) use ($active, $currentPath): bool {
    if (($item['key'] ?? '') === $active) {
        return true;
    }

    foreach (($item['children'] ?? []) as $child) {
        $childPath = (string)($child['path'] ?? '');
        if ($childPath !== '' && $childPath !== '/' && str_starts_with($currentPath, $childPath)) {
            return true;
        }
    }

    $href = (string)($item['href'] ?? '');
    if ($href === '') {
        return false;
    }
    if ($href === '/') {
        return $currentPath === '/';
    }

    return str_starts_with($currentPath, $href);
};
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#07543c">
    <style>
        /* Warna latar dan opsi transisi halaman ditulis sebelum CSS utama agar
           sudah berlaku pada byte pertama: navigasi tidak pernah menampilkan
           kedip putih, dan transisi lintas dokumen tidak terlewat saat CSS
           masih diunduh. */
        html { background: #F7F5EF; }
        @view-transition { navigation: auto; }
    </style>
    <script type="speculationrules" nonce="<?= \App\Core\Csp::nonce() ?>">
    {
        "prerender": [{
            "where": {
                "and": [
                    { "href_matches": "/*" },
                    { "not": { "href_matches": ["/admin*", "/student*", "/login*", "/logout*", "/*/unduh*", "/*/download*", "/*/cetak*", "/*/print*"] } },
                    { "not": { "selector_matches": "[download], [data-no-prerender]" } }
                ]
            },
            "eagerness": "moderate"
        }]
    }
    </script>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= $e($schoolName) ?>">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="<?= $e(SchoolProfile::faviconPath()) ?>">
    <link rel="apple-touch-icon" href="/assets/images/icon-192.png">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= $e($pageTitle) ?></title>
    <meta name="description" content="<?= $e($pageDescription !== '' ? $pageDescription : "Website resmi {$schoolName}") ?>">
    <link rel="canonical" href="<?= $e($canonical) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= $e($schoolName) ?>">
    <meta property="og:title" content="<?= $e($pageTitle) ?>">
    <?php if ($pageDescription !== ''): ?>
        <meta property="og:description" content="<?= $e($pageDescription) ?>">
    <?php endif; ?>
    <meta property="og:url" content="<?= $e($canonical) ?>">
    <?php if (trim($ogImage) !== ''): ?>
        <meta property="og:image" content="<?= $e(SchoolProfile::mediaUrl($ogImage)) ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $e($pageTitle) ?>">
    <?php if ($pageDescription !== ''): ?>
        <meta name="twitter:description" content="<?= $e($pageDescription) ?>">
    <?php endif; ?>
    <link rel="icon" href="<?= $e(SchoolProfile::faviconPath()) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/site.css?v=20261211c">
    <?php
    // Warna tema dari Pengaturan diterapkan ke situs publik: override skala
    // --forest-* yang menjadi warna brand situs. Default situs (#07543C)
    // tidak di-override agar tampilan bawaan tidak berubah.
    $publicTheme = trim((string)Settings::get('theme_color', ''));
    if ($publicTheme !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $publicTheme) && strcasecmp($publicTheme, '#07543C') !== 0):
        $publicPalette = Settings::palette($publicTheme);
    ?>
    <style id="brand-override">
        :root {
            --forest-950: <?= $e($publicPalette['950']) ?>;
            --forest-900: <?= $e($publicPalette['900']) ?>;
            --forest-800: <?= $e($publicPalette['800']) ?>;
            --forest-700: <?= $e($publicPalette['700']) ?>;
            --forest-100: <?= $e($publicPalette['100']) ?>;
            --forest-50: <?= $e($publicPalette['50']) ?>;
        }
    </style>
    <?php endif; ?>
    <?php if (!empty($jsonLd)): ?>
        <script nonce="<?= \App\Core\Csp::nonce() ?>" type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif; ?>
</head>
<body class="<?= $e($bodyClass) ?>">
<a class="skip-link" href="#main">Lewati ke konten utama</a>

<?php if ($maintenance): ?>
    <div class="maintenance-note" role="status">
        <span>Situs sedang dalam pemeliharaan. Beberapa bagian mungkin belum dapat diakses.</span>
    </div>
<?php endif; ?>



<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a class="site-brand" href="/" aria-label="<?= $e($schoolName) ?> - Beranda">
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
            <span class="brand-copy">
                <span class="brand-name"><?= $e($schoolName) ?></span>
                <span class="brand-sub"><?= $shortName !== '' ? $e($shortName) : 'Website resmi sekolah' ?></span>
            </span>
        </a>

        <nav class="main-nav" aria-label="Navigasi utama">
            <?php foreach ($mainNav as $item): ?>
                <?php $activeItem = $isActive($item); ?>
                <?php if (!empty($item['children'])): ?>
                    <div class="nav-drop <?= $activeItem ? 'is-active' : '' ?>">
                        <?php if (!empty($item['href'])): ?>
                            <a href="<?= $e($item['href']) ?>" class="nav-link <?= $activeItem ? 'is-active' : '' ?>"<?= $activeItem ? ' aria-current="page"' : '' ?>><?= $e($item['label']) ?></a>
                            <button type="button" class="nav-drop-toggle" aria-expanded="false" aria-haspopup="true" aria-label="Buka submenu <?= $e($item['label']) ?>">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                        <?php else: ?>
                            <button type="button" class="nav-link nav-drop-trigger" aria-expanded="false" aria-haspopup="true">
                                <?= $e($item['label']) ?>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                        <?php endif; ?>
                        <div class="nav-drop-menu">
                            <?php if (!empty($item['href'])): ?>
                                <a href="<?= $e($item['href']) ?>" class="drop-link drop-link-all">Semua <?= $e($item['label']) ?></a>
                            <?php endif; ?>
                            <?php foreach ($item['children'] as $child): ?>
                                <?php
                                $childPath = (string)$child['path'];
                                $childLabel = (string)$child['title'];
                                $isChildActive = $childPath === $currentPath;
                                ?>
                                <a href="<?= $e($childPath) ?>" class="drop-link <?= $isChildActive ? 'is-active' : '' ?>"<?= $isChildActive ? ' aria-current="page"' : '' ?>><?= $e($childLabel) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= $e($item['href']) ?>" class="nav-link <?= $activeItem ? 'is-active' : '' ?>"<?= $activeItem ? ' aria-current="page"' : '' ?>><?= $e($item['label']) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="header-actions">
            <button type="button" class="icon-button" data-search-open aria-label="Cari di situs" title="Cari">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            </button>
            <a href="<?= $e($portalHref) ?>" class="btn btn-outline btn-sm header-portal"><?= $e($portalLabel) ?></a>
            <a href="<?= $e($spmb['primary_href']) ?>" class="btn btn-primary btn-sm header-cta"><?= $e($spmb['primary_label']) ?></a>
            <button type="button" class="icon-button menu-toggle" data-menu-open aria-label="Buka menu" aria-controls="mobileDrawer" aria-expanded="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
</header>

<div class="search-panel" id="searchPanel" hidden>
    <div class="search-panel-inner container">
        <form action="/cari" method="get" class="search-form" role="search">
            <label for="siteSearch" class="sr-only">Kata kunci pencarian</label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="search" id="siteSearch" name="q" placeholder="Cari berita, halaman, atau informasi..." autocomplete="off">
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            <button type="button" class="icon-button" data-search-close aria-label="Tutup pencarian">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </form>
    </div>
</div>

<div class="drawer-scrim" id="drawerScrim" hidden></div>
<aside class="mobile-drawer" id="mobileDrawer" aria-hidden="true" aria-label="Menu seluler">
    <div class="drawer-head">
        <span class="drawer-title"><?= $e($schoolName) ?></span>
        <button type="button" class="icon-button" data-menu-close aria-label="Tutup menu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <nav class="drawer-nav" aria-label="Navigasi seluler">
        <?php foreach ($mainNav as $item): ?>
            <?php $activeItem = $isActive($item); ?>
            <?php if (empty($item['children'])): ?>
                <a href="<?= $e($item['href']) ?>" class="drawer-link <?= $activeItem ? 'is-active' : '' ?>"<?= $activeItem ? ' aria-current="page"' : '' ?>><?= $e($item['label']) ?></a>
            <?php else: ?>
                <?php if (!empty($item['href'])): ?>
                    <a href="<?= $e($item['href']) ?>" class="drawer-link <?= $activeItem ? 'is-active' : '' ?>"<?= $activeItem ? ' aria-current="page"' : '' ?>><?= $e($item['label']) ?></a>
                <?php else: ?>
                    <div class="drawer-group-title"><?= $e($item['label']) ?></div>
                <?php endif; ?>
                <div class="drawer-sub">
                    <?php foreach ($item['children'] as $child): ?>
                        <a href="<?= $e($child['path']) ?>"><?= $e($child['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <div class="drawer-actions">
        <a href="<?= $e($portalHref) ?>" class="btn btn-outline"><?= $e($portalLabel) ?></a>
        <a href="<?= $e($spmb['primary_href']) ?>" class="btn btn-primary"><?= $e($spmb['primary_label']) ?></a>
    </div>
</aside>

<main id="main">
    <?php if (!$isHome && !empty($breadcrumbs)): ?>
        <div class="breadcrumb-wrap">
            <div class="container">
                <nav class="breadcrumbs" aria-label="Breadcrumb">
                    <?php foreach ($breadcrumbs as $index => $crumb): ?>
                        <?php $isLast = $index === array_key_last($breadcrumbs); ?>
                        <?php if (!$isLast && !empty($crumb['href'])): ?>
                            <a href="<?= $e($crumb['href']) ?>"><?= $e($crumb['label']) ?></a>
                            <span aria-hidden="true">/</span>
                        <?php else: ?>
                            <span aria-current="page"><?= $e($crumb['label']) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            </div>
        </div>
    <?php endif; ?>

    <?= $content ?? '' ?>
</main>

<?php if ($flashSuccess !== null || $flashError !== null): ?>
    <div class="toast-stack" role="status" aria-live="polite">
        <?php if ($flashSuccess !== null): ?>
            <div class="toast toast-success">
                <span><?= $e($flashSuccess) ?></span>
                <button type="button" class="toast-close" aria-label="Tutup">&times;</button>
            </div>
        <?php endif; ?>
        <?php if ($flashError !== null): ?>
            <div class="toast toast-error">
                <span><?= $e($flashError) ?></span>
                <button type="button" class="toast-close" aria-label="Tutup">&times;</button>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<footer class="site-footer">
    <div class="container footer-top">
        <div class="footer-brand">
            <a href="/" class="footer-logo">
                <span class="brand-mark" aria-hidden="true">
                    <?php if ($logoPath !== ''): ?>
                        <img src="<?= $e(SchoolProfile::mediaUrl($logoPath)) ?>" alt="" loading="lazy" decoding="async">
                    <?php else: ?>
                        <svg viewBox="0 0 48 48" role="presentation">
                            <path d="M24 4 6 13v10c0 10.5 7.6 18.1 18 21 10.4-2.9 18-10.5 18-21V13L24 4Z" fill="none" stroke="currentColor" stroke-width="2.2"/>
                            <path d="M24 13v17M17 20h14M17 27h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                        </svg>
                    <?php endif; ?>
                </span>
                <span><?= $e($schoolName) ?></span>
            </a>
            <p class="footer-note">Website resmi sekolah. Informasi pada situs ini diterbitkan oleh pengelola sekolah.</p>
            <?php if ($address !== ''): ?>
                <p class="footer-contact"><?= $e($address) ?></p>
            <?php endif; ?>
            <?php if ($phone !== '' || $email !== ''): ?>
                <p class="footer-contact">
                    <?php if ($phone !== ''): ?><a href="tel:<?= $e(preg_replace('/[^0-9+]/', '', $phone) ?? $phone) ?>"><?= $e($phone) ?></a><?php endif; ?>
                    <?php if ($phone !== '' && $email !== ''): ?> &middot; <?php endif; ?>
                    <?php if ($email !== ''): ?><a href="mailto:<?= $e($email) ?>"><?= $e($email) ?></a><?php endif; ?>
                </p>
            <?php endif; ?>
            <?php if ($social !== []): ?>
                <div class="footer-social">
                    <?php foreach ($social as $network => $url): ?>
                        <a href="<?= $e($url) ?>" target="_blank" rel="noopener noreferrer"><?= $e(ucfirst((string)$network)) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="footer-col">
            <h2>Jelajahi</h2>
            <a href="/">Beranda</a>
            <a href="/profil">Profil Sekolah</a>
            <a href="/informasi">Informasi</a>
            <a href="/spmb">SPMB</a>
            <a href="/cbt">CBT</a>
            <a href="<?= $e($portalHref) ?>"><?= $e($portalLabel) ?></a>
        </div>

        <div class="footer-col">
            <h2>Informasi</h2>
            <a href="/berita">Berita</a>
            <a href="/pengumuman">Pengumuman</a>
            <a href="/agenda">Agenda</a>
            <a href="/prestasi">Prestasi</a>
            <a href="/galeri">Galeri</a>
            <a href="/faq">Tanya Jawab</a>
            <a href="/kontak">Kontak</a>
        </div>

        <div class="footer-col">
            <h2>SPMB</h2>
            <a href="/spmb">Informasi SPMB</a>
            <a href="/spmb/daftar">Pendaftaran</a>
            <a href="/spmb/status">Cek Status</a>
            <a href="/pengumuman">Pengumuman</a>
            <a href="/kontak">Bantuan</a>
        </div>
    </div>

    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= $e($schoolName) ?></span>
        <div class="footer-legal">
            <?php if (!empty($privacyPage)): ?>
                <a href="/kebijakan-privasi">Kebijakan Privasi</a>
            <?php endif; ?>
            <a href="/sitemap.xml">Peta Situs</a>
        </div>
    </div>
</footer>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js')
            .then((reg) => console.log('SW registered:', reg.scope))
            .catch((err) => console.log('SW registration failed:', err));
    });
}
</script>

<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/history-manager.js?v=20261209a"></script>
<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/app.js?v=20261211b" defer></script>
<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/site.js?v=20261209b" defer></script>
<?= $scripts ?? '' ?>
</body>
</html>
