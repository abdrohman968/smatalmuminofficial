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
        <a href="/admin/exams" class="btn btn-secondary">Kembali</a>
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
                    <th style="width:128px;text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody id="participantTableBody">
                <?php if (empty($participants)): ?>
                    <tr>
                        <td colspan="8">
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
                        <?php
                        // Nama peserta dipakai sebagai argumen literal JavaScript. JSON encoding
                        // menangani kutip, backslash, dan newline dengan aman; htmlspecialchars
                        // menjaga atribut HTML tetap utuh.
                        $jsName = htmlspecialchars(
                            json_encode(
                                (string)$p['full_name'],
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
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
                            <td>
                                <div class="row-actions">
                                    <?php if ($p['session_id']): ?>
                                        <button type="button" class="icon-link" data-tip="Kamera pengawas" aria-label="Kamera pengawas" onclick="openCameraModal(<?= (int)$p['session_id'] ?>, <?= $jsName ?>)">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="14" height="12" rx="2"/><path d="m22 8.5-6 3.5 6 3.5v-7Z"/></svg>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($p['session_id'] && $p['session_status'] !== 'submitted'): ?>
                                        <button type="button" class="icon-link neutral" data-tip="Reset login" aria-label="Reset login" onclick="openResetLoginModal(<?= (int)$p['session_id'] ?>, <?= $jsName ?>)">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18.4 6.6a9 9 0 1 1-12.8 0"/><path d="M12 3v9"/></svg>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($p['session_id']): ?>
                                        <button type="button" class="icon-link danger" data-tip="Reset paksa" aria-label="Reset paksa" onclick="openHardResetModal(<?= (int)$p['session_id'] ?>, <?= $jsName ?>)">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                                        </button>
                                    <?php endif; ?>
                                    <?php if (in_array($p['session_status'], ['in_progress', 'expired'], true)): ?>
                                        <button type="button" class="icon-link neutral" data-tip="Tambah waktu" aria-label="Tambah waktu" onclick="openAddTimeModal(<?= (int)$p['session_id'] ?>, <?= $jsName ?>)">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/><path d="M17.5 3.5 20 6"/></svg>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($p['session_status'] === 'in_progress'): ?>
                                        <button type="button" class="icon-link danger" data-tip="Batalkan sesi" aria-label="Batalkan sesi" onclick="openTerminateModal(<?= (int)$p['session_id'] ?>, <?= $jsName ?>)">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/></svg>
                                        </button>
                                    <?php elseif (in_array($p['session_status'], ['expired', 'cancelled'], true)): ?>
                                        <button type="button" class="icon-link neutral" data-tip="Reset sesi" aria-label="Reset sesi" onclick="openResetModal(<?= (int)$p['session_id'] ?>, <?= $jsName ?>)">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
                                        </button>
                                    <?php else: ?>
                                        <span class="cell-muted">Belum Aktif</span>
                                    <?php endif; ?>
                                </div>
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

<div id="cameraModal" class="modal-backdrop">
    <div class="modal is-lg">
        <div class="modal-header">
            <h3>Rekaman Kamera Pengawas</h3>
            <button type="button" class="modal-close" onclick="closeCameraModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="cameraLoading" class="integrity-loading">Memuat rekaman kamera...</div>
            <div id="cameraContent" style="display:none;">
                <p class="modal-context">Peserta: <strong id="cameraParticipant"></strong></p>
                <div id="cameraGrid" class="proctor-grid"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeCameraModal()">Tutup</button>
        </div>
    </div>
</div>

<div id="addTimeModal" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Tambah Waktu Pengerjaan</h3>
            <button type="button" class="modal-close" onclick="closeAddTimeModal()">&times;</button>
        </div>
        <form onsubmit="submitAddTime(event)">
            <input type="hidden" id="addTimeSessionId">
            <div class="modal-body">
                <p class="modal-context">Peserta: <strong id="addTimeStudentName"></strong></p>
                <p class="modal-context" style="font-size:12.5px;">Jika waktu siswa sudah habis, sesi dibuka kembali dan siswa melanjutkan dari jawaban terakhir.</p>
                <div class="field">
                    <label class="field-label" for="addTimeMinutes">Tambahan Menit (1–120)</label>
                    <input type="number" id="addTimeMinutes" class="form-control" value="15" min="1" max="120" required>
                </div>
                <div class="field mb-0">
                    <label class="field-label" for="addTimeReason">Alasan Penambahan</label>
                    <textarea id="addTimeReason" class="form-control" rows="2" placeholder="Misal: gangguan listrik / laptop restart" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAddTimeModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah Waktu</button>
            </div>
        </form>
    </div>
</div>

<div id="terminateModal" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Batalkan Sesi</h3>
            <button type="button" class="modal-close" onclick="closeTerminateModal()">&times;</button>
        </div>
        <form onsubmit="submitTerminate(event)">
            <input type="hidden" id="terminateSessionId">
            <div class="modal-body">
                <p class="modal-context">Peserta: <strong id="terminateStudentName"></strong></p>
                <div class="alert alert-danger" style="font-size:12.5px;margin-bottom:14px;">Sesi dihentikan dan ditandai <strong>Dibatalkan</strong>.</div>
                <div class="field mb-0">
                    <label class="field-label" for="terminateReason">Alasan Pembatalan <span style="color:var(--danger)">*</span></label>
                    <textarea id="terminateReason" class="form-control" rows="3" placeholder="Catatan dan bukti pengawasan..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeTerminateModal()">Batal</button>
                <button type="submit" class="btn btn-danger">Konfirmasi Pembatalan</button>
            </div>
        </form>
    </div>
</div>

<div id="resetModal" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Reset Sesi Ujian</h3>
            <button type="button" class="modal-close" onclick="closeResetModal()">&times;</button>
        </div>
        <form onsubmit="submitReset(event)">
            <input type="hidden" id="resetSessionId">
            <div class="modal-body">
                <p class="modal-context">Peserta: <strong id="resetStudentName"></strong></p>
                <div class="alert alert-warning" style="font-size:12.5px;margin-bottom:14px;">Jawaban terakhir dipertahankan. Siswa melanjutkan dengan sisa waktu asli; bila sudah habis, durasi dihitung ulang.</div>
                <div class="field mb-0">
                    <label class="field-label" for="resetReason">Alasan Reset <span style="color:var(--danger)">*</span></label>
                    <textarea id="resetReason" class="form-control" rows="2" placeholder="Misal: perangkat rusak total" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeResetModal()">Batal</button>
                <button type="submit" class="btn btn-danger">Reset Sesi Sekarang</button>
            </div>
        </form>
    </div>
</div>

<div id="resetLoginModal" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Reset Login Siswa</h3>
            <button type="button" class="modal-close" onclick="closeModalById('resetLoginModal')">&times;</button>
        </div>
        <form onsubmit="submitResetLogin(event)">
            <input type="hidden" id="resetLoginSessionId">
            <div class="modal-body">
                <p class="modal-context">Peserta: <strong id="resetLoginStudentName"></strong></p>
                <div class="alert alert-warning" style="font-size:12.5px;margin-bottom:14px;">Siswa langsung dikeluarkan. Jawaban dan nilai tetap tersimpan, dan ujian dapat dilanjutkan setelah login ulang.</div>
                <div class="field mb-0">
                    <label class="field-label" for="resetLoginReason">Alasan <span style="color:var(--danger)">*</span></label>
                    <textarea id="resetLoginReason" class="form-control" rows="2" placeholder="Misal: akun dipakai orang lain" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModalById('resetLoginModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Keluarkan Siswa</button>
            </div>
        </form>
    </div>
</div>

<div id="hardResetModal" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Reset Paksa Ujian</h3>
            <button type="button" class="modal-close" onclick="closeModalById('hardResetModal')">&times;</button>
        </div>
        <form onsubmit="submitHardReset(event)">
            <input type="hidden" id="hardResetSessionId">
            <div class="modal-body">
                <p class="modal-context">Peserta: <strong id="hardResetStudentName"></strong></p>
                <div class="alert alert-danger" style="font-size:12.5px;margin-bottom:14px;">Semua jawaban dan nilai dihapus dan dikembalikan ke nol. Siswa tetap dapat mengerjakan lagi sesuai jadwal. Tidak dapat dibatalkan.</div>
                <div class="field mb-0">
                    <label class="field-label" for="hardResetReason">Alasan <span style="color:var(--danger)">*</span></label>
                    <textarea id="hardResetReason" class="form-control" rows="2" placeholder="Misal: soal bocor atau ujian error" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModalById('hardResetModal')">Batal</button>
                <button type="submit" class="btn btn-danger">Reset ke Nol</button>
            </div>
        </form>
    </div>
</div>

<script>
const examId = <?= (int)$exam['id'] ?>;
const csrfToken = <?= json_encode($csrf) ?>;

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

async function openCameraModal(sessionId, name) {
    document.getElementById('cameraLoading').style.display = 'block';
    document.getElementById('cameraContent').style.display = 'none';
    document.getElementById('cameraModal').classList.add('open');
    try {
        const res = await fetch(`/api/monitoring/sessions/${sessionId}/camera`);
        const data = await res.json();
        if (data.ok) {
            document.getElementById('cameraParticipant').textContent = name;
            const grid = document.getElementById('cameraGrid');
            grid.innerHTML = '';
            if (!data.shots || data.shots.length === 0) {
                grid.innerHTML = '<div class="proctor-empty">Belum ada rekaman kamera.</div>';
            } else {
                data.shots.forEach(function (s) {
                    const item = document.createElement('div');
                    item.className = 'proctor-item';
                    const img = document.createElement('img');
                    img.src = `/api/monitoring/sessions/${sessionId}/camera/${s.id}`;
                    img.loading = 'lazy';
                    img.alt = 'Snapshot kamera ' + s.taken_at;
                    const cap = document.createElement('span');
                    cap.className = 'proctor-caption';
                    cap.textContent = s.taken_at;
                    item.appendChild(img);
                    item.appendChild(cap);
                    grid.appendChild(item);
                });
            }
            document.getElementById('cameraLoading').style.display = 'none';
            document.getElementById('cameraContent').style.display = 'block';
        }
    } catch (err) {
        window.showToast({ variant: 'danger', message: 'Gagal memuat rekaman kamera.' });
        closeCameraModal();
    }
}
function closeCameraModal() { document.getElementById('cameraModal').classList.remove('open'); }

function openAddTimeModal(sessionId, name) {
    document.getElementById('addTimeSessionId').value = sessionId;
    document.getElementById('addTimeStudentName').textContent = name;
    document.getElementById('addTimeModal').classList.add('open');
}
function closeAddTimeModal() { document.getElementById('addTimeModal').classList.remove('open'); }
/* Proteksi klik ganda pada aksi destruktif: tombol dinonaktifkan saat fetch berjalan */
function setModalBusy(e, busy) {
    const btn = e.target.querySelector('button[type="submit"]');
    if (!btn) return;
    if (busy) {
        btn.disabled = true;
        btn.dataset.origText = btn.textContent;
        btn.textContent = 'Memproses...';
    } else {
        btn.disabled = false;
        btn.textContent = btn.dataset.origText || btn.textContent;
    }
}

async function submitAddTime(e) {
    e.preventDefault();
    setModalBusy(e, true);
    const sid = document.getElementById('addTimeSessionId').value;
    const minutes = document.getElementById('addTimeMinutes').value;
    const reason = document.getElementById('addTimeReason').value;
    try {
        const res = await fetch(`/api/monitoring/sessions/${sid}/add-time`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ minutes: minutes, reason: reason })
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal menambah waktu.');
        window.showToast({ variant: 'success', message: data.message });
        setTimeout(() => location.reload(), 700);
    } catch (err) {
        setModalBusy(e, false);
        window.showToast({ variant: 'danger', message: err.message });
    }
}

function openTerminateModal(sessionId, name) {
    document.getElementById('terminateSessionId').value = sessionId;
    document.getElementById('terminateStudentName').textContent = name;
    document.getElementById('terminateModal').classList.add('open');
}
function closeTerminateModal() { document.getElementById('terminateModal').classList.remove('open'); }
async function submitTerminate(e) {
    e.preventDefault();
    setModalBusy(e, true);
    const sid = document.getElementById('terminateSessionId').value;
    const reason = document.getElementById('terminateReason').value;
    try {
        const res = await fetch(`/api/monitoring/sessions/${sid}/terminate`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ reason: reason })
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal membatalkan sesi.');
        window.showToast({ variant: 'success', message: data.message });
        setTimeout(() => location.reload(), 700);
    } catch (err) {
        setModalBusy(e, false);
        window.showToast({ variant: 'danger', message: err.message });
    }
}

function openResetModal(sessionId, name) {
    document.getElementById('resetSessionId').value = sessionId;
    document.getElementById('resetStudentName').textContent = name;
    document.getElementById('resetModal').classList.add('open');
}
function closeResetModal() { document.getElementById('resetModal').classList.remove('open'); }
async function submitReset(e) {
    e.preventDefault();
    setModalBusy(e, true);
    const sid = document.getElementById('resetSessionId').value;
    const reason = document.getElementById('resetReason').value;
    try {
        const res = await fetch(`/api/monitoring/sessions/${sid}/reset`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ reason: reason })
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal mereset sesi.');
        window.showToast({ variant: 'success', message: data.message });
        setTimeout(() => location.reload(), 700);
    } catch (err) {
        setModalBusy(e, false);
        window.showToast({ variant: 'danger', message: err.message });
    }
}

function closeModalById(id) { document.getElementById(id).classList.remove('open'); }
function openResetLoginModal(sessionId, name) {
    document.getElementById('resetLoginSessionId').value = sessionId;
    document.getElementById('resetLoginStudentName').textContent = name;
    document.getElementById('resetLoginModal').classList.add('open');
}
function openHardResetModal(sessionId, name) {
    document.getElementById('hardResetSessionId').value = sessionId;
    document.getElementById('hardResetStudentName').textContent = name;
    document.getElementById('hardResetModal').classList.add('open');
}
async function submitResetLogin(e) {
    e.preventDefault();
    setModalBusy(e, true);
    const sid = document.getElementById('resetLoginSessionId').value;
    const reason = document.getElementById('resetLoginReason').value;
    try {
        const res = await fetch(`/api/monitoring/sessions/${sid}/reset-login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ reason: reason })
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal mereset login siswa.');
        window.showToast({ variant: 'success', message: data.message });
        setTimeout(() => location.reload(), 700);
    } catch (err) {
        setModalBusy(e, false);
        window.showToast({ variant: 'danger', message: err.message });
    }
}
async function submitHardReset(e) {
    e.preventDefault();
    setModalBusy(e, true);
    const sid = document.getElementById('hardResetSessionId').value;
    const reason = document.getElementById('hardResetReason').value;
    try {
        const res = await fetch(`/api/monitoring/sessions/${sid}/reset-hard`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ reason: reason })
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal mereset paksa ujian.');
        window.showToast({ variant: 'success', message: data.message });
        setTimeout(() => location.reload(), 700);
    } catch (err) {
        setModalBusy(e, false);
        window.showToast({ variant: 'danger', message: err.message });
    }
}
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'monitoring';
require dirname(__DIR__, 2) . '/layouts/admin.php';
