<?php
ob_start();
/**
 * @var array $pagination
 * @var array $filters
 * @var array $classes
 * @var array $teachers
 * @var string $csrf
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
$queryBase = '&status=' . urlencode((string)$filters['status'])
    . '&type=' . urlencode((string)$filters['type'])
    . '&search=' . urlencode((string)$filters['search']);
$hasFilter = $filters['status'] !== '' || $filters['type'] !== '' || $filters['search'] !== '';
$typeLabels = ['tasmi' => "Tasmi'", 'ujian' => 'Ujian Tasmi'];
$statusLabels = [
    'draft' => ['Draf', 'background:#f1f5f9;color:#475569;border-color:#e2e8f0;'],
    'published' => ['Terbit', 'background:#ecfdf5;color:#047857;border-color:#c7f0dc;'],
    'done' => ['Selesai', 'background:#eff6ff;color:#1d4ed8;border-color:#dbeafe;'],
    'cancelled' => ['Dibatalkan', 'background:#fef2f2;color:#b91c1c;border-color:#fbd5d5;'],
];
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            </span>
            Jadwal Tasmi
        </h1>
        <p>Atur jadwal tasmi' dan ujian tasmi', lalu catat hasilnya pada detail jadwal.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/tasmi" class="btn btn-secondary">Setoran Tasmi</a>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateSchedule">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Buat Jadwal
        </button>
    </div>
</div>

<form method="get" action="/admin/tasmi/jadwal" class="filter-card" data-auto-filter>
    <div class="filter-grid">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari judul atau lokasi..." aria-label="Cari jadwal" value="<?= $e($filters['search']) ?>">
        </div>
        <select name="status" class="filter-select" aria-label="Filter status">
            <option value="">Semua Status</option>
            <?php foreach ($statusLabels as $value => [$label]): ?>
                <option value="<?= $value ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" class="filter-select" aria-label="Filter jenis">
            <option value="">Semua Jenis</option>
            <?php foreach ($typeLabels as $value => $label): ?>
                <option value="<?= $value ?>" <?= $filters['type'] === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:48px;">NO</th>
                    <th style="width:150px;">WAKTU</th>
                    <th>JUDUL</th>
                    <th style="width:110px;">JENIS</th>
                    <th style="width:130px;">KELAS</th>
                    <th style="width:160px;">PENILAI</th>
                    <th style="width:80px;text-align:center;">HASIL</th>
                    <th style="width:100px;">STATUS</th>
                    <th style="width:70px;text-align:center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                </span>
                                <h3><?= $hasFilter ? 'Jadwal Tidak Ditemukan' : 'Belum Ada Jadwal Tasmi' ?></h3>
                                <p><?= $hasFilter ? 'Coba ubah filter status, jenis, atau kata kunci.' : 'Buat jadwal tasmi\' atau ujian tasmi\' agar siswa dan guru punya acuan waktu.' ?></p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $schedule): ?>
                        <?php
                        $status = (string)$schedule['status'];
                        [$statusLabel, $statusStyle] = $statusLabels[$status] ?? [$status, ''];
                        $scheduleJson = htmlspecialchars(json_encode([
                            'id' => (int)$schedule['id'],
                            'title' => (string)$schedule['title'],
                            'type' => (string)$schedule['type'],
                            'scheduled_at' => date('Y-m-d\TH:i', strtotime((string)$schedule['scheduled_at'])),
                            'location' => (string)($schedule['location'] ?? ''),
                            'class_id' => $schedule['class_id'] !== null ? (int)$schedule['class_id'] : null,
                            'examiner_teacher_id' => $schedule['examiner_teacher_id'] !== null ? (int)$schedule['examiner_teacher_id'] : null,
                            'is_public' => (int)$schedule['is_public'],
                            'status' => $status,
                            'notes' => (string)($schedule['notes'] ?? ''),
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td>
                                <span class="cell-title"><?= $e(date('d/m/Y', strtotime((string)$schedule['scheduled_at']))) ?></span>
                                <span class="cell-muted" style="display:block;font-size:12px;"><?= $e(date('H:i', strtotime((string)$schedule['scheduled_at']))) ?> WIB</span>
                            </td>
                            <td>
                                <a href="/admin/tasmi/jadwal/<?= (int)$schedule['id'] ?>" class="cell-title" style="text-decoration:none;">
                                    <?= $e($schedule['title']) ?>
                                </a>
                                <span class="cell-muted" style="display:block;font-size:12px;">
                                    <?= $e($schedule['location'] ?? 'Lokasi belum diisi') ?>
                                    <?php if ((int)$schedule['is_public'] === 1): ?>
                                        &middot; <span style="color:#047857;font-weight:600;">Tampil di publik</span>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td><span class="cell-muted"><?= $e($typeLabels[$schedule['type']] ?? $schedule['type']) ?></span></td>
                            <td class="cell-muted"><?= $e($schedule['class_name'] ?? 'Semua kelas') ?></td>
                            <td class="cell-muted">
                                <?php
                                $evaluatorNames = trim((string)($schedule['evaluator_names'] ?? ''));
                                if ($evaluatorNames === '') {
                                    $legacyExaminer = trim((string)($schedule['examiner_name'] ?? ''));
                                    echo $legacyExaminer !== '' ? $e($legacyExaminer) : $e('—');
                                } else {
                                    $names = explode(', ', $evaluatorNames);
                                    echo $e($names[0]);
                                    if (count($names) > 1) {
                                        echo ' <span class="badge badge-neutral" title="' . $e($evaluatorNames) . '">+' . (count($names) - 1) . '</span>';
                                    }
                                }
                                ?>
                            </td>
                            <td style="text-align:center;">
                                <span class="badge badge-neutral"><?= (int)$schedule['records_count'] ?> setoran</span>
                            </td>
                            <td><span class="badge" style="<?= $e($statusStyle) ?>"><?= $e($statusLabel) ?></span></td>
                            <td style="text-align:center;">
                                <div class="menu-wrap">
                                    <button type="button" class="icon-link" aria-label="Menu aksi jadwal" data-action="toggleRowMenu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                    </button>
                                    <div class="menu-pop">
                                        <a href="/admin/tasmi/jadwal/<?= (int)$schedule['id'] ?>" class="menu-item">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                            Lihat Detail
                                        </a>
                                        <button type="button" class="menu-item" data-item="<?= $scheduleJson ?>" data-action="editSchedule">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Edit Jadwal
                                        </button>
                                        <?php if (in_array($status, ['draft', 'published'], true)): ?>
                                            <form method="post" action="/admin/tasmi/jadwal/<?= (int)$schedule['id'] ?>/publish">
                                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                                <button type="submit" class="menu-item">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 13 4 4L19 7"/></svg>
                                                    <?= $status === 'published' ? 'Kembalikan ke Draf' : 'Publikasikan' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" action="/admin/tasmi/jadwal/<?= (int)$schedule['id'] ?>/delete" data-confirm="Hapus jadwal ini? Setoran yang terkait jadwal tidak terhapus, hanya tautan jadwalnya yang dilepas." data-confirm-title="Hapus Jadwal?" data-confirm-ok="Hapus">
                                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                            <button type="submit" class="menu-item danger">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                                Hapus Jadwal
                                            </button>
                                        </form>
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
                dari <strong><?= (int)$pagination['total'] ?></strong> jadwal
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

<!-- Modal Buat Jadwal -->
<div id="modalCreateSchedule" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Buat Jadwal Tasmi</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateSchedule" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/tasmi/jadwal">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="scheduleTitle">Judul</label>
                    <input id="scheduleTitle" type="text" name="title" class="form-control" maxlength="160" required placeholder="Contoh: Tasmi' Juz 30 Kelas X">
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="scheduleType">Jenis</label>
                        <select id="scheduleType" name="type" class="form-control">
                            <option value="tasmi">Tasmi'</option>
                            <option value="ujian">Ujian Tasmi</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="scheduleDate">Tanggal &amp; Waktu</label>
                        <input id="scheduleDate" type="datetime-local" name="scheduled_at" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="scheduleLocation">Lokasi</label>
                    <input id="scheduleLocation" type="text" name="location" class="form-control" maxlength="160" placeholder="Ruang kelas, aula, musala...">
                </div>
                <div class="form-group">
                    <label class="form-label" for="scheduleClass">Kelas (opsional)</label>
                    <select id="scheduleClass" name="class_id" class="form-control">
                        <option value="">Semua kelas</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= (int)$class['id'] ?>"><?= $e($class['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Guru Penilai &amp; Kuota</label>
                    <p class="field-help" style="margin:-2px 0 8px;">
                        Khusus Ujian Tasmi. Satu jadwal boleh memuat beberapa guru penilai (mis. per gelombang);
                        isi kuota 0 untuk tanpa batas. Siswa memilih salah satunya saat mendaftar.
                    </p>
                    <div id="scheduleEvaluators">
                        <div class="evaluator-row" data-evaluator-row style="display:flex;gap:8px;margin-bottom:8px;align-items:center;">
                            <select name="evaluators[0][teacher_id]" class="form-control" aria-label="Guru penilai">
                                <option value="">Pilih guru penilai</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?= (int)$teacher['id'] ?>"><?= $e($teacher['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="evaluators[0][quota]" class="form-control" min="0" value="0" style="max-width:110px;" aria-label="Kuota peserta" title="Kuota peserta (0 = tanpa batas)">
                            <button type="button" class="btn btn-sm btn-secondary" data-evaluator-remove aria-label="Hapus baris guru penilai">&times;</button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary" id="addEvaluatorRow">+ Tambah Guru Penilai</button>
                </div>
                <div class="form-group">
                    <label class="form-label" for="scheduleStatus">Status</label>
                    <select id="scheduleStatus" name="status" class="form-control">
                        <option value="draft">Draf</option>
                        <option value="published">Terbit</option>
                        <option value="done">Selesai</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:9px;">
                    <input id="schedulePublic" type="checkbox" name="is_public" value="1" style="width:16px;height:16px;">
                    <label for="schedulePublic" style="font-size:13.5px;color:var(--ink-700);">Tampilkan jadwal ini di halaman publik /tasmi</label>
                </div>
                <div class="form-group">
                    <label class="form-label" for="scheduleNotes">Catatan (opsional)</label>
                    <input id="scheduleNotes" type="text" name="notes" class="form-control" maxlength="2000" placeholder="Keterangan tambahan">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalCreateSchedule">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Jadwal -->
<div id="modalEditSchedule" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Jadwal Tasmi</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditSchedule" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" id="formEditSchedule" action="#">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="editScheduleTitle">Judul</label>
                    <input id="editScheduleTitle" type="text" name="title" class="form-control" maxlength="160" required>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="editScheduleType">Jenis</label>
                        <select id="editScheduleType" name="type" class="form-control">
                            <option value="tasmi">Tasmi'</option>
                            <option value="ujian">Ujian Tasmi</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="editScheduleDate">Tanggal &amp; Waktu</label>
                        <input id="editScheduleDate" type="datetime-local" name="scheduled_at" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="editScheduleLocation">Lokasi</label>
                    <input id="editScheduleLocation" type="text" name="location" class="form-control" maxlength="160">
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="editScheduleClass">Kelas</label>
                        <select id="editScheduleClass" name="class_id" class="form-control">
                            <option value="">Semua kelas</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= (int)$class['id'] ?>"><?= $e($class['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <input type="hidden" id="editScheduleExaminer" name="examiner_teacher_id" value="">
                <p class="field-help" style="margin-top:-4px;">
                    Guru penilai dan kuota peserta dikelola di halaman detail jadwal.
                </p>
                <div class="form-group">
                    <label class="form-label" for="editScheduleStatus">Status</label>
                    <select id="editScheduleStatus" name="status" class="form-control">
                        <option value="draft">Draf</option>
                        <option value="published">Terbit</option>
                        <option value="done">Selesai</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:9px;">
                    <input id="editSchedulePublic" type="checkbox" name="is_public" value="1" style="width:16px;height:16px;">
                    <label for="editSchedulePublic" style="font-size:13.5px;color:var(--ink-700);">Tampilkan di halaman publik /tasmi</label>
                </div>
                <div class="form-group">
                    <label class="form-label" for="editScheduleNotes">Catatan</label>
                    <input id="editScheduleNotes" type="text" name="notes" class="form-control" maxlength="2000">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalEditSchedule">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<template id="evaluatorRowTemplate">
    <div class="evaluator-row" data-evaluator-row style="display:flex;gap:8px;margin-bottom:8px;align-items:center;">
        <select name="evaluators[__i__][teacher_id]" class="form-control" aria-label="Guru penilai">
            <option value="">Pilih guru penilai</option>
            <?php foreach ($teachers as $teacher): ?>
                <option value="<?= (int)$teacher['id'] ?>"><?= $e($teacher['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="evaluators[__i__][quota]" class="form-control" min="0" value="0" style="max-width:110px;" aria-label="Kuota peserta" title="Kuota peserta (0 = tanpa batas)">
        <button type="button" class="btn btn-sm btn-secondary" data-evaluator-remove aria-label="Hapus baris guru penilai">&times;</button>
    </div>
</template>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    var host = document.getElementById('scheduleEvaluators');
    var tpl = document.getElementById('evaluatorRowTemplate');
    var addBtn = document.getElementById('addEvaluatorRow');
    if (!host || !tpl || !addBtn) return;

    var counter = host.querySelectorAll('[data-evaluator-row]').length;

    function bind(row) {
        var remove = row.querySelector('[data-evaluator-remove]');
        if (!remove) return;
        remove.addEventListener('click', function () {
            if (host.querySelectorAll('[data-evaluator-row]').length > 1) {
                row.remove();
                return;
            }
            row.querySelector('select').value = '';
            row.querySelector('input[type="number"]').value = '0';
        });
    }

    host.querySelectorAll('[data-evaluator-row]').forEach(bind);

    addBtn.addEventListener('click', function () {
        var markup = tpl.innerHTML.replace(/__i__/g, String(counter++));
        var wrap = document.createElement('div');
        wrap.innerHTML = markup.trim();
        var row = wrap.firstElementChild;
        host.appendChild(row);
        bind(row);
    });
})();
</script>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
window.editSchedule = function (btn) {
    var item = JSON.parse(btn.dataset.item);
    var form = document.getElementById('formEditSchedule');
    form.action = (window.__APP_BASE || '') + '/admin/tasmi/jadwal/' + item.id;
    document.getElementById('editScheduleTitle').value = item.title;
    document.getElementById('editScheduleType').value = item.type;
    document.getElementById('editScheduleDate').value = item.scheduled_at;
    document.getElementById('editScheduleLocation').value = item.location;
    document.getElementById('editScheduleClass').value = item.class_id || '';
    document.getElementById('editScheduleExaminer').value = item.examiner_teacher_id || '';
    document.getElementById('editScheduleStatus').value = item.status;
    document.getElementById('editSchedulePublic').checked = item.is_public === 1;
    document.getElementById('editScheduleNotes').value = item.notes;
};
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__, 2) . '/layouts/admin.php';
