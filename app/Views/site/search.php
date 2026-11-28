<?php
/**
 * Hasil pencarian situs.
 *
 * @var string $query
 * @var array $results
 */

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$count = count($results);
?>

<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Pencarian</span>
        <h1>Cari di situs</h1>
        <form action="/cari" method="get" role="search" class="search-page-form">
            <div class="field">
                <label for="q" class="sr-only">Kata kunci</label>
                <input type="search" id="q" name="q" value="<?= $e($query) ?>" placeholder="Masukkan kata kunci..." autofocus>
            </div>
            <div class="hero-actions">
                <button type="submit" class="btn btn-primary">Cari</button>
                <?php if ($query !== ''): ?>
                    <a href="/cari" class="btn-link">Bersihkan</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<section class="section">
    <div class="container narrow">
        <?php if ($query === ''): ?>
            <p class="text-muted">Masukkan minimal dua karakter untuk mulai mencari halaman, berita, pengumuman, agenda, dan tanya jawab.</p>
        <?php elseif (mb_strlen($query) < 2): ?>
            <div class="empty-state">
                <h3>Kata kunci terlalu pendek</h3>
                <p>Masukkan minimal dua karakter agar pencarian dapat dijalankan.</p>
            </div>
        <?php elseif ($count === 0): ?>
            <div class="empty-state">
                <h3>Tidak ada hasil untuk "<?= $e($query) ?>"</h3>
                <p>Coba kata kunci lain yang lebih umum, atau jelajahi halaman profil, informasi, dan SPMB.</p>
                <div class="hero-actions">
                    <a href="/informasi" class="btn btn-outline">Lihat Informasi</a>
                    <a href="/profil" class="btn btn-primary">Lihat Profil</a>
                </div>
            </div>
        <?php else: ?>
            <p class="result-summary"><?= $count ?> hasil untuk "<?= $e($query) ?>".</p>
            <div class="result-list result-list-spaced">
                <?php foreach ($results as $result): ?>
                    <article class="result-item">
                        <span class="kind"><?= $e((string)$result['kind']) ?></span>
                        <h2><a href="<?= $e((string)$result['url']) ?>"><?= $e((string)$result['title']) ?></a></h2>
                        <?php if (trim((string)$result['excerpt']) !== ''): ?>
                            <p><?= $e((string)$result['excerpt']) ?></p>
                        <?php endif; ?>
                        <?php if (trim((string)$result['date']) !== ''): ?>
                            <span class="date"><?= $e((string)$result['date']) ?></span>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
