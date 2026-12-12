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
if (($profile['founded_year'] ?? '') !== '') {
    $facts['Tahun Berdiri'] = (string)$profile['founded_year'];
}
if (($profile['accreditation'] ?? '') !== '') {
    $facts['Akreditasi'] = (string)$profile['accreditation'];
}
if (($profile['npsn'] ?? '') !== '') {
    $facts['NPSN'] = (string)$profile['npsn'];
}
if (($profile['principal_name'] ?? '') !== '') {
    $facts['Kepala Sekolah'] = (string)$profile['principal_name'];
}

$welcomeText = ContentSanitizer::excerpt($welcome, 420);
$address = SchoolProfile::addressLine();
$latestAnnouncement = $announcements[0] ?? null;
$year = (string)($spmb['year'] ?? '');
$motto = trim((string)($profile['motto'] ?? ''));
$shortName = trim((string)($profile['short_name'] ?? '')) ?: SchoolProfile::name();

// Foto hero hanya dipakai bila galeri terbit benar-benar memiliki cover.
// Tanpa foto, hero memakai panel identitas tipografis, bukan ilustrasi lama.
$photoAlbums = array_values(array_filter($gallery, static function (array $album): bool {
    return trim((string)($album['cover_path'] ?? '')) !== ''
        && trim((string)($album['title'] ?? '')) !== '';
}));
$hasPhotoHero = $photoAlbums !== [] && $heroSlides !== [];
$slideCount = count($heroSlides);

// Program "Umum" tidak ditampilkan sebagai program pendidikan karena tidak
// memiliki deskripsi yang bermakna. Program nyata tetap tampil bila ada.
$programList = array_values(array_filter($programs, static function (array $program): bool {
    $code = strtoupper(trim((string)($program['code'] ?? '')));
    $name = strtoupper(trim((string)($program['name'] ?? '')));

    return $name !== '' && $code !== 'UMUM' && $name !== 'UMUM';
}));

$newsItems = array_slice($news, 0, 3);
$agendaItems = array_slice($agenda, 0, 4);
$galleryItems = array_slice($photoAlbums, 0, 3);

$heroEyebrow = $year !== '' ? 'SPMB ' . $year : 'Sekolah';
$heroStatus = (string)($spmb['period'] ?? '') !== ''
    ? 'Periode pendaftaran ' . $spmb['period']
    : (string)($spmb['badge'] ?? '');

// Paragraf pengganti hanya bila sambutan belum tersedia: disusun dari fakta
// resmi pada profil sekolah, tanpa klaim tambahan.
$identityText = $welcomeText;
if ($identityText === '') {
    $clauses = [];
    if (($profile['founded_year'] ?? '') !== '') {
        $clauses[] = 'berdiri sejak tahun ' . $profile['founded_year'];
    }
    $city = trim(implode(', ', array_filter([
        (string)($profile['city'] ?? ''),
        (string)($profile['province'] ?? ''),
    ])));
    if ($city !== '') {
        $clauses[] = 'berlokasi di ' . $city;
    }
    if (($profile['accreditation'] ?? '') !== '') {
        $clauses[] = 'terakreditasi ' . $profile['accreditation'];
    }
    if ($clauses !== []) {
        $lastClause = array_pop($clauses);
        $identityText = SchoolProfile::name() . ' '
            . ($clauses !== [] ? implode(', ', $clauses) . ', dan ' : '')
            . $lastClause . '.';
    }
}

$identityHref = $welcomePage !== null ? (string)$welcomePage['path'] : '/profil';
$identityLabel = $welcomePage !== null ? 'Baca sambutan lengkap' : 'Lihat profil sekolah';

$quickLinks = [
    [
        'label' => 'SPMB',
        'title' => 'Penerimaan murid baru',
        'desc' => 'Alur, syarat, jadwal, dan pendaftaran murid baru.',
        'href' => '/spmb',
    ],
    [
        'label' => 'CBT',
        'title' => 'Ujian berbasis komputer',
        'desc' => 'Panduan peserta dan pintu masuk ujian sesuai jadwal.',
        'href' => '/cbt',
    ],
    [
        'label' => 'Informasi',
        'title' => 'Berita dan agenda',
        'desc' => 'Kabar kegiatan dan agenda sekolah yang sudah terbit.',
        'href' => '/berita',
    ],
    [
        'label' => 'Kontak',
        'title' => 'Hubungi sekolah',
        'desc' => 'Alamat resmi dan formulir pesan untuk pengelola situs.',
        'href' => '/kontak',
    ],
];

$contactRows = [];
if ($address !== '') {
    $contactRows[] = ['label' => 'Alamat', 'value' => $address, 'href' => ''];
}
$mapsUrl = trim((string)($profile['maps_url'] ?? ''));
if ($mapsUrl !== '') {
    $contactRows[] = ['label' => 'Peta', 'value' => 'Lihat lokasi', 'href' => $mapsUrl];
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

$hasHeroPanel = $hasPhotoHero || $motto !== '' || $address !== '';
$hasUpdates = $newsItems !== [] || $agendaItems !== [];
?>

<section class="home-hero">
    <div class="container home-hero__grid<?= $hasHeroPanel ? '' : ' is-single' ?>">
        <div class="home-hero__copy">
            <p class="home-hero__eyebrow">
                <span class="status-dot <?= !empty($spmb['active']) ? 'is-open' : 'is-closed' ?>" aria-hidden="true"></span>
                <?= $e($heroEyebrow) ?>
            </p>

            <h1 class="home-hero__title"><?= $e($heroTitle) ?></h1>

            <p class="home-hero__lead"><?= $e($heroLead) ?></p>

            <div class="home-hero__actions">
                <a href="<?= $e($spmb['primary_href']) ?>" class="btn btn-primary"><?= $e($spmb['primary_label']) ?></a>
                <a href="/profil" class="btn btn-outline">Kenali sekolah</a>
            </div>

            <?php if ($heroStatus !== ''): ?>
                <p class="home-hero__status"><?= $e($heroStatus) ?></p>
            <?php endif; ?>
        </div>

        <?php if ($hasPhotoHero): ?>
            <div class="hero-media home-hero__media" data-hero-slider role="region" aria-roledescription="carousel" aria-label="Dokumentasi sekolah">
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
                                height="1500"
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
        <?php elseif ($motto !== '' || $address !== ''): ?>
            <aside class="home-hero__panel" aria-label="Identitas sekolah">
                <div>
                    <p class="home-hero__panel-label">Identitas sekolah</p>
                    <?php if ($motto !== ''): ?>
                        <p class="home-hero__motto"><?= $e($motto) ?></p>
                    <?php endif; ?>
                </div>
                <?php if ($address !== ''): ?>
                    <p class="home-hero__address"><?= $e($address) ?></p>
                <?php endif; ?>
            </aside>
        <?php endif; ?>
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

<nav class="home-index" aria-label="Akses cepat">
    <div class="container">
        <ul class="home-index__list">
            <?php foreach ($quickLinks as $link): ?>
                <li>
                    <a class="home-index__item" href="<?= $e($link['href']) ?>">
                        <span class="home-index__label"><?= $e($link['label']) ?></span>
                        <span class="home-index__title"><?= $e($link['title']) ?></span>
                        <span class="home-index__desc"><?= $e($link['desc']) ?></span>
                        <span class="home-index__arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</nav>

<section class="section home-identity">
    <div class="container home-identity__grid">
        <div class="home-identity__intro">
            <span class="eyebrow">Tentang sekolah</span>
            <?php if ($motto !== ''): ?>
                <p class="home-identity__motto"><?= $e($motto) ?></p>
            <?php else: ?>
                <h2 class="home-identity__title">Mengenal <?= $e($shortName) ?></h2>
            <?php endif; ?>
        </div>

        <div class="home-identity__body">
            <?php if ($motto !== ''): ?>
                <h2 class="home-identity__title">Mengenal <?= $e($shortName) ?></h2>
            <?php endif; ?>

            <?php if ($identityText !== ''): ?>
                <p class="home-identity__lead"><?= $e($identityText) ?></p>
            <?php endif; ?>

            <?php if ($facts !== []): ?>
                <dl class="home-identity__facts">
                    <?php foreach ($facts as $label => $value): ?>
                        <div>
                            <dt><?= $e($label) ?></dt>
                            <dd><?= $e($value) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>

            <a href="<?= $e($identityHref) ?>" class="btn-link">
                <?= $e($identityLabel) ?>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>
</section>

<?php if ($programList !== []): ?>
    <section class="section home-programs">
        <div class="container home-programs__grid">
            <div>
                <span class="eyebrow">Program</span>
                <h2>Program pendidikan</h2>
                <p class="home-programs__lead">Berikut program yang tercatat di data sekolah. Untuk informasi mengenai kurikulum dan pilihan program, silakan hubungi pihak sekolah.</p>
            </div>
            <ol class="home-programs__list">
                <?php foreach ($programList as $program): ?>
                    <li>
                        <a class="home-programs__item" href="/spmb#program">
                            <span class="home-programs__name"><?= $e((string)$program['name']) ?></span>
                            <span class="home-programs__arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>
<?php endif; ?>

<?php if ($galleryItems !== []): ?>
    <section class="section home-campus">
        <div class="container">
            <div class="home-updates__head">
                <div>
                    <span class="eyebrow">Kehidupan sekolah</span>
                    <h2>Dokumentasi sekolah</h2>
                </div>
                <a href="/galeri" class="btn-link">Semua galeri <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="home-campus__grid">
                <?php foreach ($galleryItems as $index => $album): ?>
                    <?php
                    $cover = trim((string)($album['cover_path'] ?? ''));
                    $albumTitle = (string)($album['title'] ?? '');
                    $albumAlt = trim((string)($album['cover_alt'] ?? '')) ?: $albumTitle;
                    ?>
                    <a class="home-campus__item<?= $index === 0 ? ' is-feature' : '' ?>" href="/galeri/<?= $e($album['slug']) ?>">
                        <span class="home-campus__media">
                            <img
                                src="<?= $e(SchoolProfile::mediaUrl($cover)) ?>"
                                alt="<?= $e($albumAlt) ?>"
                                loading="lazy"
                                decoding="async"
                                width="<?= $index === 0 ? '1500' : '800' ?>"
                                height="<?= $index === 0 ? '1000' : '600' ?>"
                                onerror="this.onerror=null;this.closest('.home-campus__item')?.remove();"
                            >
                        </span>
                        <span class="home-campus__caption">
                            <h3><?= $e($albumTitle) ?></h3>
                            <span><?= $e(SchoolProfile::formatDate((string)($album['published_at'] ?? $album['created_at'] ?? ''), 'j F Y')) ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($hasUpdates): ?>
    <section class="section home-updates">
        <div class="container">
            <?php if ($newsItems !== []): ?>
                <div class="home-updates__head">
                    <div>
                        <span class="eyebrow">Kabar sekolah</span>
                        <h2>Berita terbaru</h2>
                    </div>
                    <a href="/berita" class="btn-link">Semua berita <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="home-news__grid">
                    <?php foreach ($newsItems as $post): ?>
                        <?php
                        $prefix = '/berita';
                        $fallbackLabel = 'Berita';
                        require __DIR__ . '/_post-card.php';
                        ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($agendaItems !== []): ?>
                <div class="home-agenda">
                    <div class="home-updates__head">
                        <div>
                            <span class="eyebrow">Agenda</span>
                            <h2>Kegiatan terdekat</h2>
                        </div>
                        <a href="/agenda" class="btn-link">Semua agenda <span aria-hidden="true">&rarr;</span></a>
                    </div>
                    <div class="agenda-list">
                        <?php foreach ($agendaItems as $item): ?>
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
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<section class="home-admission" aria-labelledby="spmb-heading">
    <div class="container home-admission__grid">
        <div class="home-admission__copy">
            <span class="eyebrow eyebrow-light">SPMB <?= $e($year) ?></span>
            <h2 id="spmb-heading"><?= $year !== '' ? 'Penerimaan murid baru ' . $e($year) : 'Penerimaan murid baru' ?></h2>
            <p><?= $e($spmb['badge']) ?>. Baca alur, syarat, dan jadwal sebelum mendaftar. Pendaftaran dilakukan secara online melalui formulir resmi sekolah.</p>
            <div class="hero-actions">
                <a href="<?= $e($spmb['primary_href']) ?>" class="btn btn-accent"><?= $e($spmb['primary_label']) ?></a>
                <a href="<?= $e($spmb['secondary_href']) ?>" class="btn btn-outline"><?= $e($spmb['secondary_label']) ?></a>
            </div>
        </div>
        <ol class="home-admission__steps" aria-label="Alur SPMB">
            <li>Isi formulir pendaftaran online</li>
            <li>Unggah dokumen yang disyaratkan</li>
            <li>Tunggu verifikasi berkas</li>
            <li>Cek status dan pengumuman seleksi</li>
            <li>Lakukan daftar ulang jika diterima</li>
        </ol>
    </div>
</section>

<?php if ($faqs !== []): ?>
    <section class="section home-faq">
        <div class="container home-faq__grid">
            <div class="home-faq__intro">
                <span class="eyebrow">Tanya jawab</span>
                <h2>Pertanyaan seputar SPMB</h2>
                <p>Jawaban di bagian ini membantu calon murid dan orang tua yang ingin mengetahui hal-hal seputar penerimaan murid baru.</p>
                <a href="/faq" class="btn-link">Semua tanya jawab <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="faq-list home-faq__list">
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

<section class="home-contact">
    <div class="container home-contact__grid">
        <div class="home-contact__copy">
            <span class="eyebrow">Kontak</span>
            <h2>Hubungi sekolah</h2>
            <p>Sampaikan pertanyaan tentang SPMB, layanan CBT, atau informasi sekolah. Pengelola situs akan menindaklanjuti melalui kontak yang Anda cantumkan.</p>
            <div class="hero-actions">
                <a href="/kontak#formulir" class="btn btn-primary">Tulis pesan</a>
            </div>
        </div>

        <div class="home-contact__details">
            <?php if ($contactRows !== []): ?>
                <dl class="home-contact__list">
                    <?php foreach ($contactRows as $row): ?>
                        <div class="home-contact__row">
                            <dt><?= $e($row['label']) ?></dt>
                            <dd>
                                <?php if ($row['href'] !== ''): ?>
                                    <a href="<?= $e($row['href']) ?>"<?= str_starts_with($row['href'], 'http') ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= $e($row['value']) ?></a>
                                <?php else: ?>
                                    <?= $e($row['value']) ?>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            <?php else: ?>
                <p class="home-contact__note">Kontak resmi sekolah belum diisi pada pengaturan situs. Gunakan formulir pesan agar pengelola situs dapat menghubungi Anda kembali.</p>
            <?php endif; ?>
            <a href="/kontak" class="btn-link">Buka halaman kontak <span aria-hidden="true">&rarr;</span></a>
        </div>
    </div>
</section>
