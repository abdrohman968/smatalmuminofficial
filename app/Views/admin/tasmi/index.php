<?php
ob_start();
/**
 * @var array $pagination
 * @var array $filters
 * @var array $classes
 * @var array $students
 * @var array $schedules
 * @var array $typeOptions
 * @var array $surahs
 * @var array $juzStarts
 * @var string $userRole
 * @var string $csrf
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
$queryBase = '&search=' . urlencode((string)$filters['search'])
    . '&class_id=' . urlencode((string)($filters['class_id'] ?? ''))
    . '&status=' . urlencode((string)$filters['status'])
    . '&type=' . urlencode((string)$filters['type'])
    . '&from=' . urlencode((string)$filters['from'])
    . '&to=' . urlencode((string)$filters['to']);
$hasFilter = $filters['search'] !== '' || $filters['class_id'] !== null
    || $filters['status'] !== '' || $filters['type'] !== ''
    || $filters['from'] !== '' || $filters['to'] !== '';
$typeLabels = ['setoran' => 'Setoran', 'murojaah' => "Muroja'ah", 'ujian' => 'Ujian'];
$statusMeta = [
    'pending' => ['Menunggu', 'background:#fffbeb;color:#b45309;border-color:#fdecc0;'],
    'verified' => ['Terverifikasi', 'background:#ecfdf5;color:#047857;border-color:#c7f0dc;'],
    'rejected' => ['Ditolak', 'background:#fef2f2;color:#b91c1c;border-color:#fbd5d5;'],
];
$currentUserId = \App\Core\Auth::id();
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/></svg>
            </span>
            Setoran Tasmi
        </h1>
        <p>Catat setoran hafalan, verifikasi pengajuan siswa, dan pantau capaian per juz.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/tasmi/jadwal" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            Jadwal Tasmi
        </a>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateTasmi">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Catat Setoran
        </button>
    </div>
</div>

<?php if ((int)($pagination['total'] ?? 0) === 0 && !$hasFilter): ?>
    <div class="info-note" style="margin-bottom:18px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
        <div>Belum ada setoran tasmi. Mulai dengan mencatat setoran siswa, atau tunggu pengajuan mandiri dari portal siswa untuk diverifikasi.</div>
    </div>
<?php endif; ?>

<form method="get" action="/admin/tasmi" class="filter-card" data-auto-filter>
    <div class="filter-grid">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Nama siswa, NIS, atau surah..." aria-label="Cari setoran" value="<?= $e($filters['search']) ?>">
        </div>
        <select name="class_id" class="filter-select" aria-label="Filter kelas">
            <option value="">Semua Kelas</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?= (int)$class['id'] ?>" <?= (int)($filters['class_id'] ?? 0) === (int)$class['id'] ? 'selected' : '' ?>>
                    <?= $e($class['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="filter-select" aria-label="Filter status">
            <option value="">Semua Status</option>
            <?php foreach (['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" class="filter-select" aria-label="Filter jenis">
            <option value="">Semua Jenis</option>
            <?php foreach ($typeOptions as $type): ?>
                <option value="<?= $e($type) ?>" <?= $filters['type'] === $type ? 'selected' : '' ?>><?= $e($typeLabels[$type] ?? $type) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="from" class="filter-select" aria-label="Dari tanggal" value="<?= $e($filters['from']) ?>">
        <input type="date" name="to" class="filter-select" aria-label="Sampai tanggal" value="<?= $e($filters['to']) ?>">
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:48px;">NO</th>
                    <th style="width:110px;">TANGGAL</th>
                    <th>SISWA</th>
                    <th>SURAH / AYAT</th>
                    <th style="width:62px;text-align:center;">JUZ</th>
                    <th style="width:96px;">JENIS</th>
                    <th style="width:96px;text-align:center;">NILAI</th>
                    <th style="width:116px;">STATUS</th>
                    <th style="width:150px;">PENILAI</th>
                    <th style="width:70px;text-align:center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="10">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/></svg>
                                </span>
                                <h3><?= $hasFilter ? 'Setoran Tidak Ditemukan' : 'Belum Ada Setoran' ?></h3>
                                <p><?= $hasFilter ? 'Coba ubah kata kunci atau filter status, jenis, kelas, dan tanggal.' : 'Catat setoran pertama atau tunggu pengajuan siswa masuk untuk diverifikasi.' ?></p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $row): ?>
                        <?php
                        $status = (string)$row['status'];
                        [$statusLabel, $statusStyle] = $statusMeta[$status] ?? [$status, ''];
                        $canDelete = $userRole === 'admin'
                            || (int)($row['created_by'] ?? 0) === (int)$currentUserId;
                        $recordJson = htmlspecialchars(json_encode([
                            'id' => (int)$row['id'],
                            'student_id' => (int)$row['student_id'],
                            'student' => (string)$row['student_name'],
                            'class' => (string)($row['class_name'] ?? '-'),
                            'schedule_id' => $row['schedule_id'] !== null ? (int)$row['schedule_id'] : null,
                            'type' => (string)$row['type'],
                            'type_label' => (string)($typeLabels[$row['type']] ?? $row['type']),
                            'surah_number' => (int)$row['surah_number'],
                            'surah' => (string)$row['surah_name'],
                            'ayah_start' => (int)$row['ayah_start'],
                            'ayah_end' => (int)$row['ayah_end'],
                            'juz' => (int)$row['juz'],
                            'score' => $row['score'] !== null ? (float)$row['score'] : '',
                            'notes' => (string)($row['notes'] ?? ''),
                            'submitted_at' => (string)$row['submitted_at'],
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td class="cell-muted"><?= $e(date('d/m/Y', strtotime((string)$row['submitted_at']))) ?></td>
                            <td>
                                <span class="cell-title"><?= $e($row['student_name']) ?></span>
                                <span class="cell-muted" style="display:block;font-size:12px;">
                                    <?= $e($row['student_number']) ?> &middot; <?= $e($row['class_name'] ?? '-') ?>
                                </span>
                            </td>
                            <td>
                                <strong><?= $e($row['surah_name']) ?></strong>
                                <span class="cell-muted">: <?= (int)$row['ayah_start'] ?>–<?= (int)$row['ayah_end'] ?></span>
                            </td>
                            <td style="text-align:center;"><span class="badge badge-neutral"><?= (int)$row['juz'] ?></span></td>
                            <td><span class="cell-muted"><?= $e($typeLabels[$row['type']] ?? $row['type']) ?></span></td>
                            <td style="text-align:center;">
                                <?php if ($row['score'] !== null): ?>
                                    <strong><?= $e(number_format((float)$row['score'], 0)) ?></strong>
                                    <span class="cell-muted" style="display:block;font-size:11.5px;"><?= $e($row['predicate'] ?? '-') ?></span>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge" style="<?= $e($statusStyle) ?>"><?= $e($statusLabel) ?></span></td>
                            <td class="cell-muted">
                                <?= $e($row['teacher_name'] ?? $row['verifier_name'] ?? '-') ?>
                                <?php if (!empty($row['schedule_title'])): ?>
                                    <span class="cell-muted" style="display:block;font-size:11.5px;"><?= $e($row['schedule_title']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <div class="menu-wrap">
                                    <button type="button" class="icon-link" aria-label="Menu aksi setoran" data-action="toggleRowMenu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                    </button>
                                    <div class="menu-pop">
                                        <?php if ($status === 'pending'): ?>
                                            <button type="button" class="menu-item" data-record="<?= $recordJson ?>" data-action="prepareVerify" data-modal-open="modalVerifyTasmi">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 13 4 4L19 7"/></svg>
                                                Verifikasi
                                            </button>
                                            <button type="button" class="menu-item" data-record="<?= $recordJson ?>" data-action="prepareReject" data-modal-open="modalRejectTasmi">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                                Tolak
                                            </button>
                                        <?php else: ?>
                                            <span class="menu-item" style="cursor:default;opacity:.7;">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l3 2"/></svg>
                                                <?= $status === 'verified' ? 'Sudah diverifikasi' : 'Sudah ditolak' ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($status === 'verified' && $canDelete): ?>
                                            <button type="button" class="menu-item" data-record="<?= $recordJson ?>" data-action="prepareEdit" data-modal-open="modalEditTasmi">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                                Edit Setoran
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                            <form method="post" action="/admin/tasmi/<?= (int)$row['id'] ?>/delete" data-confirm="Hapus catatan setoran ini? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus Setoran?" data-confirm-ok="Hapus">
                                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                                <button type="submit" class="menu-item danger">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                                    Hapus
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pagination['total'] > 0): ?>
        <div class="table-footer">
            <span class="muted">
                Menampilkan <strong><?= $pageBase + 1 ?></strong>–<strong><?= min($pagination['total'], $pagination['page'] * $pagination['per_page']) ?></strong>
                dari <strong><?= (int)$pagination['total'] ?></strong> setoran
            </span>
            <div class="pagination-links">
                <?php if ($pagination['page'] > 1): ?>
                    <a href="?page=<?= $pagination['page'] - 1 ?><?= $queryBase ?>" class="page-link">&laquo;</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                    <a href="?page=<?= $p ?><?= $queryBase ?>" class="page-link <?= $p === $pagination['page'] ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                    <a href="?page=<?= $pagination['page'] + 1 ?><?= $queryBase ?>" class="page-link">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Catat Setoran -->
<div id="modalCreateTasmi" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Catat Setoran Tasmi</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateTasmi" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/tasmi">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="tasmiStudent">Siswa</label>
                    <select id="tasmiStudent" name="student_id" class="form-control" required>
                        <option value="">Pilih siswa...</option>
                        <?php foreach ($students as $studentOption): ?>
                            <option value="<?= (int)$studentOption['id'] ?>">
                                <?= $e($studentOption['full_name']) ?> — <?= $e($studentOption['class_name'] ?? 'tanpa kelas') ?> (<?= $e($studentOption['student_number']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="tasmiType">Jenis</label>
                        <select id="tasmiType" name="type" class="form-control">
                            <?php foreach ($typeOptions as $type): ?>
                                <option value="<?= $e($type) ?>"><?= $e($typeLabels[$type] ?? $type) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiDate">Tanggal Setoran</label>
                        <input id="tasmiDate" type="date" name="submitted_at" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="tasmiSchedule">Kaitkan dengan Jadwal (opsional)</label>
                    <select id="tasmiSchedule" name="schedule_id" class="form-control">
                        <option value="">Tidak terkait jadwal</option>
                        <?php foreach ($schedules as $scheduleOption): ?>
                            <option value="<?= (int)$scheduleOption['id'] ?>">
                                <?= $e(date('d/m/Y H:i', strtotime((string)$scheduleOption['scheduled_at']))) ?> — <?= $e($scheduleOption['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-grid" style="grid-template-columns:2fr 1fr 1fr;">
                    <div class="form-group">
                        <label class="form-label" for="tasmiSurah">Surah</label>
                        <select id="tasmiSurah" name="surah_number" class="form-control" required>
                            <option value="">Pilih surah...</option>
                            <?php foreach ($surahs as $surah): ?>
                                <option value="<?= (int)$surah['number'] ?>" data-ayah="<?= (int)$surah['ayah_count'] ?>">
                                    <?= (int)$surah['number'] ?>. <?= $e($surah['name']) ?> (<?= (int)$surah['ayah_count'] ?> ayat)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiAyahStart">Ayat Awal</label>
                        <input id="tasmiAyahStart" type="number" name="ayah_start" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiAyahEnd">Ayat Akhir</label>
                        <input id="tasmiAyahEnd" type="number" name="ayah_end" class="form-control" min="1" required>
                    </div>
                </div>
                <div class="info-note" style="margin-bottom:16px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                    <div>Juz dihitung otomatis dari surah dan ayat awal: <strong id="tasmiJuzPreview">-</strong></div>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="tasmiScore">Nilai (0–100)</label>
                        <input id="tasmiScore" type="number" name="score" class="form-control" min="0" max="100" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiNotes">Catatan Guru (opsional)</label>
                        <input id="tasmiNotes" type="text" name="notes" class="form-control" maxlength="2000" placeholder="Tajwid, kelancaran, makhraj...">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalCreateTasmi">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Setoran</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Verifikasi -->
<div id="modalVerifyTasmi" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Verifikasi Setoran</h3>
            <button type="button" class="modal-close" data-modal-close="modalVerifyTasmi" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" id="formVerifyTasmi" action="#">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="info-note" style="margin-bottom:16px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <div id="verifyTasmiInfo">-</div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="verifyTasmiScore">Nilai (0–100)</label>
                    <input id="verifyTasmiScore" type="number" name="score" class="form-control" min="0" max="100" step="0.01" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="verifyTasmiNote">Catatan Verifikasi (opsional)</label>
                    <input id="verifyTasmiNote" type="text" name="verification_note" class="form-control" maxlength="255" placeholder="Misalnya: perlu perbaikan makhraj pada ayat tertentu">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalVerifyTasmi">Batal</button>
                <button type="submit" class="btn btn-primary">Verifikasi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tolak -->
<div id="modalRejectTasmi" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Tolak Setoran</h3>
            <button type="button" class="modal-close" data-modal-close="modalRejectTasmi" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" id="formRejectTasmi" action="#">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="info-note" style="margin-bottom:16px;background:#fef2f2;border-color:#fbd5d5;color:#b91c1c;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16h.01"/></svg>
                    <div id="rejectTasmiInfo">-</div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="rejectTasmiNote">Alasan Penolakan (wajib)</label>
                    <input id="rejectTasmiNote" type="text" name="verification_note" class="form-control" maxlength="255" required placeholder="Jelaskan bagian yang perlu diperbaiki siswa">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalRejectTasmi">Batal</button>
                <button type="submit" class="btn btn-danger">Tolak Setoran</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Setoran -->
<div id="modalEditTasmi" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Setoran Tasmi</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditTasmi" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" id="formEditTasmi" action="#">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="editTasmiStudent">Siswa</label>
                    <select id="editTasmiStudent" name="student_id" class="form-control" required>
                        <?php foreach ($students as $studentOption): ?>
                            <option value="<?= (int)$studentOption['id'] ?>">
                                <?= $e($studentOption['full_name']) ?> — <?= $e($studentOption['class_name'] ?? 'tanpa kelas') ?> (<?= $e($studentOption['student_number']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="editTasmiType">Jenis</label>
                        <select id="editTasmiType" name="type" class="form-control">
                            <?php foreach ($typeOptions as $type): ?>
                                <option value="<?= $e($type) ?>"><?= $e($typeLabels[$type] ?? $type) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editTasmiDate">Tanggal Setoran</label>
                        <input id="editTasmiDate" type="date" name="submitted_at" class="form-control" max="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="editTasmiSchedule">Kaitkan dengan Jadwal (opsional)</label>
                    <select id="editTasmiSchedule" name="schedule_id" class="form-control">
                        <option value="">Tidak terkait jadwal</option>
                        <?php foreach ($schedules as $scheduleOption): ?>
                            <option value="<?= (int)$scheduleOption['id'] ?>">
                                <?= $e(date('d/m/Y H:i', strtotime((string)$scheduleOption['scheduled_at']))) ?> — <?= $e($scheduleOption['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-grid" style="grid-template-columns:2fr 1fr 1fr;">
                    <div class="form-group">
                        <label class="form-label" for="editTasmiSurah">Surah</label>
                        <select id="editTasmiSurah" name="surah_number" class="form-control" required>
                            <?php foreach ($surahs as $surah): ?>
                                <option value="<?= (int)$surah['number'] ?>" data-ayah="<?= (int)$surah['ayah_count'] ?>">
                                    <?= (int)$surah['number'] ?>. <?= $e($surah['name']) ?> (<?= (int)$surah['ayah_count'] ?> ayat)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editTasmiAyahStart">Ayat Awal</label>
                        <input id="editTasmiAyahStart" type="number" name="ayah_start" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editTasmiAyahEnd">Ayat Akhir</label>
                        <input id="editTasmiAyahEnd" type="number" name="ayah_end" class="form-control" min="1" required>
                    </div>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="editTasmiScore">Nilai (0–100)</label>
                        <input id="editTasmiScore" type="number" name="score" class="form-control" min="0" max="100" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editTasmiNotes">Catatan Guru (opsional)</label>
                        <input id="editTasmiNotes" type="text" name="notes" class="form-control" maxlength="2000">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalEditTasmi">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    var juzStarts = <?= json_encode($juzStarts, JSON_UNESCAPED_UNICODE) ?>;
    var surahSelect = document.getElementById('tasmiSurah');
    var ayahStart = document.getElementById('tasmiAyahStart');
    var ayahEnd = document.getElementById('tasmiAyahEnd');
    var juzPreview = document.getElementById('tasmiJuzPreview');

    function juzFor(surah, ayah) {
        var juz = 1;
        for (var n = 1; n <= 30; n++) {
            var start = juzStarts[String(n)];
            if (!start) continue;
            if (surah > start[0] || (surah === start[0] && ayah >= start[1])) {
                juz = n;
            } else {
                break;
            }
        }
        return juz;
    }

    function updateAyahState() {
        if (!surahSelect) return;
        var option = surahSelect.options[surahSelect.selectedIndex];
        var max = option ? parseInt(option.getAttribute('data-ayah') || '0', 10) : 0;
        if (max > 0) {
            ayahStart.max = String(max);
            ayahEnd.max = String(max);
        }
        var surah = parseInt(surahSelect.value || '0', 10);
        var start = parseInt(ayahStart.value || '0', 10);
        juzPreview.textContent = (surah > 0 && start > 0)
            ? 'Juz ' + juzFor(surah, start)
            : '-';
    }

    if (surahSelect) {
        surahSelect.addEventListener('change', function () {
            if (ayahStart) ayahStart.value = '';
            if (ayahEnd) ayahEnd.value = '';
            updateAyahState();
        });
        if (ayahStart) ayahStart.addEventListener('input', updateAyahState);
        if (ayahEnd) ayahEnd.addEventListener('input', updateAyahState);
    }

    window.prepareVerify = function (btn) {
        var data = JSON.parse(btn.dataset.record);
        var form = document.getElementById('formVerifyTasmi');
        form.action = (window.__APP_BASE || '') + '/admin/tasmi/' + data.id + '/verify';
        document.getElementById('verifyTasmiInfo').textContent =
            data.student + ' (' + data.class + ') — ' + data.surah + ' ayat ' + data.ayah_start + '–' + data.ayah_end + ' (Juz ' + data.juz + ')';
        document.getElementById('verifyTasmiScore').value = data.score !== '' ? data.score : '';
    };

    window.prepareEdit = function (btn) {
        var data = JSON.parse(btn.dataset.record);
        var form = document.getElementById('formEditTasmi');
        form.action = (window.__APP_BASE || '') + '/admin/tasmi/' + data.id;

        var student = document.getElementById('editTasmiStudent');
        var type = document.getElementById('editTasmiType');
        var date = document.getElementById('editTasmiDate');
        var schedule = document.getElementById('editTasmiSchedule');
        var surah = document.getElementById('editTasmiSurah');
        var start = document.getElementById('editTasmiAyahStart');
        var end = document.getElementById('editTasmiAyahEnd');

        if (student) student.value = String(data.student_id);
        if (type) type.value = data.type;
        if (date) date.value = data.submitted_at;
        if (schedule) schedule.value = data.schedule_id ? String(data.schedule_id) : '';
        if (surah) {
            surah.value = String(data.surah_number);
            var option = surah.options[surah.selectedIndex];
            var max = option ? parseInt(option.getAttribute('data-ayah') || '0', 10) : 0;
            if (max > 0 && start && end) {
                start.max = String(max);
                end.max = String(max);
            }
        }
        if (start) start.value = String(data.ayah_start);
        if (end) end.value = String(data.ayah_end);
        document.getElementById('editTasmiScore').value = data.score;
        document.getElementById('editTasmiNotes').value = data.notes;
    };

    window.prepareReject = function (btn) {
        var data = JSON.parse(btn.dataset.record);
        var form = document.getElementById('formRejectTasmi');
        form.action = (window.__APP_BASE || '') + '/admin/tasmi/' + data.id + '/reject';
        document.getElementById('rejectTasmiInfo').textContent =
            data.student + ' (' + data.class + ') — ' + data.surah + ' ayat ' + data.ayah_start + '–' + data.ayah_end;
    };
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__, 2) . '/layouts/admin.php';
