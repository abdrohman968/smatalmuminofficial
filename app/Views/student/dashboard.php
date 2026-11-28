<?php
ob_start();
/**
 * @var array $user
 * @var array $profile
 * @var array $exams
 * @var array $stats
 * @var string $csrf
 */
$studentName = (string)($profile['full_name'] ?? $user['name'] ?? 'Siswa');
$className = trim((string)($profile['class_name'] ?? ''));
$majorName = trim((string)($profile['major_name'] ?? ''));
$identity = trim((string)($profile['nisn'] ?? '')) ?: trim((string)($profile['student_number'] ?? ''));
$heroMeta = [];
if ($className !== '') {
    $heroMeta[] = 'Kelas: <strong>' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '</strong>';
}
if ($majorName !== '') {
    $heroMeta[] = 'Jurusan: <strong>' . htmlspecialchars($majorName, ENT_QUOTES, 'UTF-8') . '</strong>';
}
?>
<div class="student-hero">
    <div>
        <h1>Halo, <?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?>! 👋</h1>
        <p><?= $heroMeta ? implode(' <span class="hero-sep">|</span> ', $heroMeta) : 'Portal peserta ujian sekolah' ?></p>
    </div>
    <div class="nis-card">
        <span>NISN SISWA</span>
        <strong><?= htmlspecialchars($identity !== '' ? $identity : '-', ENT_QUOTES, 'UTF-8') ?></strong>
    </div>
</div>

<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card student-stat">
        <span class="stat-icon tone-blue is-solid">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4Z"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Ujian Tersedia</span>
            <span class="stat-value"><?= (int)$stats['available'] ?></span>
            <span class="stat-desc">Aktif saat ini</span>
        </span>
    </div>
    <div class="stat-card student-stat">
        <span class="stat-icon tone-green is-solid">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 12 5 5L20 6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Sudah Selesai</span>
            <span class="stat-value"><?= (int)$stats['completed'] ?></span>
            <span class="stat-desc">Total ujian dikerjakan</span>
        </span>
    </div>
    <div class="stat-card student-stat">
        <span class="stat-icon tone-amber is-solid">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Rata-rata Nilai</span>
            <span class="stat-value"><?= htmlspecialchars(number_format((float)$stats['average'], 1, '.', ''), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="stat-desc">Dari semua ujian</span>
        </span>
    </div>
</div>

<?php
$upcoming = array_values(array_filter($exams, static fn (array $e): bool => (int)$e['now_epoch'] < (int)$e['opens_epoch']));
?>
<?php if (!empty($upcoming)): ?>
    <div class="page-head" style="margin-bottom:10px;">
        <div class="page-title">
            <h2 style="font-size:20px;font-weight:800;margin:0;">Ujian Mendatang</h2>
            <p style="margin:4px 0 0;color:var(--ink-500);">Jadwal ujian yang belum dibuka.</p>
        </div>
    </div>
    <div class="card card-pad" style="display:grid;gap:0;padding:0;margin-bottom:24px;">
        <?php foreach ($upcoming as $idx => $exam): ?>
            <?php
            $secondsToOpen = (int)$exam['opens_epoch'] - (int)$exam['now_epoch'];
            $days = (int)floor($secondsToOpen / 86400);
            $hours = (int)floor(($secondsToOpen % 86400) / 3600);
            $minutes = (int)floor(($secondsToOpen % 3600) / 60);
            if ($days > 0) {
                $countdown = $days . ' hari ' . $hours . ' jam';
            } elseif ($hours > 0) {
                $countdown = $hours . ' jam ' . $minutes . ' menit';
            } else {
                $countdown = $minutes . ' menit';
            }
            ?>
            <div style="display:flex;align-items:center;gap:14px;padding:14px 18px;<?= $idx > 0 ? 'border-top:1px solid var(--border);' : '' ?>">
                <span class="badge badge-info" style="flex:0 0 auto;"><?= htmlspecialchars((string)$exam['subject_code'], ENT_QUOTES, 'UTF-8') ?></span>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="cell-muted" style="font-size:12px;">Dibuka <?= (new \DateTimeImmutable((string)$exam['opens_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('d M Y H:i') ?></div>
                </div>
                <span class="badge badge-warning" style="flex:0 0 auto;">-<?= $countdown ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="page-head">
    <div class="page-title">
        <h2 style="font-size:20px;font-weight:800;margin:0;">Ujian Tersedia</h2>
        <p style="margin:4px 0 0;color:var(--ink-500);">Daftar Ujian Anda yang telah dijadwalkan oleh sekolah.</p>
    </div>
    <div class="page-actions">
        <a href="/student/history" class="btn btn-secondary btn-sm">Riwayat Ujian</a>
    </div>
</div>

<?php if (empty($exams)): ?>
    <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);background:#fbfcfc;">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m16 3 4 4-9 9-4 1 1-4Z"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
            </span>
        <h3>Belum Ada Ujian Tersedia</h3>
        <p>Saat ini belum ada jadwal ujian yang dialokasikan untuk kelas Anda. Silakan cek kembali nanti.</p>
    </div>
<?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(320px,100%),1fr));gap:16px;">
        <?php foreach ($exams as $exam): ?>
            <?php
            $now = (int)$exam['now_epoch'];
            $opens = (int)$exam['opens_epoch'];
            $closes = (int)$exam['closes_epoch'];
            $sessionStatus = $exam['session_status'] ?? null;
            $isUpcoming = $now < $opens;
            $isExpiredWindow = $now >= $closes;
            $isInWindow = !$isUpcoming && !$isExpiredWindow;
            ?>
            <article class="card card-pad" style="display:flex;flex-direction:column;justify-content:space-between;gap:16px;">
                <div>
                    <div class="flex items-center justify-between gap-1 mb-1">
                        <span class="badge badge-success"><?= htmlspecialchars((string)$exam['subject_code'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="cell-muted"><?= (int)$exam['duration_minutes'] ?> menit</span>
                    </div>
                    <h3 style="font-size:16px;font-weight:800;line-height:1.4;"><?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <div class="cell-muted" style="margin-top:8px;">
                        <?= htmlspecialchars((string)$exam['subject_name'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div class="mt-2" style="font-size:12.5px;color:var(--ink-500);display:grid;gap:4px;">
                        <span>Dibuka: <strong style="color:var(--ink-700);"><?= (new \DateTimeImmutable((string)$exam['opens_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('d M Y H:i') ?></strong></span>
                        <span>Ditutup: <strong style="color:var(--ink-700);"><?= (new \DateTimeImmutable((string)$exam['closes_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('d M Y H:i') ?></strong></span>
                    </div>
                </div>
                <div>
                    <?php if ($sessionStatus === 'in_progress'): ?>
                        <a href="/student/exam/<?= (int)$exam['session_id'] ?>" class="btn btn-primary btn-block">Lanjutkan Ujian</a>
                    <?php elseif (in_array($sessionStatus, ['submitted', 'expired'], true)): ?>
                        <a href="/student/exam/<?= (int)$exam['session_id'] ?>/result" class="btn btn-secondary btn-block">Lihat Hasil</a>
                    <?php elseif ($sessionStatus === 'cancelled'): ?>
                        <span class="badge badge-danger" style="width:100%;justify-content:center;padding:9px;">Sesi Dibatalkan</span>
                        <span style="display:block;margin-top:6px;font-size:12px;color:var(--ink-500);text-align:center;">Hubungi pengawas untuk melanjutkan.</span>
                    <?php elseif ($isInWindow): ?>
                        <button type="button" class="btn btn-primary btn-block" onclick="openTokenModal(<?= (int)$exam['id'] ?>, '<?= htmlspecialchars(addslashes((string)$exam['title']), ENT_QUOTES, 'UTF-8') ?>')">Mulai Ujian</button>
                    <?php elseif ($isUpcoming): ?>
                        <span class="badge badge-warning" style="width:100%;justify-content:center;padding:9px;">Belum Dibuka</span>
                    <?php else: ?>
                        <span class="badge badge-neutral" style="width:100%;justify-content:center;padding:9px;">Waktu Ujian Berakhir</span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div id="tokenModal" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Mulai Ujian</h3>
            <button type="button" class="modal-close" onclick="closeTokenModal()">&times;</button>
        </div>
        <form id="tokenForm" onsubmit="submitToken(event)">
            <input type="hidden" id="modalExamId" name="exam_id" value="">
            <div class="modal-body">
                <p id="modalExamTitle" style="font-weight:700;color:var(--brand-900);margin-bottom:8px;"></p>
                <div class="field">
                    <label class="field-label" for="tokenInput">Kode Token Ujian</label>
                    <input type="text" id="tokenInput" name="token" class="form-control mono" maxlength="8" placeholder="A1B2C3D4" required autocomplete="off" style="text-align:center;letter-spacing:.18em;text-transform:uppercase;font-weight:700;">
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
function closeTokenModal() {
    document.getElementById('tokenModal').classList.remove('open');
}
window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeTokenModal();
});
async function submitToken(e) {
    e.preventDefault();
    const examId = document.getElementById('modalExamId').value;
    const token = document.getElementById('tokenInput').value.trim();
    const btn = document.getElementById('btnSubmitToken');
    const errDiv = document.getElementById('modalError');
    if (!token) return;
    btn.disabled = true;
    btn.textContent = 'Memverifikasi...';
    errDiv.style.display = 'none';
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
        errDiv.textContent = err.message;
        errDiv.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'Mulai Mengerjakan';
    }
}
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'home';
require dirname(__DIR__) . '/layouts/student.php';
