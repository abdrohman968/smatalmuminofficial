<?php
ob_start();
/**
 * @var array $user
 * @var array $exam
 * @var array $subjects
 * @var array $classes
 * @var string $csrf
 */
$activeSessions = (int)($exam['active_sessions_count'] ?? 0);
$finishedSessions = (int)($exam['finished_sessions_count'] ?? 0);
$isPublished = (string)($exam['status'] ?? '') === 'published';
$hardLocked = $activeSessions > 0 || ($finishedSessions > 0 && !$isPublished);
$publishedLocked = $isPublished && $activeSessions === 0;
$locked = $hardLocked;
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

<?php if ($hardLocked): ?>
    <div class="hint-strip mb-2">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        <span>
            <?php if ($activeSessions > 0): ?>
                <strong><?= $activeSessions ?> peserta aktif</strong>. Konfigurasi terkunci hingga semua sesi selesai.
            <?php else: ?>
                Ujian ini sudah memiliki <strong>riwayat sesi selesai</strong>. Konfigurasi struktural dikunci untuk menjaga integritas nilai/jawaban. Buat salinan ujian baru jika perlu versi berbeda.
            <?php endif; ?>
        </span>
    </div>
<?php elseif ($publishedLocked): ?>
    <div class="hint-strip mb-2">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
        <span><strong>Ujian sudah diterbitkan.</strong> Anda hanya dapat memperpanjang waktu selesai. Untuk perubahan struktural, ubah status ke Draft lalu edit dan publikasikan kembali. Token ujian tetap dapat dikelola dari menu Token.</span>
    </div>
<?php endif; ?>

<form method="post" action="/admin/exams/<?= (int)$exam['id'] ?>">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($publishedLocked): ?><input type="hidden" name="published_lock" value="1"><?php endif; ?>

    <div class="form-card">
        <?php require __DIR__ . '/_form_fields.php'; ?>

        <?php if (!$hardLocked): ?>
            <div class="form-actions">
                <a href="/admin/exams" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><?= $publishedLocked ? 'Simpan Perpanjangan' : 'Simpan Perubahan' ?></button>
            </div>
        <?php endif; ?>
    </div>
</form>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
require dirname(__DIR__, 2) . '/layouts/admin.php';
