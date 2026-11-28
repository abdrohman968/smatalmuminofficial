<?php
/**
 * Halaman tanya jawab.
 *
 * @var array $groups
 */

use App\Core\MenuHero;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$hasAny = false;
foreach ($groups as $items) {
    if ($items !== []) {
        $hasAny = true;
        break;
    }
}
?>

<section class="page-hero<?= MenuHero::has($hero ?? []) ? ' hero-photo' : '' ?>"<?= MenuHero::style($hero ?? []) ?>>
    <div class="container">
        <span class="eyebrow">Bantuan</span>
        <h1>Tanya jawab</h1>
        <p class="lead">Jawaban singkat untuk pertanyaan yang sering diajukan tentang sekolah, SPMB, dan layanan CBT. Jika pertanyaan Anda belum terjawab, hubungi sekolah melalui halaman kontak.</p>
    </div>
</section>

<section class="section">
    <div class="container narrow">
        <?php if (!$hasAny): ?>
            <div class="empty-state">
                <h3>Belum ada pertanyaan yang diterbitkan</h3>
                <p>Pengelola situs belum menambahkan tanya jawab. Silakan hubungi sekolah untuk pertanyaan langsung.</p>
                <a href="/kontak" class="btn btn-primary">Hubungi Sekolah</a>
            </div>
        <?php else: ?>
            <?php foreach ($groups as $groupLabel => $items): ?>
                <?php if ($items === []) { continue; } ?>
                <div class="faq-group">
                    <h2><?= $e($groupLabel) ?></h2>
                    <div class="faq-list">
                        <?php foreach ($items as $faq): ?>
                            <details class="faq-item">
                                <summary><?= $e((string)$faq['question']) ?></summary>
                                <div class="faq-answer"><?= $e((string)$faq['answer']) ?></div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<section class="section section-soft">
    <div class="container narrow section-cta">
        <span class="eyebrow">Masih ada pertanyaan?</span>
        <h2>Hubungi pengelola sekolah</h2>
        <p>Kirim pesan melalui formulir kontak. Sertakan pertanyaan yang jelas agar dapat ditindaklanjuti.</p>
        <div class="hero-actions">
            <a href="/kontak" class="btn btn-primary">Buka halaman kontak</a>
            <a href="/spmb" class="btn btn-outline">Informasi SPMB</a>
        </div>
    </div>
</section>
