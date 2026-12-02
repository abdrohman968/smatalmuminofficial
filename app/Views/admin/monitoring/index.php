<?php
ob_start();
/**
 * @var array $rows
 * @var string $search
 * @var int|null $subjectId
 * @var int|null $classId
 * @var array $subjects
 * @var array $classes
 * @var array $pagination
 * @var string $csrf
 */
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            </span>
            Monitoring Ujian
        </h1>
        <p>Pantau aktivitas siswa dan status ujian secara real-time.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-soft-danger" onclick="openModal('modalResetAllSessions')">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 21v-5h5"/></svg>
            Reset Semua Sesi
        </button>
        <button type="button" class="btn btn-secondary" id="autoRefreshBtn">
            <span class="status-dot status-online" style="margin-right:2px;"></span>
            <span id="autoRefreshLabel">Auto Refresh (30s)</span>
        </button>
    </div>
</div>

<form method="get" action="/admin/monitoring" class="monitoring-filter-bar" data-auto-filter>
    <div class="search-box">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
        <input type="text" name="search" placeholder="Cari Nama atau NISN..." aria-label="Cari nama atau NISN" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <select name="subject_id" class="filter-select" aria-label="Filter mata pelajaran">
        <option value="">Semua Mapel</option>
        <?php
        $subjectOptionsSelected = $subjectId;
        require dirname(__DIR__, 1) . '/subjects/_subject_options.php';
        ?>
    </select>
    <select name="class_id" class="filter-select" aria-label="Filter kelas">
        <option value="">Semua Kelas</option>
        <?php foreach ($classes as $cls): ?>
            <option value="<?= (int)$cls['id'] ?>" <?= $classId === (int)$cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$cls['name'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="sr-only">Terapkan filter</button>
</form>

<div id="bulkResetBar" class="bulk-bar bulk-bar--floating" hidden>
    <span id="bulkCount">0 dipilih</span>
    <div class="bulk-actions">
    <form method="post" action="/admin/monitoring/reset-login-selected"
          data-confirm="Keluarkan siswa terpilih dari akunnya? Jawaban dan nilai tetap tersimpan, dan ujian dapat dilanjutkan setelah login ulang."
          data-confirm-title="Reset Login Terpilih?"
          data-confirm-ok="Keluarkan Siswa">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="session_ids" class="bulk-session-ids">
        <button type="submit" class="btn btn-sm">Reset Login Terpilih</button>
    </form>
    <form method="post" action="/admin/monitoring/reset-selected"
          data-confirm="Aktifkan ulang sesi terpilih? Siswa melanjutkan dari jawaban terakhirnya."
          data-confirm-title="Buka Sesi Terpilih?"
          data-confirm-ok="Aktifkan Ulang">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="session_ids" class="bulk-session-ids">
        <button type="submit" class="btn btn-sm">Buka Sesi Terpilih</button>
    </form>
    <form method="post" action="/admin/monitoring/reset-hard-selected"
          data-confirm="RESET PAKSA siswa terpilih? Semua jawaban dan nilai mereka dihapus dan dikembalikan ke nol. Siswa tetap bisa mengerjakan lagi sesuai jadwal. Tidak dapat dibatalkan."
          data-confirm-title="Reset Paksa Terpilih?"
          data-confirm-ok="Ya, Reset ke Nol">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="session_ids" class="bulk-session-ids">
        <button type="submit" class="btn btn-danger btn-sm">Reset Paksa Terpilih</button>
    </form>
    </div>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 44px;"><input type="checkbox" id="checkAll" aria-label="Pilih semua baris"></th>
                    <th style="width: 240px;">NAMA SISWA</th>
                    <th style="width: 140px;">STATUS</th>
                    <th style="width: 150px;">PROGRES</th>
                    <th>SISA WAKTU</th>
                    <th style="width: 120px;">PELANGGARAN</th>
                    <th style="width: 60px; text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </span>
                                <h3>Tidak Ada Data Siswa</h3>
                                <p>Belum ada siswa aktif yang dapat dipantau.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <?php
                        $lastActivity = $r['last_heartbeat_at'] ?: $r['started_at'];
                        $lastTs = $lastActivity ? strtotime((string)$lastActivity) : null;
                        $isOnline = $r['session_status'] === 'in_progress' && $lastTs !== null && (time() - $lastTs) <= 60;
                        $sessionId = (int)($r['session_id'] ?? 0);
                        $hasSession = $sessionId > 0;
                        $status = (string)($r['session_status'] ?? '');
                        $studentNameJs = htmlspecialchars(
                            json_encode(
                                (string)$r['full_name'],
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        $studentNameEsc = htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8');
                        $answered = (int)($r['answered_count'] ?? 0);
                        $totalQ = (int)($r['exam_total_questions'] ?? 0);
                        $warnings = (int)($r['warning_count'] ?? 0);
                        $checkable = $hasSession && in_array($status, ['in_progress', 'submitted', 'expired', 'cancelled'], true);
                        ?>
                        <tr>
                            <td>
                                <?php if ($checkable): ?>
                                    <input type="checkbox" class="row-check" value="<?= $sessionId ?>" aria-label="Pilih <?= $studentNameEsc ?>">
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="cell-title"><?= htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="cell-sub"><?= htmlspecialchars((string)($r['nisn'] ?? $r['student_number'] ?? '-'), ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars((string)($r['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td>
                                <?php if ($isOnline): ?>
                                    <span class="badge badge-success"><span class="status-dot"></span> ONLINE</span>
                                <?php elseif ($status === 'in_progress'): ?>
                                    <span class="badge badge-warning"><span class="status-dot"></span> TERPUTUS</span>
                                <?php elseif ($status === 'submitted'): ?>
                                    <span class="badge badge-info">SELESAI</span>
                                <?php elseif ($status === 'expired'): ?>
                                    <span class="badge badge-neutral">KEDALUWARSA</span>
                                <?php elseif ($status === 'cancelled'): ?>
                                    <span class="badge badge-danger">DIBATALKAN</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral"><span class="status-dot status-offline"></span> OFFLINE</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hasSession && $totalQ > 0): ?>
                                    <?php $pct = min(100, (int)round(($answered / $totalQ) * 100)); ?>
                                    <div style="font-size:12.5px;font-weight:700;color:var(--ink-700);"><?= $answered ?> / <?= $totalQ ?> soal</div>
                                    <div class="mini-progress"><span style="width:<?= $pct ?>%;"></span></div>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($r['exam_title'])): ?>
                                    <div style="font-size:13px;font-weight:600;color:var(--ink-700);"><?= htmlspecialchars((string)$r['exam_title'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php $remaining = (int)($r['remaining_seconds'] ?? 0); ?>
                                    <?php if ($status === 'in_progress' && $remaining > 0): ?>
                                        <span class="timer-chip mono"><?= sprintf('%02d:%02d', intdiv($remaining, 60), $remaining % 60) ?></span>
                                    <?php elseif ($status === 'in_progress'): ?>
                                        <span class="cell-sub">Waktu habis</span>
                                    <?php else: ?>
                                        <span class="cell-muted">-</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$hasSession): ?>
                                    <span class="cell-muted">-</span>
                                <?php elseif ($warnings > 0): ?>
                                    <button type="button" class="badge badge-warning badge-as-action" onclick="openIntegrityModal(<?= $sessionId ?>)" title="Lihat kronologi kejadian">
                                        <?= $warnings ?> Peringatan
                                    </button>
                                <?php else: ?>
                                    <span class="badge badge-success">Aman</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($hasSession): ?>
                                    <div class="menu-wrap">
                                        <button type="button" class="icon-link" aria-label="Menu aksi" onclick="toggleRowMenu(event, this)">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                        </button>
                                        <div class="menu-pop">
                                            <?php if (!empty($r['exam_id'])): ?>
                                                <a class="menu-item" href="/admin/exams/<?= (int)$r['exam_id'] ?>/monitoring">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                                                    Pantau Ujian
                                                </a>
                                            <?php endif; ?>
                                            <button type="button" class="menu-item" onclick="openCameraModal(<?= $sessionId ?>, <?= $studentNameJs ?>)">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="6" width="14" height="12" rx="2"/><path d="m22 8.5-6 3.5 6 3.5v-7Z"/></svg>
                                                Kamera Pengawas
                                            </button>
                                            <button type="button" class="menu-item" onclick="openIntegrityModal(<?= $sessionId ?>)">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 4 6v6c0 4.5 3.4 7.6 8 9 4.6-1.4 8-4.5 8-9V6l-8-3Z"/><path d="M12 8v4M12 16h.01"/></svg>
                                                Kronologi Integritas
                                            </button>
                                            <button type="button" class="menu-item" <?= $status !== 'submitted' ? '' : 'disabled' ?> onclick="openResetLoginModal(<?= $sessionId ?>, <?= $studentNameJs ?>)">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18.4 6.6a9 9 0 1 1-12.8 0"/><path d="M12 3v9"/></svg>
                                                Reset Login
                                            </button>
                                            <button type="button" class="menu-item danger" onclick="openHardResetModal(<?= $sessionId ?>, <?= $studentNameJs ?>)">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                                                Reset Paksa
                                            </button>
                                            <button type="button" class="menu-item" <?= in_array($status, ['in_progress', 'expired'], true) ? '' : 'disabled' ?> onclick="openAddTimeModal(<?= $sessionId ?>, <?= $studentNameJs ?>)">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                                Tambah Waktu
                                            </button>
                                            <?php if ($status === 'in_progress'): ?>
                                                <button type="button" class="menu-item danger" onclick="openTerminateModal(<?= $sessionId ?>, <?= $studentNameJs ?>)">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                    Batalkan Sesi
                                                </button>
                                            <?php elseif (in_array($status, ['expired', 'cancelled'], true)): ?>
                                                <button type="button" class="menu-item" onclick="openResetModal(<?= $sessionId ?>, <?= $studentNameJs ?>)">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                                                    Buka Sesi
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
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
</div>

<?php
$subjectQs = array_filter(['search' => $search, 'subject_id' => $subjectId, 'class_id' => $classId], static fn($v): bool => $v !== null && $v !== '');
?>
<?php if ($pagination['last_page'] > 1): ?>
    <div class="exam-pagination">
        <span>Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['last_page'] ?> &bull; <?= (int)$pagination['total'] ?> siswa</span>
        <div class="pagination-links">
            <?php if ($pagination['page'] > 1): ?>
                <a class="page-link" href="?<?= htmlspecialchars(http_build_query(['page' => $pagination['page'] - 1] + $subjectQs), ENT_QUOTES, 'UTF-8') ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
            <?php endif; ?>
            <?php if ($pagination['page'] < $pagination['last_page']): ?>
                <a class="page-link" href="?<?= htmlspecialchars(http_build_query(['page' => $pagination['page'] + 1] + $subjectQs), ENT_QUOTES, 'UTF-8') ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div id="modalResetAllSessions" class="modal-backdrop">
    <div class="dialog-card">
        <div class="dialog-icon warning">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5"/><path d="M12 17h.01"/><circle cx="12" cy="12" r="9"/></svg>
        </div>
        <h2 class="dialog-title">Reset Semua Sesi?</h2>
        <p class="dialog-text">Sesi terhenti diaktifkan ulang; jawaban tersimpan, siswa melanjutkan dengan sisa waktu asli (durasi penuh bila sudah lewat). Sesi selesai tidak diubah.</p>
        <form method="post" action="/admin/monitoring/reset-all">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="dialog-actions">
                <button type="submit" class="btn btn-danger">Ya, Reset Semua</button>
                <button type="button" class="btn btn-gray" onclick="closeModal('modalResetAllSessions')">Batal</button>
            </div>
        </form>
    </div>
</div>

<div id="modalResetSession" class="modal-backdrop">
    <div class="dialog-card">
        <div class="modal-body">
            <h2 class="dialog-title" style="text-align:left;">Reset Sesi</h2>
            <p class="modal-context">Peserta: <strong id="resetStudentName"></strong></p>
            <div class="alert alert-warning" style="font-size:12.5px;margin-bottom:14px;">Sesi dibuka kembali dengan jawaban terakhir tetap utuh. Sisa waktu asli dipertahankan bila masih ada.</div>
            <form onsubmit="submitReset(event)">
                <input type="hidden" id="resetSessionId">
                <div class="field">
                    <label class="field-label" for="resetReason">Alasan</label>
                    <textarea id="resetReason" class="field-input" rows="2" required placeholder="Contoh: perangkat siswa bermasalah"></textarea>
                </div>
                <div class="dialog-actions" style="margin-top:14px;">
                    <button type="submit" class="btn btn-primary">Reset</button>
                    <button type="button" class="btn btn-gray" onclick="closeModal('modalResetSession')">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="modalResetLoginSession" class="modal-backdrop">
    <div class="dialog-card">
        <div class="modal-body">
            <h2 class="dialog-title" style="text-align:left;">Reset Login Siswa</h2>
            <p class="modal-context">Peserta: <strong id="resetLoginStudentName"></strong></p>
            <div class="alert alert-warning" style="font-size:12.5px;margin-bottom:14px;">Siswa langsung dikeluarkan dari akunnya. Jawaban dan nilai tidak berubah; setelah masuk lagi siswa melanjutkan soal terakhirnya.</div>
            <form onsubmit="submitResetLogin(event)">
                <input type="hidden" id="resetLoginSessionId">
                <div class="field">
                    <label class="field-label" for="resetLoginReason">Alasan</label>
                    <textarea id="resetLoginReason" class="field-input" rows="2" required placeholder="Contoh: akun dipakai orang lain"></textarea>
                </div>
                <div class="dialog-actions" style="margin-top:14px;">
                    <button type="submit" class="btn btn-primary">Keluarkan Siswa</button>
                    <button type="button" class="btn btn-gray" onclick="closeModal('modalResetLoginSession')">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="modalHardResetSession" class="modal-backdrop">
    <div class="dialog-card">
        <div class="modal-body">
            <h2 class="dialog-title" style="text-align:left;">Reset Paksa Ujian</h2>
            <p class="modal-context">Peserta: <strong id="hardResetStudentName"></strong></p>
            <div class="alert alert-danger" style="font-size:12.5px;margin-bottom:14px;">Seluruh jawaban dan nilai dihapus dan dikembalikan ke nol. Siswa tetap dapat mengerjakan ujian lagi sesuai jadwal. Tidak dapat dibatalkan.</div>
            <form onsubmit="submitHardReset(event)">
                <input type="hidden" id="hardResetSessionId">
                <div class="field">
                    <label class="field-label" for="hardResetReason">Alasan</label>
                    <textarea id="hardResetReason" class="field-input" rows="2" required placeholder="Contoh: soal bocor atau ujian error"></textarea>
                </div>
                <div class="dialog-actions" style="margin-top:14px;">
                    <button type="submit" class="btn btn-danger">Reset ke Nol</button>
                    <button type="button" class="btn btn-gray" onclick="closeModal('modalHardResetSession')">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="modalAddTime" class="modal-backdrop">
    <div class="dialog-card">
        <div class="modal-body">
            <h2 class="dialog-title" style="text-align:left;">Tambah Waktu</h2>
            <p class="modal-context">Peserta: <strong id="addTimeStudentName"></strong></p>
            <p class="modal-context" style="font-size:12.5px;">Jika waktu siswa sudah habis, sesi dibuka kembali dan siswa melanjutkan dari jawaban terakhir.</p>
            <form onsubmit="submitAddTime(event)">
                <input type="hidden" id="addTimeSessionId">
                <div class="field">
                    <label class="field-label" for="addTimeMinutes">Menit tambahan</label>
                    <input type="number" id="addTimeMinutes" class="field-input" min="1" max="120" value="15" required>
                </div>
                <div class="field">
                    <label class="field-label" for="addTimeReason">Alasan</label>
                    <textarea id="addTimeReason" class="field-input" rows="2" required placeholder="Contoh: listrik padam saat ujian"></textarea>
                </div>
                <div class="dialog-actions" style="margin-top:14px;">
                    <button type="submit" class="btn btn-primary">Tambah</button>
                    <button type="button" class="btn btn-gray" onclick="closeModal('modalAddTime')">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="modalTerminate" class="modal-backdrop">
    <div class="dialog-card">
        <div class="modal-body">
            <h2 class="dialog-title" style="text-align:left;">Batalkan Sesi</h2>
            <p class="modal-context">Peserta: <strong id="terminateStudentName"></strong></p>
            <div class="alert alert-danger" style="font-size:12.5px;margin-bottom:14px;">Sesi langsung dihentikan dan dikunci. Siswa terlempar dari halaman ujian dan tidak dapat melanjutkan sampai Anda memilih <strong>Buka Sesi</strong>.</div>
            <form onsubmit="submitTerminate(event)">
                <input type="hidden" id="terminateSessionId">
                <div class="field">
                    <label class="field-label" for="terminateReason">Alasan</label>
                    <textarea id="terminateReason" class="field-input" rows="2" required placeholder="Contoh: terindikasi kecurangan"></textarea>
                </div>
                <div class="dialog-actions" style="margin-top:14px;">
                    <button type="submit" class="btn btn-danger">Batalkan Sesi</button>
                    <button type="button" class="btn btn-gray" onclick="closeModal('modalTerminate')">Batal</button>
                </div>
            </form>
        </div>
    </div>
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

<script>
    const csrfToken = <?= json_encode($csrf) ?>;

    /* Menu titik tiga per baris */
    function toggleRowMenu(event, btn) {
        event.stopPropagation();
        const wrap = btn.closest('.menu-wrap');
        const wasOpen = wrap.classList.contains('open');
        document.querySelectorAll('.menu-wrap.open').forEach(function (w) { w.classList.remove('open'); });
        if (!wasOpen) wrap.classList.add('open');
    }
    document.addEventListener('click', function () {
        document.querySelectorAll('.menu-wrap.open').forEach(function (w) { w.classList.remove('open'); });
    });

    /* Modal khusus: kronologi integritas & kamera pengawas */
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

    /* Ceklis + aksi massal */
    function updateBulkBar() {
        const checked = Array.from(document.querySelectorAll('.row-check:checked'));
        const ids = checked.map(function (c) { return c.value; }).join(',');
        const bar = document.getElementById('bulkResetBar');
        bar.hidden = checked.length === 0;
        document.getElementById('bulkCount').textContent = checked.length + ' dipilih';
        document.querySelectorAll('.bulk-session-ids').forEach(function (input) { input.value = ids; });
    }
    document.querySelectorAll('.row-check').forEach(function (c) {
        c.addEventListener('change', updateBulkBar);
    });
    document.getElementById('checkAll').addEventListener('change', function () {
        document.querySelectorAll('.row-check:not(:disabled)').forEach(function (c) { c.checked = document.getElementById('checkAll').checked; });
        updateBulkBar();
    });

    /* Proteksi klik ganda pada aksi destruktif */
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

    function openResetModal(sessionId, name) {
        document.getElementById('resetSessionId').value = sessionId;
        document.getElementById('resetStudentName').textContent = name;
        openModal('modalResetSession');
    }
    function openResetLoginModal(sessionId, name) {
        document.getElementById('resetLoginSessionId').value = sessionId;
        document.getElementById('resetLoginStudentName').textContent = name;
        openModal('modalResetLoginSession');
    }
    function openHardResetModal(sessionId, name) {
        document.getElementById('hardResetSessionId').value = sessionId;
        document.getElementById('hardResetStudentName').textContent = name;
        openModal('modalHardResetSession');
    }
    function openAddTimeModal(sessionId, name) {
        document.getElementById('addTimeSessionId').value = sessionId;
        document.getElementById('addTimeStudentName').textContent = name;
        openModal('modalAddTime');
    }
    function openTerminateModal(sessionId, name) {
        document.getElementById('terminateSessionId').value = sessionId;
        document.getElementById('terminateStudentName').textContent = name;
        openModal('modalTerminate');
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
            if (!res.ok) throw new Error(data.message || 'Gagal mengunci sesi.');
            window.showToast({ variant: 'success', message: data.message });
            setTimeout(() => location.reload(), 700);
        } catch (err) {
            setModalBusy(e, false);
            window.showToast({ variant: 'danger', message: err.message });
        }
    }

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

    (function () {
        let timer = null;
        const btn = document.getElementById('autoRefreshBtn');
        const label = document.getElementById('autoRefreshLabel');
        btn.addEventListener('click', function () {
            if (timer) {
                clearInterval(timer);
                timer = null;
                label.textContent = 'Auto Refresh (30s)';
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-secondary');
                return;
            }
            let seconds = 30;
            label.textContent = 'Auto Refresh: ' + seconds + 's';
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-primary');
            timer = setInterval(function () {
                seconds--;
                if (seconds <= 0) {
                    window.location.reload();
                    return;
                }
                label.textContent = 'Auto Refresh: ' + seconds + 's';
            }, 1000);
        });
    })();
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'monitoring';
require dirname(__DIR__, 2) . '/layouts/admin.php';
