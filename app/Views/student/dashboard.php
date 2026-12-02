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
<style>
.wallet-card {
    background: linear-gradient(135deg, #0284c7 0%, #2563eb 52%, #4338ca 100%);
    color: #fff;
    border-radius: 22px;
    padding: 22px;
    box-shadow: 0 16px 36px rgba(37, 99, 235, 0.24);
    margin-bottom: 18px;
    position: relative;
    overflow: hidden;
}
.wallet-card::after {
    content: "";
    position: absolute;
    right: -40px;
    top: -40px;
    width: 170px;
    height: 170px;
    border-radius: 50%;
    background: rgba(255,255,255,0.10);
    pointer-events: none;
}
.wallet-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 18px; }
.wallet-name { font-size: 20px; font-weight: 800; margin: 0 0 4px; letter-spacing: -0.02em; }
.wallet-meta { font-size: 13px; color: rgba(255,255,255,0.86); margin: 0; }
.wallet-nisn { background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.24); border-radius: 12px; padding: 6px 12px; text-align: right; }
.wallet-nisn span { display: block; font-size: 10px; font-weight: 700; letter-spacing: 0.06em; opacity: 0.85; }
.wallet-nisn strong { font-size: 13px; font-weight: 800; }
.wallet-metrics { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; background: rgba(15, 23, 42, 0.22); border-radius: 16px; padding: 12px 14px; }
.wallet-metric-label { font-size: 11px; color: rgba(255,255,255,0.78); display: block; }
.wallet-metric-val { font-size: 20px; font-weight: 800; line-height: 1.2; }
.wallet-actions { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 24px; }
.wallet-action-btn {
    display: flex; flex-direction: column; align-items: center; gap: 6px;
    background: #fff; border: 1px solid rgba(15,23,42,0.07); border-radius: 16px;
    padding: 12px 8px; text-decoration: none; color: var(--ink-800); font-size: 12px; font-weight: 700;
    box-shadow: 0 4px 12px rgba(15,23,42,0.04); cursor: pointer; transition: transform .15s ease;
}
.wallet-action-btn:hover { transform: translateY(-2px); }
.wallet-action-ico { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; color: #fff; }
.wallet-action-ico svg { width: 20px; height: 20px; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
</style>

<section class="wallet-card">
    <div class="wallet-top">
        <div>
            <h1 class="wallet-name"><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="wallet-meta"><?= $heroMeta ? implode(' &bull; ', $heroMeta) : 'Peserta Ujian CBT' ?></p>
        </div>
        <div class="wallet-nisn">
            <span>NISN</span>
            <strong><?= htmlspecialchars($identity !== '' ? $identity : '-', ENT_QUOTES, 'UTF-8') ?></strong>
        </div>
    </div>
    <div class="wallet-metrics">
        <div>
            <span class="wallet-metric-label">Ujian Aktif</span>
            <span class="wallet-metric-val"><?= (int)$stats['available'] ?></span>
        </div>
        <div>
            <span class="wallet-metric-label">Selesai</span>
            <span class="wallet-metric-val"><?= (int)$stats['completed'] ?></span>
        </div>
        <div>
            <span class="wallet-metric-label">Rata-rata</span>
            <span class="wallet-metric-val"><?= htmlspecialchars(number_format((float)$stats['average'], 1, '.', ''), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </div>
</section>

<div class="wallet-actions">
    <a href="/student/exams" class="wallet-action-btn">
        <span class="wallet-action-ico" style="background:linear-gradient(135deg,#0ea5e9,#2563eb);">
            <svg viewBox="0 0 24 24"><rect x="8" y="2" width="8" height="4" rx="1.5"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 13 2 2 4-4"/></svg>
        </span>
        <span>Ujian</span>
    </a>
    <a href="/student/history" class="wallet-action-btn">
        <span class="wallet-action-ico" style="background:linear-gradient(135deg,#10b981,#059669);">
            <svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
        </span>
        <span>Riwayat</span>
    </a>
    <button type="button" class="wallet-action-btn" data-fullscreen>
        <span class="wallet-action-ico" style="background:linear-gradient(135deg,#f59e0b,#d97706);">
            <svg viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v3M21 8V5a2 2 0 0 0-2-2h-3M16 21h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
        </span>
        <span>Layar Penuh</span>
    </button>
    <button type="button" class="wallet-action-btn" onclick="location.reload()">
        <span class="wallet-action-ico" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9);">
            <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
        </span>
        <span>Muat Ulang</span>
    </button>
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
                    <div class="cell-muted" style="font-size:12px;">Dibuka <?= \App\Core\LocalTime::format((string)$exam['opens_at']) ?></div>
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
            $tolerance = max(0, (int)($exam['late_tolerance_minutes'] ?? 0));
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
                        <span>Dibuka: <strong style="color:var(--ink-700);"><?= \App\Core\LocalTime::format((string)$exam['opens_at']) ?></strong></span>
                        <span>Ditutup: <strong style="color:var(--ink-700);"><?= \App\Core\LocalTime::format((string)$exam['closes_at']) ?></strong><?php if ($tolerance > 0): ?> <span class="cell-muted">(+<?= $tolerance ?> mnt toleransi)</span><?php endif; ?></span>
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
