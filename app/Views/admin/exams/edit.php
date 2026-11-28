<?php
ob_start();
/**
 * @var array $user
 * @var array $exam
 * @var array $subjects
 * @var array $classes
 * @var string $csrf
 */
$locked = (int)$exam['active_sessions_count'] > 0;
?>
<div class="page-head">
    <div class="page-title">
        <h1>Edit Jadwal Ujian</h1>
        <p><?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="page-actions">
        <a href="/admin/exams" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>
    </div>
</div>

<?php if ($locked): ?>
    <div class="hint-strip mb-2">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        <span><strong><?= (int)$exam['active_sessions_count'] ?> peserta aktif</strong>. Konfigurasi terkunci hingga semua sesi selesai.</span>
    </div>
<?php endif; ?>

<form method="post" action="/admin/exams/<?= (int)$exam['id'] ?>">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-card">
        <?php require __DIR__ . '/_form_fields.php'; ?>

        <?php if (!$locked): ?>
            <div class="form-actions">
                <a href="/admin/exams" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        <?php endif; ?>
    </div>
</form>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
require dirname(__DIR__, 2) . '/layouts/admin.php';
