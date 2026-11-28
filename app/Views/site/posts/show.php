<?php
/**
 * Detail satu konten.
 *
 * @var array $post
 * @var array $related
 * @var string $label
 * @var string $prefix
 * @var bool $isAgenda
 */

use App\Core\SchoolProfile;
use App\Services\ContentSanitizer;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$cover = trim((string)($post['cover_path'] ?? ''));
$body = (string)($post['body'] ?? '');
$publishedAt = (string)($post['published_at'] ?? $post['created_at'] ?? '');
$category = trim((string)($post['category_name'] ?? ''));
$excerpt = trim((string)($post['excerpt'] ?? ''));
if ($excerpt === '') {
    $excerpt = ContentSanitizer::excerpt($body, 200);
}
$eventStart = trim((string)($post['event_start'] ?? ''));
$eventEnd = trim((string)($post['event_end'] ?? ''));
$location = trim((string)($post['location'] ?? ''));
$isGallery = $prefix === '/galeri';
?>

<section class="page-hero">
    <div class="container">
        <span class="eyebrow"><?= $e($category !== '' ? $category : $label) ?></span>
        <h1><?= $e((string)$post['title']) ?></h1>
        <?php if ($excerpt !== ''): ?>
            <p class="lead"><?= $e($excerpt) ?></p>
        <?php endif; ?>
        <p class="meta">
            <span><?= $e($label) ?></span>
            <?php if ($publishedAt !== ''): ?>
                <span>Diterbitkan <?= $e(SchoolProfile::formatDate($publishedAt, 'j F Y')) ?></span>
            <?php endif; ?>
            <?php if ($isAgenda && $eventStart !== ''): ?>
                <span>Kegiatan <?= $e(SchoolProfile::formatDate($eventStart, 'j F Y')) ?><?= $eventEnd !== '' ? ' sampai ' . $e(SchoolProfile::formatDate($eventEnd, 'j F Y')) : '' ?></span>
            <?php endif; ?>
            <?php if ($location !== ''): ?>
                <span><?= $e($location) ?></span>
            <?php endif; ?>
        </p>
        <?php if ($cover !== ''): ?>
            <div class="page-cover">
                <img src="<?= $e(SchoolProfile::mediaUrl($cover)) ?>" alt="<?= $e((string)($post['cover_alt'] ?? '')) ?>">
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container content-layout">
        <article class="content-main prose">
            <?php if (trim($body) !== ''): ?>
                <?= $body ?>
            <?php elseif ($excerpt !== ''): ?>
                <p><?= $e($excerpt) ?></p>
            <?php else: ?>
                <div class="empty-state">
                    <h3>Isi konten belum tersedia</h3>
                    <p>Konten ini sudah diterbitkan, tetapi isinya belum diisi oleh pengelola situs.</p>
                </div>
            <?php endif; ?>

            <hr>
            <p class="side-note">
                <a href="<?= $e($prefix) ?>">&larr; Kembali ke daftar <?= $e(mb_strtolower($label)) ?></a>
            </p>
        </article>

        <aside aria-label="Konten terkait">
            <?php if ($related !== []): ?>
                <div class="side-card">
                    <h2><?= $e($label) ?> lainnya</h2>
                    <div class="side-links">
                        <?php foreach ($related as $item): ?>
                            <a href="<?= $e($prefix . '/' . $item['slug']) ?>"><?= $e((string)$item['title']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="side-card">
                <h2>Tautan cepat</h2>
                <div class="side-links">
                    <a href="/informasi">Semua informasi</a>
                    <a href="/spmb">Informasi SPMB</a>
                    <a href="/kontak">Hubungi sekolah</a>
                </div>
            </div>
        </aside>
    </div>
</section>
