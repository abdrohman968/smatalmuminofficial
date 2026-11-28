<?php
/**
 * Halaman layanan CBT.
 *
 * @var array $faqs
 * @var array $announcements
 * @var array|null $user
 */

use App\Core\MenuHero;
use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$portalHref = $user ? ((($user['role'] ?? '') === 'student') ? '/student/dashboard' : '/admin/dashboard') : '/login';
?>

<section class="page-hero<?= MenuHero::has($hero ?? []) ? ' hero-photo' : '' ?>"<?= MenuHero::style($hero ?? []) ?>>
    <div class="container">
        <span class="eyebrow">Layanan ujian</span>
        <h1>Computer Based Test</h1>
        <p class="lead">Layanan ujian berbasis komputer untuk murid. Halaman ini memuat panduan singkat dan pintu masuk ke portal ujian. Akun ujian diberikan oleh sekolah.</p>
        <div class="hero-actions">
            <a href="<?= $e($portalHref) ?>" class="btn btn-primary"><?= $user ? 'Buka dashboard' : 'Masuk portal ujian' ?></a>
            <a href="#panduan" class="btn btn-outline">Baca panduan</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container content-layout">
        <div class="content-main">
            <section class="spmb-section" id="panduan">
                <h2>Panduan peserta</h2>
                <div class="steps">
                    <div class="step">
                        <div>
                            <h3>Masuk dengan akun yang diberikan</h3>
                            <p>Gunakan username dan kata sandi dari sekolah. Jangan membagikan akun kepada orang lain.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div>
                            <h3>Periksa jadwal dan token ujian</h3>
                            <p>Token ujian diberikan oleh pengawas saat ujian dimulai. Pastikan Anda mengikuti jadwal yang benar.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div>
                            <h3>Kerjakan soal dengan tenang</h3>
                            <p>Jawaban tersimpan saat Anda menekan tombol simpan atau berpindah soal, sesuai petunjuk pada layar ujian.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div>
                            <h3>Akhiri ujian dan periksa hasil</h3>
                            <p>Setelah ujian selesai, hasil dapat dilihat melalui portal sesuai kebijakan sekolah.</p>
                        </div>
                    </div>
                </div>
                <div class="info-note">
                    Gunakan perangkat yang stabil dan browser modern. Jika mengalami kendala saat ujian, segera hubungi pengawas.
                </div>
            </section>

            <section class="spmb-section" id="jadwal">
                <h2>Jadwal ujian</h2>
                <p>Jadwal ujian ditetapkan oleh sekolah dan diumumkan melalui portal serta kanal resmi. Peserta hanya dapat mengerjakan ujian yang sudah dijadwalkan untuk kelasnya.</p>
                <?php if ($announcements !== []): ?>
                    <div class="side-links side-links-spaced">
                        <?php foreach ($announcements as $item): ?>
                            <a href="/pengumuman/<?= $e((string)$item['slug']) ?>"><?= $e((string)$item['title']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="spmb-section" id="hasil">
                <h2>Hasil ujian</h2>
                <p>Hasil ujian tersedia di portal setelah ujian dinilai dan diizinkan untuk ditampilkan oleh sekolah. Masuk ke portal untuk melihat daftar ujian dan nilainya.</p>
                <div class="hero-actions">
                    <a href="<?= $e($portalHref) ?>" class="btn btn-primary"><?= $user ? 'Buka dashboard' : 'Masuk portal' ?></a>
                </div>
            </section>

            <?php if ($faqs !== []): ?>
                <section class="spmb-section">
                    <h2>Tanya jawab CBT</h2>
                    <div class="faq-list">
                        <?php foreach ($faqs as $faq): ?>
                            <details class="faq-item">
                                <summary><?= $e((string)$faq['question']) ?></summary>
                                <div class="faq-answer"><?= $e((string)$faq['answer']) ?></div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <aside aria-label="Informasi akun">
            <div class="side-card">
                <h2>Akses akun</h2>
                <p class="side-note">Akun ujian dibuat oleh administrator sekolah. Jika Anda belum menerima akun atau lupa kata sandi, hubungi wali kelas atau pengelola laboratorium komputer.</p>
                <a href="/kontak" class="btn btn-outline btn-block">Hubungi sekolah</a>
            </div>
            <div class="side-card">
                <h2>Guru dan admin</h2>
                <p class="side-note">Pengelolaan bank soal, jadwal ujian, dan penilaian dilakukan melalui portal guru dan admin.</p>
                <a href="/admin/login" class="btn btn-outline btn-block">Masuk portal</a>
            </div>
        </aside>
    </div>
</section>
