<?php
/**
 * Halaman SPMB (penerimaan murid baru).
 *
 * @var array $spmb
 * @var string $ppdbTitle
 * @var string $ppdbInfo
 * @var array $requiredDocs
 * @var array $programs
 * @var array $faqs
 * @var array $announcements
 */

use App\Core\MenuHero;
use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$year = (string)($spmb['year'] ?? '');
$active = !empty($spmb['active']);
$period = (string)($spmb['period'] ?? '');
$primaryHref = (string)($spmb['primary_href'] ?? '/spmb/daftar');
$primaryLabel = (string)($spmb['primary_label'] ?? 'Daftar SPMB');
$secondaryHref = (string)($spmb['secondary_href'] ?? '/spmb/status');
$secondaryLabel = (string)($spmb['secondary_label'] ?? 'Cek Status Pendaftaran');
$nav = [
    'alur' => 'Alur pendaftaran',
    'syarat' => 'Syarat dan dokumen',
    'jadwal' => 'Jadwal',
    'program' => 'Program',
    'biaya' => 'Biaya',
    'pengumuman' => 'Pengumuman',
    'daftar-ulang' => 'Daftar ulang',
    'faq' => 'Tanya jawab',
];
?>

<section class="spmb-hero<?= MenuHero::has($hero ?? []) ? ' hero-photo' : '' ?>"<?= MenuHero::style($hero ?? []) ?>>
    <div class="container">
        <span class="eyebrow eyebrow-light">SPMB<?= $year !== '' ? ' ' . $e($year) : '' ?></span>
        <h1><?= $e($ppdbTitle !== '' ? $ppdbTitle : 'Penerimaan Murid Baru') ?></h1>
        <p class="lead">
            <?php if ($ppdbInfo !== ''): ?>
                <?= $e($ppdbInfo) ?>
            <?php else: ?>
                Halaman ini memuat informasi mengenai alur, syarat, jadwal, dan pendaftaran murid baru. Baca seluruh ketentuan sebelum mengisi formulir.
            <?php endif; ?>
        </p>
        <div class="hero-actions">
            <a href="<?= $e($primaryHref) ?>" class="btn btn-accent"><?= $e($primaryLabel) ?></a>
            <a href="<?= $e($secondaryHref) ?>" class="btn btn-outline"><?= $e($secondaryLabel) ?></a>
        </div>
        <p class="spmb-hero-note">
            <?= $e((string)$spmb['badge']) ?><?= $period !== '' ? '. Periode: ' . $e($period) : '' ?>.
        </p>
    </div>
</section>

<section class="section">
    <div class="container spmb-layout">
        <nav class="spmb-nav" aria-label="Bagian SPMB">
            <?php foreach ($nav as $anchor => $label): ?>
                <a href="#<?= $e($anchor) ?>"><?= $e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <div>
            <section class="spmb-section" id="alur">
                <h2>Alur pendaftaran</h2>
                <p>Pendaftaran dilakukan secara online. Ikuti tahapan berikut secara berurutan.</p>
                <div class="steps">
                    <div class="step">
                        <div>
                            <h3>Isi formulir pendaftaran</h3>
                            <p>Lengkapi data calon murid dan orang tua pada formulir resmi. Pastikan data sesuai dokumen.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div>
                            <h3>Unggah dokumen</h3>
                            <p>Unggah dokumen yang disyaratkan. Berkas yang tidak terbaca dapat memperlambat verifikasi.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div>
                            <h3>Verifikasi berkas</h3>
                            <p>Panitia memeriksa kelengkapan dan kesesuaian data. Pantau status pendaftaran secara berkala.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div>
                            <h3>Pengumuman seleksi</h3>
                            <p>Hasil seleksi diumumkan melalui kanal resmi sekolah dan halaman pengumuman.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div>
                            <h3>Daftar ulang</h3>
                            <p>Calon murid yang diterima melakukan daftar ulang sesuai ketentuan yang diumumkan sekolah.</p>
                        </div>
                    </div>
                </div>
                <div class="hero-actions">
                    <a href="<?= $e($primaryHref) ?>" class="btn btn-primary">Mulai pendaftaran</a>
                    <a href="<?= $e($secondaryHref) ?>" class="btn btn-outline">Cek status</a>
                </div>
            </section>

            <section class="spmb-section" id="syarat">
                <h2>Syarat dan dokumen</h2>
                <p>Dokumen yang wajib diunggah ditentukan oleh sekolah. Daftar berikut mengikuti pengaturan SPMB yang aktif.</p>
                <?php if ($requiredDocs !== []): ?>
                    <ul class="check-list">
                        <?php foreach ($requiredDocs as $doc): ?>
                            <li><?= $e($doc) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <ul class="check-list">
                        <li>Kartu Keluarga</li>
                        <li>Akta Kelahiran</li>
                        <li>Ijazah atau Surat Keterangan Lulus</li>
                        <li>Pas Foto</li>
                    </ul>
                    <div class="info-note">
                        Daftar di atas adalah dokumen umum. Sekolah dapat menetapkan dokumen tambahan. Konfirmasikan melalui kontak resmi sebelum mengunggah.
                    </div>
                <?php endif; ?>
            </section>

            <section class="spmb-section" id="jadwal">
                <h2>Jadwal SPMB</h2>
                <?php if ($period !== ''): ?>
                    <p>Periode pendaftaran: <strong><?= $e($period) ?></strong>. Status saat ini: <?= $active ? 'dibuka' : 'belum dibuka atau sudah ditutup' ?>.</p>
                <?php else: ?>
                    <p>Jadwal pendaftaran belum ditetapkan pada pengaturan situs. Pantau halaman pengumuman dan kanal resmi sekolah untuk tanggal terbaru.</p>
                <?php endif; ?>
                <div class="info-note">
                    Tanggal penting lain seperti verifikasi, seleksi, dan daftar ulang diumumkan melalui halaman pengumuman resmi sekolah.
                </div>
                <div class="hero-actions">
                    <a href="/pengumuman" class="btn btn-outline">Lihat pengumuman</a>
                </div>
            </section>

            <section class="spmb-section" id="program">
                <h2>Program</h2>
                <p>Program yang tersedia mengikuti data master sekolah. Pilihan program pada formulir mengacu pada daftar ini.</p>
                <?php if ($programs !== []): ?>
                    <div class="program-grid">
                        <?php foreach ($programs as $program): ?>
                            <div class="program-card">
                                <h3><?= $e((string)$program['name']) ?></h3>
                                <p>Kode program: <?= $e((string)$program['code']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Data program belum tersedia</h3>
                        <p>Pengelola sekolah belum menambahkan program pada master data. Hubungi sekolah untuk informasi program yang dibuka.</p>
                    </div>
                <?php endif; ?>
            </section>

            <section class="spmb-section" id="biaya">
                <h2>Biaya</h2>
                <p>Rincian biaya pendidikan, ketentuan pembayaran, dan keringanan disampaikan oleh sekolah melalui pengumuman resmi. Situs ini tidak menampilkan angka biaya yang belum diverifikasi.</p>
                <div class="info-note">
                    Untuk informasi biaya terbaru, hubungi kontak resmi sekolah atau lihat pengumuman SPMB yang diterbitkan.
                </div>
                <div class="hero-actions">
                    <a href="/kontak" class="btn btn-outline">Hubungi sekolah</a>
                    <a href="/pengumuman" class="btn btn-outline">Pengumuman SPMB</a>
                </div>
            </section>

            <section class="spmb-section" id="pengumuman">
                <h2>Pengumuman</h2>
                <?php if ($announcements !== []): ?>
                    <div class="agenda-list">
                        <?php foreach ($announcements as $item): ?>
                            <a class="agenda-item" href="/pengumuman/<?= $e((string)$item['slug']) ?>">
                                <span class="agenda-date">
                                    <strong><?= $e(SchoolProfile::formatDate((string)($item['published_at'] ?? $item['created_at'] ?? ''), 'd')) ?></strong>
                                    <span><?= $e(SchoolProfile::formatDate((string)($item['published_at'] ?? $item['created_at'] ?? ''), 'M')) ?></span>
                                </span>
                                <span class="agenda-copy">
                                    <h3><?= $e((string)$item['title']) ?></h3>
                                    <p><?= $e(SchoolProfile::formatDate((string)($item['published_at'] ?? $item['created_at'] ?? ''), 'j F Y')) ?></p>
                                </span>
                                <span class="agenda-arrow" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>Belum ada pengumuman SPMB yang diterbitkan. Pengumuman akan tampil di halaman ini setelah diterbitkan pengelola situs.</p>
                <?php endif; ?>
                <div class="hero-actions">
                    <a href="/pengumuman" class="btn btn-outline">Semua pengumuman</a>
                </div>
            </section>

            <section class="spmb-section" id="daftar-ulang">
                <h2>Daftar ulang</h2>
                <p>Calon murid yang dinyatakan diterima melakukan daftar ulang sesuai jadwal dan ketentuan yang diumumkan sekolah. Siapkan dokumen asli untuk verifikasi bila diminta.</p>
                <div class="info-note">
                    Ketentuan daftar ulang, termasuk tenggat waktu, diumumkan melalui halaman pengumuman resmi.
                </div>
                <div class="hero-actions">
                    <a href="/pengumuman" class="btn btn-primary">Lihat pengumuman daftar ulang</a>
                </div>
            </section>

            <section class="spmb-section" id="faq">
                <h2>Tanya jawab SPMB</h2>
                <?php if ($faqs !== []): ?>
                    <div class="faq-list">
                        <?php foreach ($faqs as $faq): ?>
                            <details class="faq-item">
                                <summary><?= $e((string)$faq['question']) ?></summary>
                                <div class="faq-answer"><?= $e((string)$faq['answer']) ?></div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>Belum ada tanya jawab SPMB yang diterbitkan. Lihat halaman <a href="/faq">tanya jawab</a> atau hubungi sekolah.</p>
                <?php endif; ?>
            </section>
        </div>
    </div>
</section>
