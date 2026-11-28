<?php
ob_start();
/**
 * @var array $user
 * @var array $exam
 * @var array $summary
 * @var array $students
 * @var array $classes
 * @var int $selectedClassId
 * @var string $csrf
 */
?>
<div class="page-head">
    <div class="page-title">
        <h1>Rekap Nilai: <?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($exam['subject_code'] . ' - ' . $exam['subject_name'], ENT_QUOTES, 'UTF-8') ?> &bull; Durasi <?= (int)$exam['duration_minutes'] ?> menit</p>
    </div>
    <div class="page-actions">
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/analysis" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
            Analisis Butir Soal
        </a>
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/essay-grading" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            Koreksi Esai Massal
        </a>
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/answers-excel<?= $selectedClassId ? '?class_id=' . (int)$selectedClassId : '' ?>" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
            Excel Rincian Jawaban
        </a>
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/pdf<?= $selectedClassId ? '?class_id=' . (int)$selectedClassId : '' ?>" class="btn btn-secondary" style="color:#b91c1c;border-color:#fbd5d5;" target="_blank">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
            Download Laporan PDF
        </a>
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/students-pdf<?= $selectedClassId ? '?class_id=' . (int)$selectedClassId : '' ?>" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/></svg>
            PDF Per Siswa
        </a>
        <a href="/admin/reports/results" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Total Peserta</span>
            <span class="stat-value"><?= (int)$summary['total_students'] ?></span>
            <span class="stat-desc"><?= (int)$summary['submitted_count'] ?> telah mengirimkan</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Rata-rata Nilai</span>
            <span class="stat-value"><?= $summary['average_score'] ?></span>
            <span class="stat-desc">Skala perolehan ujian</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-sky">
            <svg viewBox="0 0 24 24"><path d="m12 3 2.6 5.6 6.1.8-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6L3.3 9.4l6.1-.8Z"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Nilai Tertinggi</span>
            <span class="stat-value"><?= $summary['highest_score'] ?></span>
            <span class="stat-desc">Skor maksimum peserta</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24"><path d="M12 20V10M18 20V4M6 20v-4"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Nilai Terendah</span>
            <span class="stat-value"><?= $summary['lowest_score'] ?></span>
            <span class="stat-desc">Skor minimum peserta</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-violet">
            <svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Status Rilis</span>
            <span class="stat-value stat-value--text"><?= ((int)$exam['show_result'] === 1) ? 'Terbuka' : 'Ditutup' ?></span>
            <span class="stat-desc">Publikasi nilai ke siswa</span>
        </span>
    </div>
</div>

<form method="get" action="/admin/exams/<?= (int)$exam['id'] ?>/recap" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(220px,1fr);">
        <select name="class_id" class="filter-select" aria-label="Saring berdasarkan kelas">
            <option value="">Semua Kelas</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?= (int)$class['id'] ?>" <?= ((int)$selectedClassId === (int)$class['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string)$class['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:56px;">No</th>
                    <th style="width:120px;">NIS</th>
                    <th style="width: 260px;">Nama Lengkap</th>
                    <th style="width:120px;">Kelas</th>
                    <th style="width:130px;">Status</th>
                    <th style="width:100px;text-align:center;">Benar (PG)</th>
                    <th style="width:140px;text-align:right;">Skor</th>
                    <th style="width:98px;text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state" style="padding:44px 16px;">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
                                </span>
                                <h3>Belum Ada Hasil Ujian</h3>
                                <p>Belum ada riwayat hasil ujian untuk kelas atau ujian ini.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($students as $index => $student): ?>
                        <tr>
                            <td><span class="row-index"><?= $index + 1 ?></span></td>
                            <td><code class="mono"><?= htmlspecialchars((string)$student['student_number'], ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td>
                                <div class="cell-title"><?= htmlspecialchars((string)$student['student_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if ($student['submitted_at']): ?>
                                    <div class="cell-sub">Kirim <?= htmlspecialchars(\App\Core\DisplayTime::jakarta((string)$student['submitted_at']), ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="cell-muted"><?= htmlspecialchars((string)($student['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($student['session_status'] === 'submitted'): ?>
                                    <span class="badge badge-success">Selesai</span>
                                <?php elseif ($student['session_status'] === 'expired'): ?>
                                    <span class="badge badge-danger">Waktu Habis</span>
                                <?php elseif ($student['session_status'] === 'in_progress'): ?>
                                    <span class="badge badge-warning">Sedang Mengerjakan</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">Dibatalkan</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <strong><?= ($student['correct_count'] !== null) ? (int)$student['correct_count'] : '-' ?></strong>
                            </td>
                            <td style="text-align:right;">
                                <?php if ($student['score'] !== null): ?>
                                    <strong style="font-size:15px;color:var(--brand-900);"><?= number_format((float)$student['score'], 1) ?></strong>
                                    <span class="cell-muted">/ <?= number_format((float)$student['max_score'], 1) ?></span>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a href="/admin/sessions/<?= (int)$student['session_id'] ?>/grading" class="icon-link" data-tip="Koreksi jawaban esai" aria-label="Koreksi jawaban esai">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    </a>
                                    <button type="button" class="icon-link neutral" onclick="recalculateSession(<?= (int)$student['session_id'] ?>)" data-tip="Hitung ulang nilai" aria-label="Hitung ulang nilai">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const csrfToken = <?= json_encode($csrf) ?>;
async function recalculateSession(sessionId) {
    const confirmed = await window.appConfirm({
        title: 'Hitung Ulang Nilai?',
        message: 'Nilai sesi ini akan dihitung ulang berdasarkan kunci dan bobot terbaru.',
        okText: 'Ya, Hitung Ulang',
        danger: false
    });
    if (!confirmed) return;
    try {
        const res = await fetch(`/api/sessions/${sessionId}/recalculate`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken }
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal menghitung ulang.');
        if (window.showToast) {
            window.showToast({ variant: 'success', title: 'Nilai diperbarui', message: data.message });
        }
        setTimeout(() => location.reload(), 900);
    } catch (err) {
        if (window.showToast) {
            window.showToast({ variant: 'danger', title: 'Gagal menghitung ulang', message: err.message });
        }
    }
}
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'reports';
require dirname(__DIR__, 2) . '/layouts/admin.php';
