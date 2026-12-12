<?php
ob_start();
/**
 * @var array $pagination
 * @var array $majors
 * @var array $classes
 * @var int|null $majorFilter
 * @var int|null $classFilter
 * @var string|null $groupFilter
 * @var array<string, string> $groupLabels
 * @var string $csrf
 */
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
$isAdmin = (string)(\App\Core\Auth::user()['role'] ?? '') === 'admin';
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
            </span>
            Mata Pelajaran
        </h1>
        <p>Daftar mata pelajaran dengan klasifikasi kurikulum Dinas/Umum dan Pesantren.</p>
    </div>
    <div class="page-actions">
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-emerald" data-modal-open="modalImportMaster">
                <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                Import
            </button>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateSubject">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Mata Pelajaran
        </button>
    </div>
</div>

<form method="get" action="/admin/subjects" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(240px,2fr) repeat(3, minmax(160px,1fr));">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari nama atau kode mapel..." aria-label="Cari mata pelajaran" value="<?= htmlspecialchars((string)($search ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="group" class="filter-select" aria-label="Filter grup kurikulum">
            <option value="">Semua Grup</option>
            <?php foreach ($groupLabels as $groupKey => $groupLabel): ?>
                <option value="<?= htmlspecialchars((string)$groupKey, ENT_QUOTES, 'UTF-8') ?>" <?= $groupFilter === (string)$groupKey ? 'selected' : '' ?>>
                    <?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="major_id" class="filter-select" aria-label="Filter jurusan">
            <option value="">Semua Jurusan</option>
            <?php foreach ($majors as $m): ?>
                <option value="<?= (int)$m['id'] ?>" <?= $majorFilter === (int)$m['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="class_id" class="filter-select" aria-label="Filter kelas">
            <option value="">Semua Kelas</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $classFilter === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table" data-stack>
            <thead>
                <tr>
                    <th style="width: 70px;">NO</th>
                    <th style="width: 220px;">MATA PELAJARAN</th>
                    <th style="width: 130px;">GRUP</th>
                    <th>JURUSAN</th>
                    <th>KELAS</th>
                    <th style="width:60px; text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                                </span>
                                <h3>Belum Ada Data Mata Pelajaran</h3>
                                <p>Tambahkan mata pelajaran untuk mulai menyusun bank soal dan pelaksanaan ujian.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $s): ?>
                        <?php
                        $subjectJson = htmlspecialchars(json_encode([
                            'id' => (int)$s['id'],
                            'name' => $s['name'],
                            'curriculum_group' => \App\Core\SubjectGroup::normalize($s['curriculum_group'] ?? null),
                            'major_id' => $s['major_id'] !== null ? (int)$s['major_id'] : null,
                            'class_id' => $s['class_id'] !== null ? (int)$s['class_id'] : null,
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td class="is-index" data-label="NO"><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td class="stack-lead" data-label="Mata Pelajaran"><span class="cell-title"><?= htmlspecialchars((string)$s['name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td data-label="Grup">
                                <?php
                                $groupKey = \App\Core\SubjectGroup::normalize($s['curriculum_group'] ?? null);
                                $groupBadge = $groupKey === \App\Core\SubjectGroup::PESANTREN ? 'badge-warning' : 'badge-success';
                                ?>
                                <span class="badge <?= $groupBadge ?>"><?= htmlspecialchars($groupLabels[$groupKey], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td data-label="Jurusan">
                                <?php if (!empty($s['major_name'])): ?>
                                    <span class="badge" style="background:#f1e9ff;color:#7c3aed;border-color:#e6d8ff;text-transform:uppercase;"><?= htmlspecialchars((string)$s['major_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span class="badge" style="background:#e3f7ee;color:#047857;border-color:#a7e3c8;">UMUM / SEMUA JURUSAN</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Kelas">
                                <?php if (!empty($s['class_name'])): ?>
                                    <span class="cell-muted"><?= htmlspecialchars((string)$s['class_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span class="cell-muted" style="font-style:italic;">Semua Kelas</span>
                                <?php endif; ?>
                            </td>
                            <td class="stack-actions" data-label="Aksi" style="text-align:center;">
                                <div class="menu-wrap">
                                    <button type="button" class="icon-link" aria-label="Menu aksi mata pelajaran" data-action="toggleRowMenu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                    </button>
                                    <div class="menu-pop">
                                        <button type="button" class="menu-item" data-item="<?= $subjectJson ?>" data-action="editSubject">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Edit Mapel
                                        </button>
                                        <form method="post" action="/admin/subjects/<?= (int)$s['id'] ?>/delete" data-confirm="Hapus mata pelajaran ini? Jika masih dipakai bank soal/ujian/penugasan guru, penghapusan akan ditolak. Gunakan Nonaktifkan untuk menjaga riwayat." data-confirm-title="Hapus Mata Pelajaran?" data-confirm-ok="Hapus Mapel">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="menu-item danger">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                                Hapus Mapel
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
                dari <strong><?= $pagination['total'] ?></strong> mata pelajaran
            </span>
            <div class="pagination-links">
                <?php if ($pagination['page'] > 1): ?>
                    <a href="?page=<?= $pagination['page'] - 1 ?>&group=<?= $groupFilter ?? '' ?>&major_id=<?= $majorFilter ?? '' ?>&class_id=<?= $classFilter ?? '' ?>" class="page-link">&laquo;</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                    <a href="?page=<?= $p ?>&group=<?= $groupFilter ?? '' ?>&major_id=<?= $majorFilter ?? '' ?>&class_id=<?= $classFilter ?? '' ?>" class="page-link <?= $p === $pagination['page'] ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                    <a href="?page=<?= $pagination['page'] + 1 ?>&group=<?= $groupFilter ?? '' ?>&major_id=<?= $majorFilter ?? '' ?>&class_id=<?= $classFilter ?? '' ?>" class="page-link">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Mapel -->
<div id="modalCreateSubject" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Mata Pelajaran</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateSubject" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/subjects">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Nama Mapel</label>
                    <input type="text" name="name" required maxlength="120" class="form-control" placeholder="Contoh: Bahasa Indonesia">
                </div>
                <div class="form-group">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Grup Kurikulum</label>
                    <select name="curriculum_group" class="form-control" required>
                        <?php foreach ($groupLabels as $groupKey => $groupLabel): ?>
                            <option value="<?= htmlspecialchars((string)$groupKey, ENT_QUOTES, 'UTF-8') ?>" <?= $groupKey === \App\Core\SubjectGroup::DINAS ? 'selected' : '' ?>>
                                <?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Jurusan</label>
                    <select name="major_id" class="form-control">
                        <option value="">Umum</option>
                        <?php foreach ($majors as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Kelas</label>
                    <select name="class_id" class="form-control">
                        <option value="">Umum</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="min-height:48px;font-size:14.5px;margin-top:18px;">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Mapel -->
<div id="modalEditSubject" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Mata Pelajaran</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditSubject" aria-label="Tutup">&times;</button>
        </div>
        <form id="formEditSubject" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Mata Pelajaran</label>
                    <input type="text" id="editSubjectName" name="name" required maxlength="120" class="form-control">
                </div>
                <div class="form-group">
                    <label>Grup Kurikulum</label>
                    <select id="editSubjectGroup" name="curriculum_group" class="form-control" required>
                        <?php foreach ($groupLabels as $groupKey => $groupLabel): ?>
                            <option value="<?= htmlspecialchars((string)$groupKey, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jurusan</label>
                    <select id="editSubjectMajor" name="major_id" class="form-control">
                        <option value="">Umum</option>
                        <?php foreach ($majors as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Kelas</label>
                    <select id="editSubjectClass" name="class_id" class="form-control">
                        <option value="">Umum</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalEditSubject">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<?php if ($isAdmin): ?>
<?php
$importTitle = 'Import Mata Pelajaran';
$importAction = '/admin/subjects/import/preview';
$importFormat = 'Kode (opsional) | Nama Mata Pelajaran | Grup | Jurusan | Kelas | Status';
$importNote = 'Kolom wajib: Nama Mata Pelajaran. Grup diisi Dinas/Umum atau Pesantren. Jurusan dan Kelas opsional.';
$importTemplateUrl = '/admin/subjects/import/template';
require dirname(__DIR__, 1) . '/import/modal.php';
?>
<?php endif; ?>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    function editSubject(btn) {
        const item = JSON.parse(btn.dataset.item);
        document.getElementById('formEditSubject').action = (window.__APP_BASE || '') + '/admin/subjects/' + item.id;
        document.getElementById('editSubjectName').value = item.name;
        document.getElementById('editSubjectGroup').value = item.curriculum_group || 'dinas';
        document.getElementById('editSubjectMajor').value = item.major_id || '';
        document.getElementById('editSubjectClass').value = item.class_id || '';
        openModal('modalEditSubject');
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'subjects';
require dirname(__DIR__, 2) . '/layouts/admin.php';
