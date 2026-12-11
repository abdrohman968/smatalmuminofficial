<?php
/**
 * Halaman publik program Tasmi'.
 *
 * @var array $stats
 * @var array $schedules
 * @var array|null $user
 *
 * Angka pada halaman ini hanya berasal dari setoran berstatus verified.
 * Bila belum ada data, halaman menyatakan apa adanya, bukan menampilkan
 * contoh angka.
 */

use App\Core\MenuHero;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$portalHref = $user ? ((($user['role'] ?? '') === 'student') ? '/student/tasmi' : '/admin/tasmi') : '/login';
$portalLabel = $user ? 'Buka portal tasmi' : 'Masuk portal siswa';
$hasStats = (int)($stats['verified'] ?? 0) > 0;
?>

<section class="page-hero<?= MenuHero::has($hero ?? []) ? ' hero-photo' : '' ?>"<?= MenuHero::style($hero ?? []) ?>>
    <div class="container">
        <span class="eyebrow">Program Tahfiz</span>
        <h1>Tasmi' Al-Qur'an</h1>
        <p class="lead">
            Tasmi' adalah kegiatan menyetorkan hafalan Al-Qur'an di hadapan guru untuk dinilai.
            Halaman ini memuat penjelasan program, jadwal kegiatan yang sudah dipublikasikan,
            dan capaian hafalan yang sudah diverifikasi guru.
        </p>
        <div class="hero-actions">
            <a href="#jadwal" class="btn btn-primary">Lihat jadwal</a>
            <a href="<?= $e($portalHref) ?>" class="btn btn-outline"><?= $e($portalLabel) ?></a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Bagaimana tasmi' berjalan</h2>
            <p>Setiap setoran dicatat dengan surah, rentang ayat, juz, nilai, dan catatan guru. Juz dihitung dari posisi ayat, bukan diisi manual.</p>
        </div>
        <div class="tasmi-steps">
            <article class="tasmi-step">
                <span class="tasmi-step-number">1</span>
                <h3>Setoran dari guru atau siswa</h3>
                <p>Guru dapat mencatat setoran langsung saat kegiatan. Siswa juga dapat mengajukan setoran mandiri melalui portal siswa.</p>
            </article>
            <article class="tasmi-step">
                <span class="tasmi-step-number">2</span>
                <h3>Verifikasi oleh guru</h3>
                <p>Setoran yang diajukan siswa berstatus menunggu. Guru memeriksa, memberi nilai, dan menuliskan catatan sebelum setoran dihitung.</p>
            </article>
            <article class="tasmi-step">
                <span class="tasmi-step-number">3</span>
                <h3>Nilai dan predikat</h3>
                <p>Nilai 0&ndash;100 dipetakan ke predikat: Mumtaz (90&ndash;100), Jayyid Jiddan (80&ndash;89), Jayyid (70&ndash;79), Maqbul (60&ndash;69), Rasib (di bawah 60).</p>
            </article>
            <article class="tasmi-step">
                <span class="tasmi-step-number">4</span>
                <h3>Capaian yang dapat dipantau</h3>
                <p>Siswa melihat riwayat dan progres per juz di portal. Halaman ini hanya menampilkan angka yang sudah diverifikasi.</p>
            </article>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head">
            <h2>Capaian terverifikasi</h2>
            <p>Angka di bawah dihitung langsung dari catatan setoran yang sudah diverifikasi guru. Setoran yang masih menunggu tidak dihitung.</p>
        </div>

        <?php if ($hasStats): ?>
            <div class="tasmi-stats">
                <div class="tasmi-stat">
                    <span class="tasmi-stat-label">Setoran terverifikasi</span>
                    <strong class="tasmi-stat-value"><?= number_format((int)$stats['verified'], 0, ',', '.') ?></strong>
                </div>
                <div class="tasmi-stat">
                    <span class="tasmi-stat-label">Siswa tercatat</span>
                    <strong class="tasmi-stat-value"><?= number_format((int)$stats['students'], 0, ',', '.') ?></strong>
                </div>
                <div class="tasmi-stat">
                    <span class="tasmi-stat-label">Juz tercatat</span>
                    <strong class="tasmi-stat-value"><?= (int)$stats['juz'] ?><span class="tasmi-stat-suffix">/30</span></strong>
                </div>
                <div class="tasmi-stat">
                    <span class="tasmi-stat-label">Surah tercatat</span>
                    <strong class="tasmi-stat-value"><?= (int)$stats['surah'] ?><span class="tasmi-stat-suffix">/114</span></strong>
                </div>
            </div>
            <p class="tasmi-stats-note">
                &ldquo;Juz tercatat&rdquo; berarti sudah ada setoran terverifikasi pada juz tersebut, bukan berarti seluruh juz sudah tuntas.
            </p>
        <?php else: ?>
            <div class="empty-state tasmi-empty">
                <h3>Belum ada capaian terverifikasi</h3>
                <p>Angka capaian akan tampil di sini setelah guru memverifikasi setoran siswa. Kami tidak menampilkan perkiraan atau contoh angka.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section" id="jadwal">
    <div class="container">
        <div class="section-head">
            <h2>Jadwal tasmi' dan ujian</h2>
            <p>Hanya jadwal yang sudah dipublikasikan sekolah yang tampil di halaman ini.</p>
        </div>

        <?php if (empty($schedules)): ?>
            <div class="empty-state tasmi-empty">
                <h3>Belum ada jadwal terbit</h3>
                <p>Jadwal tasmi' dan ujian akan tampil di sini setelah dipublikasikan. Silakan periksa kembali atau hubungi sekolah.</p>
            </div>
        <?php else: ?>
            <div class="tasmi-schedule-list">
                <?php foreach ($schedules as $schedule): ?>
                    <?php $timestamp = strtotime((string)$schedule['scheduled_at']); ?>
                    <article class="tasmi-schedule">
                        <div class="tasmi-schedule-date">
                            <span class="tasmi-schedule-day"><?= $e($timestamp !== false ? date('d', $timestamp) : '-') ?></span>
                            <span class="tasmi-schedule-month"><?= $e($timestamp !== false ? date('M Y', $timestamp) : '') ?></span>
                        </div>
                        <div class="tasmi-schedule-body">
                            <h3><?= $e($schedule['title']) ?></h3>
                            <p class="tasmi-schedule-meta">
                                <?= $e($timestamp !== false ? date('l, d F Y', $timestamp) : '-') ?>
                                &middot; <?= $e($timestamp !== false ? date('H:i', $timestamp) : '-') ?> WIB
                                <?php if (!empty($schedule['location'])): ?>
                                    &middot; <?= $e($schedule['location']) ?>
                                <?php endif; ?>
                            </p>
                            <p class="tasmi-schedule-meta">
                                <?= (string)$schedule['type'] === 'ujian' ? 'Ujian tasmi' : "Tasmi'" ?>
                                <?php if (!empty($schedule['class_name'])): ?>
                                    &middot; <?= $e($schedule['class_name']) ?>
                                <?php endif; ?>
                                <?php if (!empty($schedule['evaluator_names'])): ?>
                                    &middot; Penilai: <?= $e($schedule['evaluator_names']) ?>
                                <?php elseif (!empty($schedule['examiner_name'])): ?>
                                    &middot; Penilai: <?= $e($schedule['examiner_name']) ?>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($schedule['notes'])): ?>
                                <p class="tasmi-schedule-note"><?= $e($schedule['notes']) ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="info-note">
            <p>
                Siswa dapat mengajukan setoran mandiri melalui portal siswa. Setoran tersebut baru dihitung
                setelah guru memverifikasi dan memberi nilai.
            </p>
        </div>
    </div>
</section>
