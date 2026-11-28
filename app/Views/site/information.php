<?php
/**
 * Halaman ringkasan informasi: berita, pengumuman, agenda, galeri.
 *
 * @var array $news
 * @var array $announcements
 * @var array $agenda
 * @var array $gallery
 * @var array $faqs
 */

use App\Core\MenuHero;
use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$hasContent = $news !== [] || $announcements !== [] || $agenda !== [] || $gallery !== [];
?>

<section class="page-hero<?= MenuHero::has($hero ?? []) ? ' hero-photo' : '' ?>"<?= MenuHero::style($hero ?? []) ?>>
    <div class="container">
        <span class="eyebrow">Informasi</span>
        <h1>Kabar dan kegiatan sekolah</h1>
        <p class="lead">Berita, pengumuman, agenda, dan dokumentasi kegiatan yang diterbitkan oleh sekolah. Konten hanya tampil setelah diterbitkan pengelola situs.</p>
        <div class="hero-actions">
            <a href="/berita" class="btn btn-primary">Berita</a>
            <a href="/pengumuman" class="btn btn-outline">Pengumuman</a>
            <a href="/agenda" class="btn btn-outline">Agenda</a>
            <a href="/galeri" class="btn btn-outline">Galeri</a>
        </div>
    </div>
</section>

<?php if ($agenda !== []): ?>
    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Agenda</span>
                    <h2>Kegiatan terdekat</h2>
                    <p>Jadwal kegiatan sekolah yang sudah diterbitkan.</p>
                </div>
                <a href="/agenda" class="btn-link">Semua agenda
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            </div>
            <div class="agenda-list">
                <?php foreach ($agenda as $item): ?>
                    <?php
                    $dateRaw = (string)($item['event_start'] ?? $item['published_at'] ?? '');
                    $ts = $dateRaw !== '' ? strtotime($dateRaw) : false;
                    ?>
                    <a class="agenda-item" href="/agenda/<?= $e((string)$item['slug']) ?>">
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
        </div>
    </section>
<?php endif; ?>

<?php if ($news !== []): ?>
    <section class="section <?= $agenda !== [] ? 'section-soft' : '' ?>">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Berita</span>
                    <h2>Berita terbaru</h2>
                    <p>Kabar kegiatan dan informasi resmi sekolah.</p>
                </div>
                <a href="/berita" class="btn-link">Semua berita
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            </div>
            <div class="post-grid">
                <?php foreach ($news as $post): ?>
                    <?php
                    $prefix = '/berita';
                    $fallbackLabel = 'Berita';
                    require __DIR__ . '/_post-card.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($announcements !== []): ?>
    <section class="section <?= ($agenda !== [] || $news !== []) ? '' : 'section-soft' ?>">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Pengumuman</span>
                    <h2>Pengumuman resmi</h2>
                    <p>Informasi penting yang perlu diketahui murid, orang tua, dan masyarakat.</p>
                </div>
                <a href="/pengumuman" class="btn-link">Semua pengumuman
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            </div>
            <div class="post-grid cols-2">
                <?php foreach (array_slice($announcements, 0, 2) as $post): ?>
                    <?php
                    $prefix = '/pengumuman';
                    $fallbackLabel = 'Pengumuman';
                    require __DIR__ . '/_post-card.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!$hasContent): ?>
    <section class="section">
        <div class="container">
            <div class="empty-state">
                <h3>Belum ada konten yang diterbitkan</h3>
                <p>Berita, pengumuman, agenda, dan galeri akan tampil di sini setelah pengelola situs menerbitkannya. Sementara itu, lihat profil sekolah dan informasi SPMB.</p>
                <div class="hero-actions">
                    <a href="/profil" class="btn btn-outline">Lihat Profil</a>
                    <a href="/spmb" class="btn btn-primary">Informasi SPMB</a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($faqs !== []): ?>
    <section class="section section-soft">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Tanya jawab</span>
                    <h2>Pertanyaan yang sering diajukan</h2>
                </div>
                <a href="/faq" class="btn-link">Semua tanya jawab
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            </div>
            <div class="faq-list">
                <?php foreach ($faqs as $faq): ?>
                    <details class="faq-item">
                        <summary><?= $e((string)$faq['question']) ?></summary>
                        <div class="faq-answer"><?= $e((string)$faq['answer']) ?></div>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
