<?php
/**
 * Beranda website sekolah.
 *
 * @var array $profile
 * @var array $spmb
 * @var string $heroTitle
 * @var string $heroLead
 * @var string $welcome
 * @var array|null $welcomePage
 * @var array $news
 * @var array $announcements
 * @var array $agenda
 * @var array $gallery
 * @var array $faqs
 * @var array $programs
 * @var array $heroSlides
 */

use App\Core\SchoolProfile;
use App\Services\ContentSanitizer;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

$facts = [];
if (($profile['npsn'] ?? '') !== '') {
    $facts['NPSN'] = (string)$profile['npsn'];
}
if (($profile['accreditation'] ?? '') !== '') {
    $facts['Akreditasi'] = (string)$profile['accreditation'];
}
if (($profile['founded_year'] ?? '') !== '') {
    $facts['Tahun Berdiri'] = (string)$profile['founded_year'];
}
if (($profile['principal_name'] ?? '') !== '') {
    $facts['Kepala Sekolah'] = (string)$profile['principal_name'];
}

$welcomeText = ContentSanitizer::excerpt($welcome, 420);
$address = SchoolProfile::addressLine();
$latestAnnouncement = $announcements[0] ?? null;
$hasInformation = $news !== [] || $agenda !== [] || $announcements !== [];
$year = (string)($spmb['year'] ?? '');
$slideCount = count($heroSlides);

// Jaga kata terakhir (misalnya "Al-Mu'min") tetap utuh agar judul tidak
// terpotong di tanda hubung saat layar sempit.
$heroTitleWords = preg_split('/\s+/', trim((string)$heroTitle)) ?: [];
$heroTitleTail = count($heroTitleWords) > 1 ? (string)array_pop($heroTitleWords) : '';
$heroTitleHead = $heroTitleTail !== '' ? implode(' ', $heroTitleWords) : '';

// Eyebrow mengikuti tahun ajaran aktif dari Pengaturan (ppdb_year /
// academic_year_active), bukan teks statis yang harus diubah manual tiap tahun.
$heroEyebrow = $year !== '' ? 'Tahun Ajaran ' . $year : 'Website Resmi Sekolah';
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><?= $e($heroEyebrow) ?></span>
            <h1 class="hero-title">
                <?php if ($heroTitleTail !== ''): ?>
                    <?= $e($heroTitleHead) ?> <span class="hero-title-tail"><?= $e($heroTitleTail) ?></span>
                <?php else: ?>
                    <?= $e($heroTitle) ?>
                <?php endif; ?>
            </h1>
            <p class="hero-lead"><?= $e($heroLead) ?></p>

            <div class="hero-actions">
                <a href="<?= $e($spmb['primary_href']) ?>" class="btn btn-primary"><?= $e($spmb['primary_label']) ?></a>
                <a href="/profil" class="btn btn-outline">Kenali Sekolah</a>
            </div>

            <?php if ($address !== ''): ?>
                <div class="hero-footnote">
                    <span><?= $e($address) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="hero-media" data-hero-slider role="region" aria-roledescription="carousel" aria-label="Sorotan sekolah">
            <div class="hero-stage">
                <?php foreach ($heroSlides as $index => $slide): ?>
                    <?php $slideImg = trim((string)($slide['image'] ?? '')); ?>
                    <figure
                        class="hero-slide<?= $index === 0 ? ' is-active' : '' ?>"
                        data-slide
                        role="group"
                        aria-roledescription="slide"
                        aria-label="<?= $e(($index + 1) . ' dari ' . $slideCount) ?>"
                        <?= $index === 0 ? '' : 'aria-hidden="true"' ?>
                    >
                        <img
                            src="<?= $e($slideImg !== '' ? $slideImg : '/assets/img/hero/hero-informasi.svg') ?>"
                            alt="<?= $e($slide['alt']) ?>"
                            <?= $index === 0 ? 'fetchpriority="high" decoding="async"' : 'loading="lazy" decoding="async"' ?>
                            width="1200"
                            height="960"
                            onerror="this.onerror=null;this.src='/assets/img/hero/hero-informasi.svg';this.classList.add('is-fallback');"
                        >
                        <figcaption class="hero-slide-caption">
                            <span class="hero-slide-kicker"><?= $e($slide['kicker']) ?></span>
                            <h2><?= $e($slide['title']) ?></h2>
                            <?php if ($slide['text'] !== ''): ?>
                                <p><?= $e($slide['text']) ?></p>
                            <?php endif; ?>
                            <a class="hero-slide-link" href="<?= $e($slide['href']) ?>">
                                <?= $e($slide['cta']) ?>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>

            <?php if ($slideCount > 1): ?>
                <div class="hero-controls">
                    <div class="hero-dots" role="group" aria-label="Pilih slide">
                        <?php foreach ($heroSlides as $index => $slide): ?>
                            <button
                                type="button"
                                class="hero-dot<?= $index === 0 ? ' is-active' : '' ?>"
                                data-hero-dot="<?= $index ?>"
                                aria-label="Tampilkan slide <?= $index + 1 ?>: <?= $e($slide['title']) ?>"
                                <?= $index === 0 ? 'aria-current="true"' : '' ?>
                            ></button>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="hero-arrow" data-hero-prev aria-label="Slide sebelumnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                    </button>
                    <button type="button" class="hero-arrow" data-hero-next aria-label="Slide berikutnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <div class="hero-spmb<?= !empty($spmb['active']) ? ' is-open' : ' is-closed' ?>">
            <div class="hero-spmb-main">
                <span class="hero-spmb-label">
                    <span class="status-dot <?= !empty($spmb['active']) ? 'is-open' : 'is-closed' ?>" aria-hidden="true"></span>
                    SPMB <?= $e($year) ?>
                </span>
                <strong><?= $e($spmb['badge']) ?></strong>
            </div>

            <dl class="hero-spmb-meta">
                <div>
                    <dt>Periode</dt>
                    <dd><?= $spmb['period'] !== '' ? $e($spmb['period']) : 'Ikuti pengumuman resmi' ?></dd>
                </div>
            </dl>

            <div class="hero-spmb-actions">
                <a href="<?= $e($spmb['secondary_href']) ?>" class="btn btn-outline btn-sm"><?= $e($spmb['secondary_label']) ?></a>
            </div>
        </div>
    </div>
</section>

<?php if ($latestAnnouncement !== null): ?>
    <div class="container">
        <a class="announcement-strip" href="/pengumuman/<?= $e($latestAnnouncement['slug']) ?>">
            <span class="announcement-label">Pengumuman terbaru</span>
            <span class="announcement-title"><?= $e($latestAnnouncement['title']) ?></span>
            <span class="announcement-arrow" aria-hidden="true">&rarr;</span>
        </a>
    </div>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="quick-grid">
            <a class="quick-item" href="/spmb">
                <img class="quick-media" src="/assets/img/hero/hero-spmb.svg" alt="" loading="lazy" decoding="async" width="1200" height="640">
                <span class="quick-number">01</span>
                <strong>SPMB</strong>
                <span class="quick-desc">Alur, syarat, jadwal, dan pendaftaran murid baru.</span>
                <span class="quick-arrow" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </span>
            </a>
            <a class="quick-item" href="/cbt">
                <img class="quick-media" src="/assets/img/hero/hero-cbt.svg" alt="" loading="lazy" decoding="async" width="1200" height="640">
                <span class="quick-number">02</span>
                <strong>CBT</strong>
                <span class="quick-desc">Panduan dan pintu masuk ujian berbasis komputer.</span>
                <span class="quick-arrow" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </span>
            </a>
            <a class="quick-item" href="/berita">
                <img class="quick-media" src="/assets/img/hero/hero-informasi.svg" alt="" loading="lazy" decoding="async" width="1200" height="640">
                <span class="quick-number">03</span>
                <strong>Berita</strong>
                <span class="quick-desc">Kabar kegiatan dan informasi terbaru dari sekolah.</span>
                <span class="quick-arrow" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </span>
            </a>
            <a class="quick-item" href="/kontak">
                <img class="quick-media" src="/assets/img/hero/hero-kontak.svg" alt="" loading="lazy" decoding="async" width="1200" height="640">
                <span class="quick-number">04</span>
                <strong>Kontak</strong>
                <span class="quick-desc">Hubungi sekolah atau kirim pesan melalui formulir.</span>
                <span class="quick-arrow" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </span>
            </a>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container split">
        <div class="split-copy">
            <span class="eyebrow">Sekilas sekolah</span>
            <h2><?= $e((string)($profile['motto'] ?? '') !== '' ? $profile['motto'] : 'Profil dan identitas sekolah') ?></h2>
            <?php if ($welcomeText !== ''): ?>
                <p><?= $e($welcomeText) ?></p>
            <?php else: ?>
                <p>Halaman profil memuat sejarah, visi dan misi, sambutan kepala sekolah, struktur organisasi, fasilitas, dan kegiatan. Konten ditampilkan setelah diterbitkan oleh pengelola situs.</p>
            <?php endif; ?>
            <a href="<?= $welcomePage !== null ? $e((string)$welcomePage['path']) : '/profil' ?>" class="btn-link">
                <?= $welcomePage !== null ? 'Baca sambutan lengkap' : 'Lihat profil sekolah' ?>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            </a>
        </div>

        <?php if ($facts !== []): ?>
            <dl class="facts-strip">
                <?php foreach ($facts as $label => $value): ?>
                    <div class="fact">
                        <dt><?= $e($label) ?></dt>
                        <dd><?= $e($value) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        <?php else: ?>
            <aside class="aside-card" aria-label="Informasi resmi sekolah">
                <span class="eyebrow">Informasi resmi</span>
                <h3>Tautan penting sekolah</h3>
                <ul class="aside-links">
                    <li>
                        <a href="/profil">
                            <strong>Profil sekolah</strong>
                            <span>Sejarah, visi misi, struktur, dan fasilitas.</span>
                        </a>
                    </li>
                    <li>
                        <a href="/spmb">
                            <strong>SPMB</strong>
                            <span>Alur, syarat, jadwal, dan pendaftaran murid baru.</span>
                        </a>
                    </li>
                    <li>
                        <a href="/kontak">
                            <strong>Kontak</strong>
                            <span>Alamat resmi sekolah dan formulir pesan.</span>
                        </a>
                    </li>
                </ul>
            </aside>
        <?php endif; ?>
    </div>
</section>

<?php if ($programs !== []): ?>
    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Program</span>
                    <h2>Program yang tersedia</h2>
                    <p>Data program diambil dari master data sekolah. Hubungi sekolah untuk informasi kurikulum dan pilihan program.</p>
                </div>
            </div>
            <div class="hub-grid">
                <?php foreach (array_slice($programs, 0, 6) as $program): ?>
                    <a class="hub-card" href="/spmb#program">
                        <strong><?= $e((string)$program['name']) ?></strong>
                        <span>Kode program: <?= $e((string)$program['code']) ?></span>
                        <span class="hub-arrow">Lihat informasi SPMB &rarr;</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($news !== []): ?>
    <section class="section <?= $programs === [] ? '' : 'section-soft' ?>">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Informasi</span>
                    <h2>Berita terbaru</h2>
                    <p>Kabar kegiatan dan informasi resmi yang sudah diterbitkan sekolah.</p>
                </div>
                <a href="/berita" class="btn-link">Semua berita
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            </div>
            <div class="post-grid">
                <?php foreach (array_slice($news, 0, 3) as $post): ?>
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

<?php if ($agenda !== []): ?>
    <section class="section <?= $news !== [] ? 'section-soft' : '' ?>">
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
                <?php foreach (array_slice($agenda, 0, 4) as $item): ?>
                    <?php
                    $dateRaw = (string)($item['event_start'] ?? $item['published_at'] ?? '');
                    $ts = $dateRaw !== '' ? strtotime($dateRaw) : false;
                    $day = $ts !== false ? date('d', $ts) : '--';
                    $month = $ts !== false ? SchoolProfile::formatDate($dateRaw, 'M') : '';
                    ?>
                    <a class="agenda-item" href="/agenda/<?= $e($item['slug']) ?>">
                        <span class="agenda-date">
                            <strong><?= $e($day) ?></strong>
                            <span><?= $e($month) ?></span>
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

<?php if (!$hasInformation): ?>
    <section class="section">
        <div class="container">
            <div class="empty-state">
                <h3>Belum ada berita atau agenda yang diterbitkan</h3>
                <p>Informasi terbaru akan tampil di sini setelah pengelola situs menerbitkan berita, pengumuman, atau agenda. Sementara itu, Anda dapat melihat profil sekolah dan informasi SPMB.</p>
                <div class="hero-actions">
                    <a href="/profil" class="btn btn-outline">Lihat Profil</a>
                    <a href="/spmb" class="btn btn-primary">Informasi SPMB</a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="spmb-banner">
            <div class="spmb-banner-grid">
                <div>
                    <span class="eyebrow eyebrow-light">SPMB</span>
                    <h2><?= $year !== '' ? 'Penerimaan murid baru ' . $e($year) : 'Penerimaan murid baru' ?></h2>
                    <p><?= $e($spmb['badge']) ?>. Baca alur, syarat, dan jadwal sebelum mendaftar. Pendaftaran dilakukan secara online melalui formulir resmi sekolah.</p>
                    <div class="btn-row">
                        <a href="<?= $e($spmb['primary_href']) ?>" class="btn btn-accent"><?= $e($spmb['primary_label']) ?></a>
                        <a href="<?= $e($spmb['secondary_href']) ?>" class="btn btn-outline"><?= $e($spmb['secondary_label']) ?></a>
                    </div>
                </div>
                <div class="spmb-steps" aria-label="Alur SPMB">
                    <div class="spmb-step"><span>1</span><span>Isi formulir pendaftaran online</span></div>
                    <div class="spmb-step"><span>2</span><span>Unggah dokumen yang disyaratkan</span></div>
                    <div class="spmb-step"><span>3</span><span>Tunggu verifikasi berkas</span></div>
                    <div class="spmb-step"><span>4</span><span>Cek status dan pengumuman seleksi</span></div>
                    <div class="spmb-step"><span>5</span><span>Lakukan daftar ulang jika diterima</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($gallery !== []): ?>
    <section class="section section-soft">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Galeri</span>
                    <h2>Dokumentasi kegiatan</h2>
                    <p>Album foto yang sudah diterbitkan sekolah.</p>
                </div>
                <a href="/galeri" class="btn-link">Semua galeri
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            </div>
            <div class="gallery-grid">
                <?php foreach (array_slice($gallery, 0, 3) as $album): ?>
                    <?php $cover = trim((string)($album['cover_path'] ?? '')); ?>
                    <a class="gallery-card" href="/galeri/<?= $e($album['slug']) ?>">
                        <div class="card-cover">
                            <?php if ($cover !== ''): ?>
                                <img src="<?= $e(SchoolProfile::mediaUrl($cover)) ?>" alt="<?= $e((string)($album['cover_alt'] ?? '')) ?>" loading="lazy" decoding="async" width="800" height="600" onerror="this.onerror=null;this.style.display='none';var p=this.closest('.card-cover');if(p){p.querySelector('.media-placeholder-fallback')?.removeAttribute('hidden');}">                                <div class="media-placeholder media-placeholder-fallback" hidden><span>Foto belum tersedia</span></div>
                            <?php else: ?>
                                <div class="media-placeholder"><span>Foto belum tersedia</span></div>
                            <?php endif; ?>
                        </div>
                        <div class="gallery-card-body">
                            <h3><?= $e((string)$album['title']) ?></h3>
                            <p><?= $e(SchoolProfile::formatDate((string)($album['published_at'] ?? $album['created_at'] ?? ''), 'j F Y')) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($faqs !== []): ?>
    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Tanya jawab</span>
                    <h2>Pertanyaan seputar SPMB</h2>
                    <p>Jawaban singkat untuk pertanyaan yang sering diajukan.</p>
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

<section class="section section-soft">
    <div class="container contact-layout">
        <div class="contact-info">
            <div class="contact-intro">
                <span class="eyebrow">Kontak</span>
                <h2>Hubungi sekolah</h2>
                <p>Sampaikan pertanyaan tentang SPMB, layanan CBT, atau informasi sekolah. Pesan akan diterima pengelola situs dan ditindaklanjuti melalui kontak yang Anda cantumkan.</p>
                <div class="hero-actions">
                    <a href="/kontak#formulir" class="btn btn-primary">Tulis pesan</a>
                </div>
            </div>
        </div>
        <div class="contact-card">
            <h2>Kontak resmi</h2>
            <?php
            $contactRows = [];
            if ($address !== '') {
                $contactRows[] = ['label' => 'Alamat', 'value' => $address, 'href' => ''];
            }
            if (SchoolProfile::phone() !== '') {
                $contactRows[] = [
                    'label' => 'Telepon',
                    'value' => SchoolProfile::phone(),
                    'href' => 'tel:' . (preg_replace('/[^0-9+]/', '', SchoolProfile::phone()) ?? ''),
                ];
            }
            if (trim((string)($profile['email'] ?? '')) !== '') {
                $contactRows[] = [
                    'label' => 'Email',
                    'value' => (string)$profile['email'],
                    'href' => 'mailto:' . (string)$profile['email'],
                ];
            }
            if (SchoolProfile::whatsappUrl() !== '') {
                $contactRows[] = ['label' => 'WhatsApp', 'value' => 'Kirim pesan', 'href' => SchoolProfile::whatsappUrl()];
            }
            ?>
            <?php if ($contactRows !== []): ?>
                <ul class="contact-list">
                    <?php foreach ($contactRows as $row): ?>
                        <li>
                            <span class="contact-label"><?= $e($row['label']) ?></span>
                            <?php if ($row['href'] !== ''): ?>
                                <a href="<?= $e($row['href']) ?>"<?= str_starts_with($row['href'], 'http') ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= $e($row['value']) ?></a>
                            <?php else: ?>
                                <span><?= $e($row['value']) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="contact-note">Kontak resmi sekolah belum diisi pada pengaturan situs. Gunakan formulir pesan agar pengelola situs dapat menghubungi Anda kembali.</p>
            <?php endif; ?>
            <a href="/kontak" class="btn btn-outline btn-block">Buka halaman kontak</a>
        </div>
    </div>
</section>
