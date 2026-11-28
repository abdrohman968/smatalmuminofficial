<?php
/**
 * Halaman statis dari tabel pages.
 *
 * @var array $page
 * @var array $profilePages
 * @var array $informationPages
 */

use App\Core\MenuHero;
use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$subtitle = trim((string)($page['subtitle'] ?? ''));
$body = (string)($page['body'] ?? '');
$updatedAt = trim((string)($page['updated_at'] ?? ''));
$parentPath = '/' . trim(str_replace('\\', '/', dirname((string)$page['path'])), '/');
$siblings = $parentPath === '/profil'
    ? $profilePages
    : ($parentPath === '/informasi' ? $informationPages : []);
?>

<section class="page-hero<?= MenuHero::has($hero ?? []) ? ' hero-photo' : '' ?>"<?= MenuHero::style($hero ?? []) ?>>
    <div class="container">
        <span class="eyebrow"><?= $e($parentPath === '/profil' ? 'Profil sekolah' : ($parentPath === '/informasi' ? 'Informasi sekolah' : 'Halaman')) ?></span>
        <h1><?= $e((string)$page['title']) ?></h1>
        <?php if ($subtitle !== ''): ?>
            <p class="lead"><?= $e($subtitle) ?></p>
        <?php endif; ?>
        <?php if ($updatedAt !== ''): ?>
            <p class="meta">
                <span>Diperbarui <?= $e(SchoolProfile::formatDate($updatedAt, 'j F Y')) ?></span>
            </p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container content-layout">
        <article class="content-main prose">
            <?php if (trim($body) !== ''): ?>
                <?= $body ?>
            <?php else: ?>
                <div class="empty-state">
                    <h3>Isi halaman belum tersedia</h3>
                    <p>Halaman ini sudah diterbitkan, tetapi isinya belum diisi oleh pengelola situs.</p>
                </div>
            <?php endif; ?>
        </article>

        <aside aria-label="Halaman terkait">
            <?php if ($siblings !== []): ?>
                <div class="side-card">
                    <h2>Halaman lain</h2>
                    <div class="side-links">
                        <?php foreach ($siblings as $sibling): ?>
                            <a href="<?= $e((string)$sibling['path']) ?>" class="<?= (string)$sibling['path'] === (string)$page['path'] ? 'is-active' : '' ?>">
                                <?= $e((string)$sibling['title']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="side-card">
                <h2>Butuh bantuan?</h2>
                <p class="side-note">Sampaikan pertanyaan kepada pengelola sekolah melalui halaman kontak atau layanan SPMB.</p>
                <a href="/kontak" class="btn btn-outline btn-block">Hubungi Sekolah</a>
            </div>
        </aside>
    </div>
</section>
