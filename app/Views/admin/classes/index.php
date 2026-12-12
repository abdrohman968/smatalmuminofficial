<?php
ob_start();
/**
 * @var array $pagination
 * @var array $majors
 * @var int|null $majorFilter
 * @var string $csrf
 */
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z"/></svg>
            </span>
            Master Kelas
        </h1>
        <p>Kelola data kelas dan hubungkan dengan jurusan.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-emerald" data-modal-open="modalImportMaster">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
            Import
        </button>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateClass">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Kelas
        </button>
    </div>
</div>

<form method="get" action="/admin/classes" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:repeat(3, minmax(180px, 1fr));">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari nama kelas atau wali kelas..." aria-label="Cari kelas" value="<?= htmlspecialchars((string)($search ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="major_id" class="filter-select" aria-label="Filter jurusan">
            <option value="">Semua Jurusan</option>
            <?php foreach ($majors as $m): ?>
                <option value="<?= (int)$m['id'] ?>" <?= $majorFilter === (int)$m['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="filter-select" aria-label="Filter status kelas">
            <option value="">Semua Status</option>
            <option value="1" <?= ($statusFilter ?? null) === 1 ? 'selected' : '' ?>>Aktif</option>
            <option value="0" <?= ($statusFilter ?? null) === 0 ? 'selected' : '' ?>>Nonaktif</option>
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
                    <th style="width: 200px;">NAMA KELAS</th>
                    <th>JURUSAN</th>
                    <th>WALI KELAS</th>
                    <th style="width: 140px; text-align: center;">JUMLAH SISWA</th>
                    <th style="width:60px; text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/><path d="M9 21v-4h6v4"/></svg>
                                </span>
                                <h3>Belum Ada Data Kelas</h3>
                                <p>Silakan buat kelas baru untuk menempatkan data siswa dan jadwal ujian.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $c): ?>
                        <?php
                        $classJson = htmlspecialchars(json_encode([
                            'id' => (int)$c['id'],
                            'name' => $c['name'],
                            'major_id' => $c['major_id'] !== null ? (int)$c['major_id'] : null,
                            'homeroom_teacher_id' => $c['homeroom_teacher_id'] !== null ? (int)$c['homeroom_teacher_id'] : null,
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        $count = (int)($c['students_count'] ?? 0);
                        ?>
                        <tr>
                            <td class="is-index" data-label="NO"><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td class="stack-lead" data-label="Nama Kelas"><span class="cell-title"><?= htmlspecialchars((string)$c['name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td data-label="Jurusan">
                                <?php if (!empty($c['major_name'])): ?>
                                    <span class="badge" style="background:#e3f7ee;color:#047857;border-color:#a7e3c8;"><?= htmlspecialchars((string)$c['major_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">Umum</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-muted" data-label="Wali Kelas"><?= htmlspecialchars((string)($c['homeroom_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Jumlah Siswa" style="text-align:center;">
                                <a href="/admin/students?class_id=<?= (int)$c['id'] ?>" class="badge <?= $count > 0 ? 'badge-info' : 'badge-neutral' ?>" style="font-size:12px;padding:3px 10px;text-decoration:none;display:inline-flex;align-items:center;gap:5px;" title="Lihat siswa kelas ini di Data Siswa">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    <strong><?= $count ?></strong> Siswa
                                </a>
                            </td>
                            <td class="stack-actions" data-label="Aksi" style="text-align:center;">
                                <div class="menu-wrap">
                                    <button type="button" class="icon-link" aria-label="Menu aksi kelas" data-action="toggleRowMenu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                    </button>
                                    <div class="menu-pop">
                                        <button type="button" class="menu-item" data-item="<?= $classJson ?>" data-action="editClass">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Edit Kelas
                                        </button>
                                        <form method="post" action="/admin/classes/<?= (int)$c['id'] ?>/delete" data-confirm="Hapus kelas ini? Jika masih punya siswa/penugasan ujian/soal/mapel terikat, penghapusan akan ditolak. Gunakan Nonaktifkan untuk menjaga riwayat." data-confirm-title="Hapus Kelas?" data-confirm-ok="Hapus Kelas">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="menu-item danger">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                                Hapus Kelas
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
                dari <strong><?= $pagination['total'] ?></strong> kelas
            </span>
            <div class="pagination-links">
                <?php if ($pagination['page'] > 1): ?>
                    <a href="?page=<?= $pagination['page'] - 1 ?>&major_id=<?= $majorFilter ?? '' ?>" class="page-link">&laquo;</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                    <a href="?page=<?= $p ?>&major_id=<?= $majorFilter ?? '' ?>" class="page-link <?= $p === $pagination['page'] ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                    <a href="?page=<?= $pagination['page'] + 1 ?>&major_id=<?= $majorFilter ?? '' ?>" class="page-link">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Kelas -->
<div id="modalCreateClass" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Kelas</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateClass" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/classes">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Nama Kelas</label>
                    <input type="text" name="name" required maxlength="80" class="form-control" placeholder="Contoh: XII TKJ 1">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Jurusan</label>
                    <select name="major_id" required class="form-control">
                        <option value="">-- Pilih Jurusan --</option>
                        <?php foreach ($majors as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-top:14px;margin-bottom:0;">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Wali Kelas</label>
                    <select name="homeroom_teacher_id" class="form-control">
                        <option value="">- Tidak ada -</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['full_name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="min-height:48px;font-size:14.5px;margin-top:18px;">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kelas -->
<div id="modalEditClass" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Kelas</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditClass" aria-label="Tutup">&times;</button>
        </div>
        <form id="formEditClass" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Kelas</label>
                    <input type="text" id="editClassName" name="name" required maxlength="80" class="form-control">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Jurusan</label>
                    <select id="editClassMajor" name="major_id" required class="form-control">
                        <option value="">-- Pilih Jurusan --</option>
                        <?php foreach ($majors as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-top:14px;margin-bottom:0;">
                    <label>Wali Kelas</label>
                    <select id="editClassHomeroom" name="homeroom_teacher_id" class="form-control">
                        <option value="">- Tidak ada -</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['full_name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalEditClass">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<?php
$importTitle = 'Import Kelas';
$importAction = '/admin/classes/import/preview';
$importFormat = 'Nama Kelas | Jurusan | Tahun Ajaran | Status';
$importNote = 'Kolom wajib: Nama Kelas dan Jurusan. Tahun ajaran kosong memakai tahun ajaran aktif.';
$importTemplateUrl = '/admin/classes/import/template';
require dirname(__DIR__, 1) . '/import/modal.php';
?>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    function editClass(btn) {
        const item = JSON.parse(btn.dataset.item);
        document.getElementById('formEditClass').action = (window.__APP_BASE || '') + '/admin/classes/' + item.id;
        document.getElementById('editClassName').value = item.name;
        document.getElementById('editClassMajor').value = item.major_id || '';
        document.getElementById('editClassHomeroom').value = item.homeroom_teacher_id || '';
        openModal('modalEditClass');
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'classes';
require dirname(__DIR__, 2) . '/layouts/admin.php';
