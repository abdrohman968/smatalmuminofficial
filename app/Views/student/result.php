<?php
/**
 * Student exam result summary.
 *
 * @var array $user
 * @var array $summary
 * @var string $csrf
 */
$title = 'Ringkasan Hasil Ujian';
$studentName = $user['name'] ?? 'Siswa';
$isSubmitted = ($summary['status'] === 'submitted');
$isCancelled = ($summary['status'] === 'cancelled');
$showResult = !$isCancelled && ((int)$summary['show_result'] === 1);
$hasScore = $showResult && $summary['score'] !== null;
$pendingEssay = (int)($summary['pending_essay_count'] ?? 0);
$cancelReason = null;
if ($isCancelled && !empty($summary['proctor_notes'])) {
    if (preg_match_all('/\[Dibatalkan\]:\s*(.+)/u', (string)$summary['proctor_notes'], $matches) && $matches[1] !== []) {
        $cancelReason = trim((string)end($matches[1]));
    }
}

ob_start();
?>
<div class="page-head">
    <div class="page-title">
        <h1>Ringkasan Hasil Ujian</h1>
        <p>
            <?= htmlspecialchars((string)$summary['exam_title'], ENT_QUOTES, 'UTF-8') ?>
            &bull; <?= htmlspecialchars((string)$summary['subject_name'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="/student/dashboard" class="btn btn-secondary">Kembali ke Dashboard</a>
        <a href="/student/history" class="btn btn-primary">Riwayat Ujian</a>
    </div>
</div>

<div class="result-hero">
    <span class="eyebrow"><?= $isCancelled ? 'Sesi Dibatalkan Pengawas' : ($isSubmitted ? 'Ujian Selesai' : 'Waktu Ujian Berakhir') ?></span>

    <?php if ($isCancelled): ?>
        <h2 style="font-size:26px;font-weight:800;margin:16px 0 8px;letter-spacing:-0.02em;">Sesi Ujian Dihentikan</h2>
        <p>Pengawas menghentikan sesi ujian ini. Jawaban yang sudah tersimpan tetap aman di server sekolah.</p>
        <?php if ($cancelReason !== null && $cancelReason !== ''): ?>
            <p style="margin-top:12px;">Alasan: <strong><?= htmlspecialchars($cancelReason, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <?php endif; ?>
        <p style="margin-top:12px;">Hubungi pengawas bila Anda diizinkan melanjutkan ujian.</p>
    <?php elseif ($hasScore): ?>
        <div class="score">
            <?= number_format((float)$summary['score'], 2) ?>
            <small>/ <?= number_format((float)$summary['max_score'], 2) ?></small>
        </div>
        <p><?= $pendingEssay > 0 ? 'Nilai masih sementara karena sebagian esai belum dikoreksi.' : 'Nilai perolehan Anda pada ujian ini.' ?></p>
        <?php if ($pendingEssay > 0): ?>
            <div style="margin-top:12px;display:inline-flex;align-items:center;gap:8px;padding:8px 16px;border-radius:999px;background:rgb(255 255 255 / 14%);font-size:13px;font-weight:600;">
                Menunggu koreksi: <?= $pendingEssay ?> jawaban esai
            </div>
        <?php endif; ?>
    <?php else: ?>
        <h2 style="font-size:26px;font-weight:800;margin:16px 0 8px;letter-spacing:-0.02em;">Jawaban Terkirim</h2>
        <p>Nilai dan pembahasan ujian ini belum dirilis atau sedang dalam proses rekapitulasi oleh dewan guru.</p>
    <?php endif; ?>

    <?php if (!$isCancelled): ?>
        <p style="margin-top:12px;">
            Terima kasih, <strong><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></strong>.
            Seluruh jawaban Anda telah tersimpan secara permanen di server sekolah.
        </p>
    <?php endif; ?>

    <?php if ($hasScore): ?>
        <div style="margin-top:18px;display:inline-flex;align-items:center;gap:8px;padding:8px 16px;border-radius:999px;background:rgb(255 255 255 / 14%);font-size:13px;font-weight:600;">
            <svg style="width:16px;height:16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 12 5 5L20 6"/></svg>
            Jawaban benar: <?= (int)$summary['correct_count'] ?> butir
        </div>
    <?php endif; ?>
</div>

<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Soal Terjawab</span>
            <span class="stat-value"><?= (int)$summary['answered_count'] ?> <span style="font-size:14px;font-weight:600;color:var(--ink-400);">/ <?= (int)$summary['total_questions'] ?></span></span>
            <span class="stat-desc">Butir soal yang Anda jawab</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Waktu Mulai</span>
            <span class="stat-value" style="font-size:20px;"><?= $summary['started_at'] ? \App\Core\LocalTime::format((string)$summary['started_at'], 'H:i') . ' WIB' : '-' ?></span>
            <span class="stat-desc"><?= $summary['started_at'] ? \App\Core\LocalTime::formatDate((string)$summary['started_at']) : '-' ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24"><path d="M5 22h14"/><path d="M5 2h14"/><path d="M17 22v-4.2a2 2 0 0 0-.6-1.4L12 12l-4.4 4.4a2 2 0 0 0-.6 1.4V22"/><path d="M7 2v4.2a2 2 0 0 0 .6 1.4L12 12l4.4-4.4A2 2 0 0 0 17 6.2V2"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Waktu Selesai</span>
            <span class="stat-value" style="font-size:20px;">
                <?= $summary['submitted_at'] ? \App\Core\LocalTime::format((string)$summary['submitted_at'], 'H:i') . ' WIB' : '-' ?>
            </span>
            <span class="stat-desc"><?= $summary['submitted_at'] ? \App\Core\LocalTime::formatDate((string)$summary['submitted_at']) : 'Belum dikirim' ?></span>
        </span>
    </div>
</div>

<div class="settings-card" style="display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap;">
    <div>
        <h2 style="font-size:16px;margin-bottom:4px;"><?= $isCancelled ? 'Sesi Telah Dibatalkan' : 'Ujian Telah Ditutup' ?></h2>
        <p class="muted" style="margin:0;font-size:13px;"><?= $isCancelled ? 'Sesi ini tidak dapat dilanjutkan tanpa persetujuan pengawas.' : 'Anda dapat melihat kembali riwayat ujian dan nilai yang telah dirilis.' ?></p>
    </div>
    <div class="flex gap-1 flex-wrap">
        <a href="/student/history" class="btn btn-secondary">Lihat Riwayat</a>
        <a href="/student/dashboard" class="btn btn-primary">Kembali ke Beranda</a>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'history';
require dirname(__DIR__) . '/layouts/student.php';
