<?php
/**
 * Kartu konten (berita, pengumuman, agenda, galeri).
 *
 * @var array $post
 * @var string $prefix
 * @var string $fallbackLabel
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$cover = trim((string)($post['cover_path'] ?? ''));
$title = (string)($post['title'] ?? '');
$slug = (string)($post['slug'] ?? '');
$category = trim((string)($post['category_name'] ?? ''));
$date = \App\Core\SchoolProfile::formatDate((string)($post['published_at'] ?? $post['created_at'] ?? ''), 'j F Y');
$excerpt = trim((string)($post['excerpt'] ?? ''));
if ($excerpt === '') {
    $excerpt = \App\Services\ContentSanitizer::excerpt((string)($post['body'] ?? ''), 150);
}
$url = $prefix . '/' . $slug;
$label = $category !== '' ? $category : ($fallbackLabel ?? 'Informasi');
?>
<a class="post-card" href="<?= $e($url) ?>">
    <div class="card-cover">
        <?php if ($cover !== ''): ?>
            <img src="<?= $e(\App\Core\SchoolProfile::mediaUrl($cover)) ?>" alt="<?= $e((string)($post['cover_alt'] ?? '')) ?>" loading="lazy">
        <?php else: ?>
            <div class="media-placeholder"><span>Foto belum tersedia</span></div>
        <?php endif; ?>
    </div>
    <div class="post-body">
        <div class="post-meta">
            <span class="tag"><?= $e($label) ?></span>
            <?php if ($date !== ''): ?>
                <span class="sep" aria-hidden="true"></span>
                <time datetime="<?= $e((string)($post['published_at'] ?? $post['created_at'] ?? '')) ?>"><?= $e($date) ?></time>
            <?php endif; ?>
        </div>
        <h3><?= $e($title) ?></h3>
        <?php if ($excerpt !== ''): ?>
            <p><?= $e($excerpt) ?></p>
        <?php endif; ?>
        <span class="post-more">Baca selengkapnya &rarr;</span>
    </div>
</a>
