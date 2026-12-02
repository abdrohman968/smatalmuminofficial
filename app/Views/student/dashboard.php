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
    background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 55%, #0284c7 100%);
    color: #ffffff;
    border-radius: 22px;
    padding: 22px;
    box-shadow: 0 16px 36px rgba(29, 78, 216, 0.24);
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
    background: rgba(255,255,255,0.08);
    pointer-events: none;
}
.wallet-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 18px; position: relative; z-index: 1; }
.wallet-name { font-size: 21px; font-weight: 800; margin: 0 0 4px; letter-spacing: -0.02em; color: #ffffff !important; text-shadow: 0 1px 2px rgba(0,0,0,0.2); }
.wallet-meta { font-size: 13px; color: rgba(255,255,255,0.92) !important; margin: 0; }
.wallet-meta strong { color: #ffffff !important; }
.wallet-nisn { background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.28); border-radius: 12px; padding: 6px 12px; text-align: right; color: #ffffff; }
.wallet-nisn span { display: block; font-size: 10px; font-weight: 700; letter-spacing: 0.06em; color: rgba(255,255,255,0.85); }
.wallet-nisn strong { font-size: 13px; font-weight: 800; color: #ffffff; }
.wallet-metrics { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; background: rgba(15, 23, 42, 0.34); border: 1px solid rgba(255,255,255,0.14); border-radius: 16px; padding: 12px 14px; position: relative; z-index: 1; }
.wallet-metric-label { font-size: 11px; color: rgba(255,255,255,0.85); display: block; }
.wallet-metric-val { font-size: 20px; font-weight: 800; line-height: 1.2; color: #ffffff; }
.wallet-stats-row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 20px; }
@media (max-width: 720px) { .wallet-stats-row { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.wallet-stat-box {
    background: #ffffff; border: 1px solid rgba(15,23,42,0.08); border-radius: 16px;
    padding: 14px; box-shadow: 0 4px 12px rgba(15,23,42,0.04); display: flex; align-items: center; gap: 12px;
}
.wallet-stat-ico { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; color: #ffffff; flex-shrink: 0; }
.wallet-stat-ico svg { width: 20px; height: 20px; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.wallet-stat-num { font-size: 20px; font-weight: 800; color: #0f172a; line-height: 1.1; }
.wallet-stat-lbl { font-size: 12px; font-weight: 600; color: #475569; margin-top: 2px; }
.dash-widgets { display: grid; grid-template-columns: 1.2fr 1fr; gap: 16px; margin-bottom: 24px; }
@media (max-width: 820px) { .dash-widgets { grid-template-columns: 1fr; } }
.dash-panel { background: #ffffff; border: 1px solid rgba(15,23,42,0.08); border-radius: 18px; padding: 18px; box-shadow: 0 4px 14px rgba(15,23,42,0.04); }
.dash-panel h3 { margin: 0 0 4px; font-size: 15px; font-weight: 800; color: #0f172a; }
.dash-panel .sub { margin: 0 0 14px; font-size: 12.5px; color: #64748b; }
.mini-bars { display: flex; align-items: flex-end; gap: 10px; height: 130px; padding-top: 16px; }
.mini-bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 6px; height: 100%; justify-content: flex-end; }
.mini-bar-val { font-size: 11px; font-weight: 800; color: #1e293b; }
.mini-bar-fill { width: 100%; max-width: 36px; border-radius: 8px 8px 4px 4px; background: linear-gradient(180deg, #2563eb, #0ea5e9); min-height: 8px; }
.mini-bar-lbl { font-size: 11px; font-weight: 700; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 64px; }
.announce-list { display: grid; gap: 10px; }
.announce-item { padding: 11px 12px; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; text-decoration: none; display: block; }
.announce-item strong { display: block; font-size: 13.5px; color: #0f172a; margin-bottom: 2px; }
.announce-item span { font-size: 12px; color: #475569; }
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

<div class="wallet-stats-row">
    <div class="wallet-stat-box">
        <span class="wallet-stat-ico" style="background:linear-gradient(135deg,#0284c7,#2563eb);">
            <svg viewBox="0 0 24 24"><rect x="8" y="2" width="8" height="4" rx="1.5"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 13 2 2 4-4"/></svg>
        </span>
        <div>
            <div class="wallet-stat-num"><?= (int)$stats['available'] ?></div>
            <div class="wallet-stat-lbl">Ujian Aktif</div>
        </div>
    </div>
    <div class="wallet-stat-box">
        <span class="wallet-stat-ico" style="background:linear-gradient(135deg,#7c3aed,#4f46e5);">
            <svg viewBox="0 0 24 24"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
        </span>
        <div>
            <div class="wallet-stat-num"><?= (int)($stats['subjects'] ?? 0) ?></div>
            <div class="wallet-stat-lbl">Total Mapel</div>
        </div>
    </div>
    <div class="wallet-stat-box">
        <span class="wallet-stat-ico" style="background:linear-gradient(135deg,#10b981,#059669);">
            <svg viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></svg>
        </span>
        <div>
            <div class="wallet-stat-num"><?= (int)$stats['completed'] ?></div>
            <div class="wallet-stat-lbl">Sudah Selesai</div>
        </div>
    </div>
    <div class="wallet-stat-box">
        <span class="wallet-stat-ico" style="background:linear-gradient(135deg,#f59e0b,#d97706);">
            <svg viewBox="0 0 24 24"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg>
        </span>
        <div>
            <div class="wallet-stat-num"><?= htmlspecialchars(number_format((float)$stats['average'], 1, '.', ''), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="wallet-stat-lbl">Rata-rata Nilai</div>
        </div>
    </div>
</div>

<?php
$upcoming = array_values(array_filter($exams, static fn (array $e): bool => (int)$e['now_epoch'] < (int)$e['opens_epoch']));
$floatingExam = null;
$floatingMode = '';
foreach ($exams as $ex) {
    if (($ex['session_status'] ?? null) === 'in_progress') {
        $floatingExam = $ex;
        $floatingMode = 'in_progress';
        break;
    }
}
if ($floatingExam === null) {
    foreach ($exams as $ex) {
        $st = $ex['session_status'] ?? null;
        $n = (int)$ex['now_epoch'];
        $o = (int)$ex['opens_epoch'];
        $c = (int)$ex['closes_epoch'];
        if ($n >= $o && $n < $c && !in_array($st, ['submitted', 'expired', 'cancelled'], true)) {
            $floatingExam = $ex;
            $floatingMode = 'ready';
            break;
        }
    }
}
if ($floatingExam === null && !empty($upcoming)) {
    $floatingExam = $upcoming[0];
    $floatingMode = 'upcoming';
}
?>

<?php if ($floatingExam !== null): ?>
<style>
.floating-exam-pill {
    background: linear-gradient(135deg, #0f172a, #1e293b);
    color: #ffffff;
    border: 1px solid rgba(255,255,255,0.14);
    border-radius: 18px;
    padding: 14px 18px;
    margin-bottom: 20px;
    box-shadow: 0 12px 28px rgba(15,23,42,0.18);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
}
.floating-exam-info { min-width: 0; flex: 1; }
.floating-exam-tag { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #38bdf8; margin-bottom: 2px; }
.floating-exam-title { font-size: 15px; font-weight: 800; color: #ffffff; }
.floating-exam-timer { font-size: 13px; font-weight: 700; color: #fde047; font-variant-numeric: tabular-nums; margin-top: 2px; }
</style>
<div class="floating-exam-pill" id="floatingExamPill" data-target-epoch="<?= (int)$floatingExam['opens_epoch'] ?>" data-now-epoch="<?= (int)$floatingExam['now_epoch'] ?>" data-mode="<?= htmlspecialchars($floatingMode, ENT_QUOTES, 'UTF-8') ?>">
    <div class="floating-exam-info">
        <div class="floating-exam-tag">
            <?= $floatingMode === 'in_progress' ? 'Ujian Sedang Berlangsung' : ($floatingMode === 'ready' ? 'Ujian Siap Dimulai' : 'Menuju Waktu Ujian') ?>
        </div>
        <div class="floating-exam-title"><?= htmlspecialchars((string)$floatingExam['title'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php if ($floatingMode === 'upcoming'): ?>
            <div class="floating-exam-timer" id="floatingCountdown">Menghitung waktu...</div>
        <?php endif; ?>
    </div>
    <?php if ($floatingMode === 'in_progress'): ?>
        <a href="/student/exam/<?= (int)$floatingExam['session_id'] ?>" class="btn btn-primary" style="flex-shrink:0;">Lanjutkan Ujian</a>
    <?php elseif ($floatingMode === 'ready'): ?>
        <button type="button" class="btn btn-primary" style="flex-shrink:0;" onclick="openTokenModal(<?= (int)$floatingExam['id'] ?>, '<?= htmlspecialchars(addslashes((string)$floatingExam['title']), ENT_QUOTES, 'UTF-8') ?>')">Mulai Ujian</button>
    <?php else: ?>
        <a href="/student/exams" class="btn btn-secondary" style="flex-shrink:0;">Buka Menu Ujian</a>
    <?php endif; ?>
</div>
<script>
(function () {
    const pill = document.getElementById('floatingExamPill');
    const out = document.getElementById('floatingCountdown');
    if (!pill || !out || pill.dataset.mode !== 'upcoming') return;
    const target = parseInt(pill.dataset.targetEpoch || '0', 10);
    const serverNow = parseInt(pill.dataset.nowEpoch || '0', 10);
    const startedAt = Date.now();
    function tick() {
        const elapsed = Math.floor((Date.now() - startedAt) / 1000);
        const rem = Math.max(0, target - (serverNow + elapsed));
        const h = Math.floor(rem / 3600);
        const m = Math.floor((rem % 3600) / 60);
        const s = rem % 60;
        out.textContent = rem === 0
            ? 'Waktu ujian telah dibuka!'
            : `Mulai dalam ${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
<?php endif; ?>

<div class="dash-widgets">
    <section class="dash-panel">
        <h3>Grafik Nilai Ujian</h3>
        <p class="sub">Nilai ujian yang sudah dirilis oleh admin/guru.</p>
        <?php if (!empty($chartPoints)): ?>
            <div class="mini-bars">
                <?php foreach ($chartPoints as $pt): ?>
                    <?php $h = max(10, min(100, (float)$pt['value'])); ?>
                    <div class="mini-bar-col" title="<?= htmlspecialchars($pt['title'] . ': ' . $pt['value'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="mini-bar-val"><?= htmlspecialchars(number_format((float)$pt['value'], 0), ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="mini-bar-fill" style="height:<?= $h ?>%;"></div>
                        <span class="mini-bar-lbl"><?= htmlspecialchars($pt['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="padding:26px 12px;text-align:center;border-radius:12px;background:#f8fafc;color:#475569;font-size:13px;">
                Belum ada nilai ujian yang dirilis untuk ditampilkan pada grafik.
            </div>
        <?php endif; ?>
    </section>

    <section class="dash-panel">
        <h3>Pengumuman &amp; Informasi</h3>
        <p class="sub">Informasi terbaru dari sekolah &amp; panitia ujian.</p>
        <?php if (!empty($announcements)): ?>
            <div class="announce-list">
                <?php foreach ($announcements as $ann): ?>
                    <a href="/pengumuman/<?= htmlspecialchars((string)$ann['slug'], ENT_QUOTES, 'UTF-8') ?>" class="announce-item" target="_blank" rel="noopener">
                        <strong><?= htmlspecialchars((string)$ann['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= htmlspecialchars(mb_strimwidth(strip_tags((string)($ann['excerpt'] ?? '')), 0, 90, '...'), ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="announce-list">
                <div class="announce-item">
                    <strong>Tata Tertib Ujian CBT</strong>
                    <span>Pastikan koneksi stabil, aktifkan layar penuh, dan jangan berpindah tab selama ujian berlangsung.</span>
                </div>
            </div>
        <?php endif; ?>
    </section>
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
                        <?php $isReleased = (int)($exam['show_result'] ?? 0) === 1 || (int)($exam['is_practice'] ?? 0) === 1; ?>
                        <?php if ($isReleased): ?>
                            <a href="/student/exam/<?= (int)$exam['session_id'] ?>/result" class="btn btn-secondary btn-block">Lihat Hasil</a>
                        <?php else: ?>
                            <span class="badge badge-neutral" style="width:100%;justify-content:center;padding:9px;">Nilai Belum Dirilis</span>
                        <?php endif; ?>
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

<?php require dirname(__DIR__) . '/student/partials/token_modal.php'; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'home';
require dirname(__DIR__) . '/layouts/student.php';
