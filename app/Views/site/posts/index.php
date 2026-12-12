<?php
/**
 * Daftar konten untuk satu jenis (berita, pengumuman, agenda, prestasi, galeri).
 *
 * @var array $pagination
 * @var array $categories
 * @var string $label
 * @var string $prefix
 * @var string $category
 * @var string $search
 * @var bool $isAgenda
 */

use App\Core\MenuHero;
use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$items = $pagination['data'] ?? [];
$total = (int)($pagination['total'] ?? 0);
$isGallery = $prefix === '/galeri';
?>

<section class="page-hero<?= MenuHero::has($hero ?? []) ? ' hero-photo' : '' ?>"<?= MenuHero::style($hero ?? []) ?>>
    <div class="container">
        <span class="eyebrow">Informasi</span>
        <h1><?= $e($label) ?></h1>
        <p class="lead">
            <?php if ($isAgenda): ?>
                Jadwal kegiatan sekolah yang sudah diterbitkan. Urutan ditampilkan dari kegiatan terdekat.
            <?php elseif ($isGallery): ?>
                Album dokumentasi kegiatan sekolah yang sudah diterbitkan.
            <?php else: ?>
                Daftar <?= $e(mb_strtolower($label)) ?> resmi yang diterbitkan oleh sekolah.
            <?php endif; ?>
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form method="get" action="<?= $e($prefix) ?>" class="filter-row" role="search">
            <div class="field">
                <label for="filterSearch" class="sr-only">Cari <?= $e(mb_strtolower($label)) ?></label>
                <input type="search" id="filterSearch" name="cari" value="<?= $e($search) ?>" placeholder="Cari <?= $e(mb_strtolower($label)) ?>...">
            </div>
            <?php if ($categories !== [] && !$isAgenda): ?>
                <div class="field">
                    <label for="filterCategory" class="sr-only">Kategori</label>
                    <select id="filterCategory" name="kategori">
                        <option value="">Semua kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $e((string)$cat['slug']) ?>" <?= (string)$cat['slug'] === $category ? 'selected' : '' ?>>
                                <?= $e((string)$cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary">Terapkan</button>
            <?php if ($search !== '' || $category !== ''): ?>
                <a href="<?= $e($prefix) ?>" class="btn-link">Reset</a>
            <?php endif; ?>
        </form>

        <?php if ($items === []): ?>
            <div class="empty-state">
                <h3>Belum ada <?= $e(mb_strtolower($label)) ?></h3>
                <p>
                    <?php if ($search !== '' || $category !== ''): ?>
                        Tidak ada hasil yang cocok dengan filter Anda. Coba kata kunci lain atau reset filter.
                    <?php else: ?>
                        Pengelola situs belum menerbitkan konten ini. Konten akan tampil di sini setelah diterbitkan.
                    <?php endif; ?>
                </p>
                <div class="hero-actions">
                    <?php if ($search !== '' || $category !== ''): ?>
                        <a href="<?= $e($prefix) ?>" class="btn btn-outline">Reset filter</a>
                    <?php endif; ?>
                    <a href="/informasi" class="btn btn-primary">Kembali ke Informasi</a>
                </div>
            </div>
        <?php elseif ($isAgenda): ?>
            <div class="agenda-list">
                <?php foreach ($items as $item): ?>
                    <?php
                    $dateRaw = (string)($item['event_start'] ?? $item['published_at'] ?? '');
                    $ts = $dateRaw !== '' ? strtotime($dateRaw) : false;
                    ?>
                    <a class="agenda-item" href="<?= $e($prefix . '/' . $item['slug']) ?>">
                        <span class="agenda-date">
                            <strong><?= $ts !== false ? date('d', $ts) : '--' ?></strong>
                            <span><?= $ts !== false ? SchoolProfile::formatDate($dateRaw, 'M') : '' ?></span>
                        </span>
                        <span class="agenda-copy">
                            <h3><?= $e((string)$item['title']) ?></h3>
                            <p>
                                <?= $e(SchoolProfile::formatDate($dateRaw, 'j F Y')) ?>
                                <?php if (trim((string)($item['location'] ?? '')) !== ''): ?>
                                    &middot; <?= $e((string)$item['location']) ?>
                                <?php endif; ?>
                            </p>
                        </span>
                        <span class="agenda-arrow" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php elseif ($isGallery): ?>
            <div class="gallery-grid">
                <?php foreach ($items as $item): ?>
                    <?php $cover = trim((string)($item['cover_path'] ?? '')); ?>
                    <a class="gallery-card" href="<?= $e($prefix . '/' . $item['slug']) ?>">
                        <div class="card-cover">
                            <?php if ($cover !== ''): ?>
                                <img src="<?= $e(SchoolProfile::mediaUrl($cover)) ?>" alt="<?= $e((string)($item['cover_alt'] ?? '')) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="media-placeholder"><span>Foto belum tersedia</span></div>
                            <?php endif; ?>
                        </div>
                        <div class="gallery-card-body">
                            <h3><?= $e((string)$item['title']) ?></h3>
                            <p><?= $e(SchoolProfile::formatDate((string)($item['published_at'] ?? $item['created_at'] ?? ''), 'j F Y')) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="post-grid">
                <?php foreach ($items as $post): ?>
                    <?php
                    $fallbackLabel = $label;
                    require __DIR__ . '/../_post-card.php';
                    ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($total > 0): ?>
            <?php
            $baseUrl = $prefix;
            $query = array_filter([
                'cari' => $search,
                'kategori' => $category,
            ], static fn($value): bool => $value !== '');
            include __DIR__ . '/../_pagination.php';
            ?>
        <?php endif; ?>

        <?php if (!empty($pagination['total'])): ?>
            <p class="result-count">Menampilkan <?= count($items) ?> dari <?= (int)$pagination['total'] ?> <?= $e(mb_strtolower($label)) ?>.</p>
        <?php endif; ?>
    </div>
</section>
