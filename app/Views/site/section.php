<?php
/**
 * Halaman hub untuk sekelompok halaman (Profil, Informasi).
 *
 * @var string $eyebrow
 * @var string $heading
 * @var string $lead
 * @var array $pages
 * @var array $breadcrumbs
 */

use App\Core\MenuHero;
use App\Services\ContentSanitizer;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>

<section class="page-hero<?= MenuHero::has($hero ?? []) ? ' hero-photo' : '' ?>"<?= MenuHero::style($hero ?? []) ?>>
    <div class="container">
        <span class="eyebrow"><?= $e($eyebrow) ?></span>
        <h1><?= $e($heading) ?></h1>
        <p class="lead"><?= $e($lead) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($pages === []): ?>
            <div class="empty-state">
                <h3>Belum ada halaman yang diterbitkan</h3>
                <p>Pengelola situs belum menerbitkan halaman pada bagian ini. Silakan kembali lagi atau hubungi sekolah untuk informasi lebih lanjut.</p>
                <div class="hero-actions">
                    <a href="/kontak" class="btn btn-outline">Hubungi Sekolah</a>
                    <a href="/" class="btn btn-primary">Kembali ke Beranda</a>
                </div>
            </div>
        <?php else: ?>
            <div class="hub-grid">
                <?php foreach ($pages as $item): ?>
                    <?php
                    $excerpt = ContentSanitizer::excerpt((string)($item['body'] ?? ''), 160);
                    if ($excerpt === '') {
                        $excerpt = trim((string)($item['subtitle'] ?? ''));
                    }
                    ?>
                    <a class="hub-card" href="<?= $e((string)$item['path']) ?>">
                        <strong><?= $e((string)$item['title']) ?></strong>
                        <?php if ($excerpt !== ''): ?>
                            <span><?= $e($excerpt) ?></span>
                        <?php endif; ?>
                        <span class="hub-arrow">Baca halaman &rarr;</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
