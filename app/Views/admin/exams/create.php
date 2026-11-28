<?php
ob_start();
/**
 * @var array $user
 * @var array $subjects
 * @var array $classes
 * @var string $csrf
 */
?>
<div class="page-head">
    <div class="page-title">
        <h1>Buat Jadwal Ujian Baru</h1>
        <p>Lengkapi judul, durasi, jendela waktu server, kebijakan randomisasi, dan kelas peserta.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/exams" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>
    </div>
</div>

<form method="post" action="/admin/exams">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-card">
        <?php require __DIR__ . '/_form_fields.php'; ?>

        <div class="form-actions">
            <a href="/admin/exams" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                Simpan &amp; Lanjut ke Bank Soal
                <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </div>
    </div>
</form>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
require dirname(__DIR__, 2) . '/layouts/admin.php';
