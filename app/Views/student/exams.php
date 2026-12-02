<?php
ob_start();
/**
 * @var array $user
 * @var array $profile
 * @var array $exams
 * @var string $csrf
 */
?>
<div class="page-head">
    <div class="page-title">
        <h1>Daftar Ujian Tersedia</h1>
        <p>Silakan pilih ujian yang ingin Anda kerjakan.</p>
    </div>
</div>

<?php if (empty($exams)): ?>
    <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);background:#fbfcfc;padding:64px 24px;">
        <span class="empty-icon" style="width:86px;height:86px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="width:42px;height:42px;"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/><path d="m10 15 4 4M14 15l-4 4"/></svg>
        </span>
        <p style="font-size:16px;color:var(--ink-400);">Saat ini belum ada jadwal ujian aktif.</p>
    </div>
<?php else: ?>
    <div class="table-card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width:54px;">No</th>
                        <th>Ujian</th>
                        <th>Jadwal</th>
                        <th>Durasi</th>
                        <th>Status</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $i => $exam): ?>
                        <?php
                        $now = (int)$exam['now_epoch'];
                        $opens = (int)$exam['opens_epoch'];
                        $closes = (int)$exam['closes_epoch'];
                        $status = $exam['session_status'] ?? null;
                        $isUpcoming = $now < $opens;
                        $isExpired = $now >= $closes;
                        $finished = (int)($exam['finished_count'] ?? 0);
                        $maxAttempts = (int)($exam['max_attempts'] ?? 1);
                        $tolerance = max(0, (int)($exam['late_tolerance_minutes'] ?? 0));
                        $remedialAvailable = $finished < $maxAttempts && $status !== 'in_progress' && !$isUpcoming && !$isExpired;
                        ?>
                        <tr>
                            <td><span class="row-index"><?= $i + 1 ?></span></td>
                            <td>
                                <div class="cell-title"><?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ((int)($exam['is_practice'] ?? 0) === 1): ?><span class="badge badge-info" style="font-size:10px;margin-left:6px;">LATIHAN</span><?php endif; ?>
                                    <?php if ($maxAttempts > 1): ?><span class="badge badge-neutral" style="font-size:10px;margin-left:4px;"><?= $finished ?>/<?= $maxAttempts ?> percobaan</span><?php endif; ?>
                                </div>
                                <div class="cell-sub upper"><?= htmlspecialchars((string)$exam['subject_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="cell-muted">
                                <?= \App\Core\LocalTime::format((string)$exam['opens_at']) ?><br>
                                <span style="font-size:11.5px;">s.d. <?= \App\Core\LocalTime::format((string)$exam['closes_at']) ?><?php if ($tolerance > 0): ?> <span style="color:var(--ink-400);">(+<?= $tolerance ?> mnt toleransi)</span><?php endif; ?></span>
                            </td>
                            <td class="cell-muted"><?= (int)$exam['duration_minutes'] ?> menit</td>
                            <td>
                                <?php if ($status === 'in_progress'): ?>
                                    <span class="badge badge-warning">Sedang Mengerjakan</span>
                                <?php elseif ($status === 'submitted'): ?>
                                    <span class="badge badge-success">Selesai</span>
                                <?php elseif ($status === 'expired'): ?>
                                    <span class="badge badge-neutral">Waktu Habis</span>
                                <?php elseif ($status === 'cancelled'): ?>
                                    <span class="badge badge-danger">Sesi Dibatalkan</span>
                                <?php elseif ($isUpcoming): ?>
                                    <span class="badge badge-info">Belum Dibuka</span>
                                <?php elseif ($isExpired): ?>
                                    <span class="badge badge-neutral">Berakhir</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Siap Dimulai</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($status === 'in_progress'): ?>
                                        <a href="/student/exam/<?= (int)$exam['session_id'] ?>" class="icon-link" data-tip="Lanjutkan ujian" aria-label="Lanjutkan ujian">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 5 4-5 4Z"/></svg>
                                        </a>
                                    <?php elseif (in_array($status, ['submitted', 'expired'], true)): ?>
                                        <a href="/student/exam/<?= (int)$exam['session_id'] ?>/result" class="icon-link neutral" data-tip="Lihat hasil" aria-label="Lihat hasil">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                        <?php if ($remedialAvailable): ?>
                                            <button type="button" class="icon-link" data-tip="Kerjakan lagi (percobaan <?= $finished + 1 ?> dari <?= $maxAttempts ?>)" aria-label="Kerjakan lagi" onclick="openTokenModal(<?= (int)$exam['id'] ?>, '<?= htmlspecialchars(addslashes((string)$exam['title']), ENT_QUOTES, 'UTF-8') ?>')">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                            </button>
                                        <?php endif; ?>
                                    <?php elseif ($status === 'cancelled'): ?>
                                        <?php if ($remedialAvailable): ?>
                                            <button type="button" class="icon-link" data-tip="Mulai ulang setelah sesi dibatalkan" aria-label="Mulai ulang" onclick="openTokenModal(<?= (int)$exam['id'] ?>, '<?= htmlspecialchars(addslashes((string)$exam['title']), ENT_QUOTES, 'UTF-8') ?>')">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                            </button>
                                        <?php else: ?>
                                            <span class="icon-link neutral is-disabled" data-tip="Hubungi pengawas untuk melanjutkan" aria-label="Sesi dibatalkan pengawas">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                            </span>
                                        <?php endif; ?>
                                    <?php elseif (!$isUpcoming && !$isExpired): ?>
                                        <button type="button" class="icon-link" data-tip="Mulai ujian" aria-label="Mulai ujian" onclick="openTokenModal(<?= (int)$exam['id'] ?>, '<?= htmlspecialchars(addslashes((string)$exam['title']), ENT_QUOTES, 'UTF-8') ?>')">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 5 4-5 4Z"/></svg>
                                        </button>
                                    <?php else: ?>
                                        <span class="icon-link neutral is-disabled" data-tip="Belum tersedia" aria-label="Belum tersedia">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div id="tokenModal" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Mulai Ujian</h3>
            <button type="button" class="modal-close" onclick="closeTokenModal()">&times;</button>
        </div>
        <form onsubmit="submitToken(event)">
            <input type="hidden" id="modalExamId" value="">
            <div class="modal-body">
                <p id="modalExamTitle" style="font-weight:700;color:var(--brand-900);margin-bottom:8px;"></p>
                <div class="field">
                    <label class="field-label" for="tokenInput">Kode Token Ujian</label>
                    <input type="text" id="tokenInput" class="form-control mono" maxlength="8" required autocomplete="off" style="text-align:center;letter-spacing:.18em;text-transform:uppercase;font-weight:700;">
                </div>
                <div id="modalError" class="field-error" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeTokenModal()">Batal</button>
                <button type="submit" id="btnSubmitToken" class="btn btn-primary">Mulai Mengerjakan</button>
            </div>
        </form>
    </div>
</div>

<script>
const csrfToken = <?= json_encode($csrf) ?>;
function openTokenModal(examId, title) {
    document.getElementById('modalExamId').value = examId;
    document.getElementById('modalExamTitle').textContent = title;
    document.getElementById('tokenInput').value = '';
    document.getElementById('modalError').style.display = 'none';
    document.getElementById('tokenModal').classList.add('open');
    setTimeout(() => document.getElementById('tokenInput').focus(), 50);
}
function closeTokenModal() { document.getElementById('tokenModal').classList.remove('open'); }
window.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeTokenModal(); });
async function submitToken(e) {
    e.preventDefault();
    const examId = document.getElementById('modalExamId').value;
    const token = document.getElementById('tokenInput').value.trim();
    const btn = document.getElementById('btnSubmitToken');
    const errDiv = document.getElementById('modalError');
    if (!token) return;
    btn.disabled = true; btn.textContent = 'Memverifikasi...'; errDiv.style.display = 'none';
    try {
        const res = await fetch(`/api/exams/${examId}/start`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
            body: JSON.stringify({token: token})
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal memulai ujian.');
        window.location.href = data.redirect;
    } catch (err) {
        errDiv.textContent = err.message; errDiv.style.display = 'block';
        btn.disabled = false; btn.textContent = 'Mulai Mengerjakan';
    }
}
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
require dirname(__DIR__) . '/layouts/student.php';
