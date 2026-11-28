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
$locked = (int)($exam['active_sessions_count'] ?? 0) > 0;
$fieldPrefix = 'exam' . $examId; // ID unik per modal agar tidak duplikat di satu halaman
?>
<div id="modalEditExam<?= $examId ?>" class="modal-backdrop">
    <div class="modal is-xl">
        <div class="modal-header">
            <h3>Edit Jadwal Ujian</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalEditExam<?= $examId ?>')" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/exams/<?= $examId ?>" data-ajax-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body exam-modal-body">
                <?php if ($locked): ?>
                    <div class="hint-strip mb-2">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                        <span><strong><?= (int)$exam['active_sessions_count'] ?> peserta aktif</strong>. Konfigurasi terkunci hingga semua sesi selesai.</span>
                    </div>
                <?php endif; ?>
                <?php require __DIR__ . '/_form_fields.php'; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditExam<?= $examId ?>')">Batal</button>
                <?php if (!$locked): ?>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
