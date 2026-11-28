<?php
/**
 * Portal: pintu masuk siswa, guru, dan admin.
 *
 * @var string $dashboardUrl
 * @var array|null $user
 */

use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>

<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Portal</span>
        <h1>Masuk ke layanan sekolah</h1>
        <p class="lead">Portal digunakan untuk ujian berbasis komputer, pengelolaan soal dan nilai, serta administrasi SPMB. Pilih jenis akun yang Anda miliki.</p>
        <?php if ($dashboardUrl !== ''): ?>
            <div class="hero-actions">
                <a href="<?= $e($dashboardUrl) ?>" class="btn btn-primary">Buka dashboard saya</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="portal-grid">
            <div class="portal-card is-primary">
                <h2>Portal Siswa</h2>
                <p>Masuk untuk mengerjakan ujian yang dijadwalkan dan melihat hasil ujian Anda.</p>
                <a href="/login" class="btn btn-accent">Masuk sebagai siswa</a>
            </div>
            <div class="portal-card">
                <h2>Portal Guru</h2>
                <p>Kelola bank soal, jadwal ujian, dan penilaian sesuai mata pelajaran yang diampu.</p>
                <a href="/admin/login" class="btn btn-outline">Masuk sebagai guru</a>
            </div>
            <div class="portal-card">
                <h2>Portal Admin</h2>
                <p>Kelola data sekolah, pengguna, SPMB, konten situs, dan pengaturan sistem.</p>
                <a href="/admin/login" class="btn btn-outline">Masuk sebagai admin</a>
            </div>
        </div>

        <div class="empty-state empty-state-start">
            <h3>Belum punya akun?</h3>
            <p>Akun siswa dibuat oleh administrator sekolah. Calon murid tidak perlu membuat akun untuk mendaftar SPMB. Gunakan formulir pendaftaran SPMB dan simpan nomor pendaftaran Anda.</p>
            <div class="hero-actions">
                <a href="/spmb" class="btn btn-outline">Informasi SPMB</a>
                <a href="/kontak" class="btn btn-primary">Hubungi sekolah</a>
            </div>
        </div>
    </div>
</section>
