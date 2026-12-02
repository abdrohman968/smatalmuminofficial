<?php
/**
 * Modal edit jadwal ujian untuk halaman index (dirender satu per kartu ujian).
 * Markup modal sama dengan modal "Buat Jadwal Ujian Baru" di index.php.
 *
 * Konteks yang dibutuhkan dari pemanggil:
 *
 * @var array $exam    Baris paginate (sudah berisi class_ids berbentuk array int)
 * @var array $subjects
 * @var array $classes
 * @var string $csrf
 */
$examId = (int)$exam['id'];
$activeSessions = (int)($exam['active_sessions_count'] ?? 0);
$finishedSessions = (int)($exam['finished_sessions_count'] ?? 0);
$isPublished = (string)($exam['status'] ?? '') === 'published';
$hardLocked = $activeSessions > 0 || ($finishedSessions > 0 && !$isPublished);
$publishedLocked = $isPublished && $activeSessions === 0;
$locked = $hardLocked;
$fieldPrefix = 'exam' . $examId; // ID unik per modal agar tidak duplikat di satu halaman
?>
<div id="modalEditExam<?= $examId ?>" class="modal-backdrop">
    <div class="modal is-lg">
        <div class="modal-header">
            <h3>Edit Jadwal Ujian</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalEditExam<?= $examId ?>')" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/exams/<?= $examId ?>" data-ajax-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($publishedLocked): ?><input type="hidden" name="published_lock" value="1"><?php endif; ?>
            <div class="modal-body exam-modal-body">
                <?php if ($hardLocked): ?>
                    <div class="hint-strip mb-2">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                        <span>
                            <?php if ($activeSessions > 0): ?>
                                <strong><?= $activeSessions ?> peserta aktif</strong>. Konfigurasi terkunci hingga semua sesi selesai.
                            <?php else: ?>
                                Ujian ini sudah memiliki <strong>riwayat sesi selesai</strong>. Konfigurasi struktural dikunci; buat salinan ujian baru jika perlu versi berbeda.
                            <?php endif; ?>
                        </span>
                    </div>
                <?php elseif ($publishedLocked): ?>
                    <div class="hint-strip mb-2">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                        <span><strong>Ujian terbit.</strong> Hanya waktu selesai dan toleransi keterlambatan yang boleh diperpanjang. Perubahan struktural wajib lewat Draft → Edit → Publish kembali.</span>
                    </div>
                <?php endif; ?>
                <?php require __DIR__ . '/_form_fields.php'; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditExam<?= $examId ?>')">Batal</button>
                <?php if (!$hardLocked): ?>
                    <button type="submit" class="btn btn-primary"><?= $publishedLocked ? 'Simpan Perpanjangan' : 'Simpan Perubahan' ?></button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
