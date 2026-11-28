<?php
/**
 * Halaman 404 publik.
 */

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>

<section class="page-hero">
    <div class="container">
        <span class="eyebrow">404</span>
        <h1>Halaman tidak ditemukan</h1>
        <p class="lead">Alamat yang Anda buka tidak tersedia, sudah dipindahkan, atau belum diterbitkan. Periksa kembali tautan Anda atau gunakan navigasi di bawah.</p>
        <div class="hero-actions">
            <a href="/" class="btn btn-primary">Kembali ke beranda</a>
            <a href="/cari" class="btn btn-outline">Cari di situs</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="hub-grid">
            <a class="hub-card" href="/profil">
                <strong>Profil sekolah</strong>
                <span>Sejarah, visi misi, struktur, dan fasilitas.</span>
                <span class="hub-arrow">Buka &rarr;</span>
            </a>
            <a class="hub-card" href="/informasi">
                <strong>Informasi</strong>
                <span>Berita, pengumuman, agenda, dan galeri.</span>
                <span class="hub-arrow">Buka &rarr;</span>
            </a>
            <a class="hub-card" href="/spmb">
                <strong>SPMB</strong>
                <span>Alur, syarat, jadwal, dan pendaftaran.</span>
                <span class="hub-arrow">Buka &rarr;</span>
            </a>
            <a class="hub-card" href="/cbt">
                <strong>CBT</strong>
                <span>Panduan ujian berbasis komputer.</span>
                <span class="hub-arrow">Buka &rarr;</span>
            </a>
            <a class="hub-card" href="/faq">
                <strong>Tanya jawab</strong>
                <span>Pertanyaan umum tentang sekolah dan layanan.</span>
                <span class="hub-arrow">Buka &rarr;</span>
            </a>
            <a class="hub-card" href="/kontak">
                <strong>Kontak</strong>
                <span>Hubungi pengelola sekolah.</span>
                <span class="hub-arrow">Buka &rarr;</span>
            </a>
        </div>
    </div>
</section>
