<?php
/**
 * Konfirmasi pendaftaran SPMB terkirim.
 *
 * @var array $settings
 * @var string $registrationNumber
 * @var string $fullName
 */

use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

ob_start();
?>
<section class="page-hero ppdb-hero">
    <div class="container">
        <span class="eyebrow">SPMB</span>
        <h1>Pendaftaran terkirim</h1>
        <p class="lead">Terima kasih, <?= $e($fullName) ?>. Simpan nomor pendaftaran berikut untuk memeriksa status seleksi.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="ppdb-card ppdb-card-narrow">
            <div class="registration-number"><?= $e($registrationNumber) ?></div>

            <p class="ppdb-hint ppdb-hint-tight">
                Sekolah akan memverifikasi berkas yang Anda unggah, lalu mengumumkan hasil seleksi.
                Cek status menggunakan nomor pendaftaran dan tanggal lahir calon murid.
            </p>

            <div class="info-note">
                Jangan bagikan nomor pendaftaran kepada orang lain. Catat atau simpan tangkapan layar halaman ini.
            </div>

            <div class="ppdb-actions">
                <a href="/spmb/kartu/<?= $e($registrationNumber) ?>?tgl=<?= $e($birthDate) ?>" class="btn btn-primary">Unduh Kartu Pendaftaran (PDF)</a>
                <a href="/ppdb/check" class="btn btn-outline">Cek status pendaftaran</a>
                <a href="/spmb" class="btn btn-outline">Informasi SPMB</a>
            </div>
        </div>
    </div>
</section>
<?php
$ppdbContent = ob_get_clean();
$ppdbTitle = 'Pendaftaran Terkirim - ' . SchoolProfile::name();
$ppdbActive = 'success';
require __DIR__ . '/_shell.php';
