<?php
ob_start();
/**
 * @var array $user
 * @var array $exam
 * @var array $participants
 * @var array $metrics
 * @var array $classes
 * @var array $pagination
 * @var array $filters
 * @var string $csrf
 */
$totalQuestions = max(1, (int)$exam['total_questions']);
?>
<div class="page-head">
    <div class="page-title">
        <h1>Live Monitoring: <?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($exam['subject_code'] . ' - ' . $exam['subject_name'], ENT_QUOTES, 'UTF-8') ?> &bull; Durasi <?= (int)$exam['duration_minutes'] ?> menit</p>
    </div>
    <div class="page-actions">
        <span class="live-chip"><span class="pulse-dot"></span> Auto-Sync 10s</span>
        <a href="/admin/monitoring" class="btn btn-secondary">Kembali ke Monitoring</a>
    </div>
</div>

<div class="stats-grid monitoring-stats">
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Siswa Terdaftar</span>
            <span class="stat-value" id="val-eligible"><?= (int)$metrics['eligible'] ?></span>
            <span class="stat-desc">Total siswa dari kelas peserta</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Sedang Ujian</span>
            <span class="stat-value" id="val-in-progress"><?= (int)$metrics['in_progress'] ?></span>
            <span class="stat-desc"><span id="txt-online"><?= (int)$metrics['online'] ?></span> peserta online</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-sky">
            <svg viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Selesai</span>
            <span class="stat-value" id="val-submitted"><?= (int)$metrics['submitted'] ?></span>
            <span class="stat-desc"><?= (int)$metrics['expired'] ?> sesi waktu habis</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Perlu Ditinjau</span>
            <span class="stat-value" id="val-flagged"><?= (int)$metrics['flagged'] ?></span>
            <span class="stat-desc">Indikasi pindah tab / keluar fullscreen</span>
        </span>
    </div>
</div>

<form method="get" action="/admin/exams/<?= (int)$exam['id'] ?>/monitoring" class="filter-card" data-auto-filter>
    <div class="filter-grid monitoring-filter-grid">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Nama atau NIS peserta..." aria-label="Cari nama atau NIS peserta" value="<?= htmlspecialchars((string)($filters['search'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="class_id" class="filter-select" aria-label="Kelas">
            <option value="">Semua Kelas</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?= (int)$class['id'] ?>" <?= ((string)$filters['class_id'] === (string)$class['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string)$class['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="filter-select" aria-label="Status sesi">
            <option value="">Semua Status</option>
            <option value="in_progress" <?= ($filters['status'] === 'in_progress') ? 'selected' : '' ?>>Sedang Mengerjakan</option>
            <option value="not_started" <?= ($filters['status'] === 'not_started') ? 'selected' : '' ?>>Belum Mulai</option>
            <option value="submitted" <?= ($filters['status'] === 'submitted') ? 'selected' : '' ?>>Sudah Selesai</option>
            <option value="expired" <?= ($filters['status'] === 'expired') ? 'selected' : '' ?>>Waktu Habis</option>
            <option value="cancelled" <?= ($filters['status'] === 'cancelled') ? 'selected' : '' ?>>Dibatalkan</option>
        </select>
        <select name="flagged" class="filter-select" aria-label="Sinyal peringatan">
            <option value="">Semua</option>
            <option value="1" <?= ((string)$filters['flagged'] === '1') ? 'selected' : '' ?>>Hanya Terflag</option>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:140px;">NIS / Kelas</th>
                    <th style="width: 260px;">Nama Peserta</th>
                    <th style="width:110px;">Koneksi</th>
                    <th style="width:130px;">Status Sesi</th>
                    <th style="width:130px;">Progres</th>
                    <th style="width:110px;">Sisa Waktu</th>
                    <th style="width:120px;">Fokus</th>
                </tr>
            </thead>
            <tbody id="participantTableBody">
                <?php if (empty($participants)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                                </span>
                                <h3>Belum Ada Peserta</h3>
                                <p>Tidak ada data peserta yang cocok dengan kriteria filter saat ini.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($participants as $p): ?>
                        <tr id="row-student-<?= (int)$p['student_id'] ?>">
                            <td>
                                <div class="cell-title"><?= htmlspecialchars((string)$p['student_number'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="cell-sub"><?= htmlspecialchars((string)$p['class_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <div class="cell-title"><?= htmlspecialchars((string)$p['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if ($p['ip_address']): ?>
                                    <div class="cell-sub">IP <?= htmlspecialchars((string)$p['ip_address'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['is_online']): ?>
                                    <span class="badge badge-success"><span class="status-dot status-online"></span> Online</span>
                                <?php elseif ($p['session_status'] === 'in_progress'): ?>
                                    <span class="badge badge-warning" title="Tidak ada denyut aktivitas dalam 60 detik">Idle</span>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['session_status'] === 'in_progress'): ?>
                                    <span class="badge badge-warning">Sedang Mengerjakan</span>
                                <?php elseif ($p['session_status'] === 'submitted'): ?>
                                    <span class="badge badge-success">Selesai</span>
                                <?php elseif ($p['session_status'] === 'expired'): ?>
                                    <span class="badge badge-danger">Waktu Habis</span>
                                <?php elseif ($p['session_status'] === 'cancelled'): ?>
                                    <span class="badge badge-danger">Dibatalkan</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">Belum Mulai</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['session_id']): ?>
                                    <?php $answered = (int)$p['answered_count']; $pct = min(100, (int)round(($answered / $totalQuestions) * 100)); ?>
                                    <div style="font-size:12.5px;font-weight:700;color:var(--ink-700);"><?= $answered ?> / <?= (int)$exam['total_questions'] ?> soal</div>
                                    <div class="mini-progress"><span style="width:<?= $pct ?>%;"></span></div>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['session_status'] === 'in_progress' && $p['remaining_seconds'] !== null): ?>
                                    <span class="timer-chip mono"><?= sprintf('%02d:%02d', floor($p['remaining_seconds'] / 60), $p['remaining_seconds'] % 60) ?></span>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$p['warning_count'] > 0): ?>
                                    <button type="button" class="badge badge-warning badge-as-action" onclick="openIntegrityModal(<?= (int)$p['session_id'] ?>)" title="Lihat detail kejadian">
                                        <?= (int)$p['warning_count'] ?> Peringatan
                                    </button>
                                <?php elseif ($p['session_id']): ?>
                                    <span class="badge badge-success">Aman</span>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pagination['last_page'] > 1): ?>
        <div class="table-footer">
            <span class="muted">Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['last_page'] ?> &bull; <?= (int)$pagination['total'] ?> peserta</span>
            <div class="pagination-links">
                <?php if ($pagination['page'] > 1): ?>
                    <a href="?page=<?= (int)$pagination['page'] - 1 ?>&search=<?= urlencode((string)$filters['search']) ?>&class_id=<?= urlencode((string)$filters['class_id']) ?>&status=<?= urlencode((string)$filters['status']) ?>&flagged=<?= urlencode((string)$filters['flagged']) ?>" class="page-link">Sebelumnya</a>
                <?php endif; ?>
                <?php if ($pagination['page'] < $pagination['last_page']): ?>
                    <a href="?page=<?= (int)$pagination['page'] + 1 ?>&search=<?= urlencode((string)$filters['search']) ?>&class_id=<?= urlencode((string)$filters['class_id']) ?>&status=<?= urlencode((string)$filters['status']) ?>&flagged=<?= urlencode((string)$filters['flagged']) ?>" class="page-link">Berikutnya</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<div id="integrityModal" class="modal-backdrop">
    <div class="modal is-lg">
        <div class="modal-header">
            <h3>Kronologi Kejadian Browser</h3>
            <button type="button" class="modal-close" onclick="closeIntegrityModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="integrityLoading" class="integrity-loading">Memuat rincian aktivitas...</div>
            <div id="integrityContent" style="display:none;">
                <p class="modal-context">
                    Peserta: <strong id="integParticipant"></strong> &bull; Ambang batas: <span id="integThreshold"></span>
                </p>
                <div class="integrity-scroll">
                    <table class="integrity-table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Sinyal</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody id="integEventsTable"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeIntegrityModal()">Tutup</button>
        </div>
    </div>
</div>

<script>
const examId = <?= (int)$exam['id'] ?>;

async function pollMonitoring() {
    try {
        const urlParams = new URLSearchParams(window.location.search);
        const res = await fetch(`/api/monitoring/exams/${examId}/poll?` + urlParams.toString());
        const data = await res.json();
        if (data.ok && data.metrics) {
            document.getElementById('val-eligible').textContent = data.metrics.eligible;
            document.getElementById('val-in-progress').textContent = data.metrics.in_progress;
            document.getElementById('val-submitted').textContent = data.metrics.submitted;
            document.getElementById('val-flagged').textContent = data.metrics.flagged;
            document.getElementById('txt-online').textContent = data.metrics.online;
        }
    } catch (_) {}
}
setInterval(pollMonitoring, 10000);

function appendIntegrityCell(tr, value, className, asStrong) {
    const cell = document.createElement('td');
    if (className && !asStrong) cell.className = className;
    const target = asStrong ? document.createElement('strong') : cell;
    if (asStrong) {
        target.className = className;
        cell.appendChild(target);
    }
    target.textContent = value === null || value === undefined ? '' : String(value);
    tr.appendChild(cell);
}

async function openIntegrityModal(sessionId) {
    document.getElementById('integrityLoading').style.display = 'block';
    document.getElementById('integrityContent').style.display = 'none';
    document.getElementById('integrityModal').classList.add('open');
    try {
        const res = await fetch(`/api/monitoring/sessions/${sessionId}/integrity`);
        const data = await res.json();
        if (data.ok && data.data) {
            const s = data.data.session;
            const events = data.data.events;
            document.getElementById('integParticipant').textContent = `${s.full_name} (${s.student_number})`;
            document.getElementById('integThreshold').textContent = `${s.max_tab_warnings} peringatan maksimal`;
            const tbody = document.getElementById('integEventsTable');
            tbody.innerHTML = '';
            if (events.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" class="integrity-empty">Tidak ada catatan kejadian.</td></tr>';
            } else {
                events.forEach(function (e) {
                    const tr = document.createElement('tr');
                    let detailsStr = '-';
                    try {
                        const d = JSON.parse(e.details);
                        const parts = [];
                        if (d.visibility) parts.push('Visibility: ' + d.visibility);
                        if (d.fullscreen !== undefined) parts.push('Fullscreen: ' + (d.fullscreen ? 'Ya' : 'Tidak'));
                        if (parts.length > 0) detailsStr = parts.join(' ');
                    } catch (_) {}
                    appendIntegrityCell(tr, e.occurred_at);
                    appendIntegrityCell(tr, e.event_type, 'event-type', true);
                    appendIntegrityCell(tr, detailsStr, 'event-detail');
                    tbody.appendChild(tr);
                });
            }
            document.getElementById('integrityLoading').style.display = 'none';
            document.getElementById('integrityContent').style.display = 'block';
        }
    } catch (err) {
        window.showToast({ variant: 'danger', message: 'Gagal memuat log integritas: ' + err.message });
        closeIntegrityModal();
    }
}
function closeIntegrityModal() { document.getElementById('integrityModal').classList.remove('open'); }

</script>

<?php
$content = ob_get_clean();
$activeMenu = 'monitoring';
require dirname(__DIR__, 2) . '/layouts/admin.php';
