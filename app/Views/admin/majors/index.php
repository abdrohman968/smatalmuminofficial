<?php
ob_start();
/**
 * @var array $pagination
 * @var string $search
 * @var string $csrf
 */
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10M6 10h10"/></svg>
            </span>
            Master Jurusan
        </h1>
        <p>Kelola data program keahlian atau jurusan sekolah.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-emerald" data-modal-open="modalImportMaster">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
            Import
        </button>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateMajor">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Jurusan
        </button>
    </div>
</div>

<form method="get" action="/admin/majors" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(260px,2fr) minmax(160px,1fr);">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Masukkan nama jurusan..." aria-label="Cari nama jurusan" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="status" class="filter-select" aria-label="Filter status jurusan">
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
                    <th style="width: 260px;">NAMA JURUSAN</th>
                    <th style="width: 220px;">JUMLAH KELAS</th>
                    <th style="width: 220px;">JUMLAH MAPEL</th>
                    <th style="width:60px; text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/><path d="M22 10v6"/></svg>
                                </span>
                                <h3><?= $search !== '' ? 'Jurusan Tidak Ditemukan' : 'Belum Ada Data Jurusan' ?></h3>
                                <p><?= $search !== '' ? 'Coba gunakan kata kunci lain untuk mencari jurusan.' : 'Tambahkan jurusan / program keahlian baru untuk memulai pengaturan rombel.' ?></p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $m): ?>
                        <?php
                        $majorJson = htmlspecialchars(json_encode([
                            'id' => (int)$m['id'],
                            'name' => $m['name'],
                            'is_active' => (int)$m['is_active'],
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td class="is-index" data-label="NO"><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td class="stack-lead" data-label="Nama Jurusan"><span class="cell-title"><?= htmlspecialchars((string)$m['name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td data-label="Jumlah Kelas"><span class="badge" style="background:#e8efff;color:#2456d8;border-color:#d6e2ff;"><?= (int)$m['classes_count'] ?> Kelas</span></td>
                            <td data-label="Jumlah Mapel"><span class="badge" style="background:#f1e9ff;color:#7c3aed;border-color:#e6d8ff;"><?= (int)$m['subjects_count'] ?> Mapel</span></td>
                            <td class="stack-actions" data-label="Aksi" style="text-align:center;">
                                <div class="menu-wrap">
                                    <button type="button" class="icon-link" aria-label="Menu aksi jurusan" data-action="toggleRowMenu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                    </button>
                                    <div class="menu-pop">
                                        <button type="button" class="menu-item" data-item="<?= $majorJson ?>" data-action="editMajor">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Edit Jurusan
                                        </button>
                                        <form method="post" action="/admin/majors/<?= (int)$m['id'] ?>/delete" data-confirm="Hapus jurusan ini? Jika masih dipakai kelas/mapel/pendaftaran PPDB, penghapusan akan ditolak. Gunakan Nonaktifkan untuk menjaga riwayat." data-confirm-title="Hapus Jurusan?" data-confirm-ok="Hapus Jurusan">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="menu-item danger">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                                Hapus Jurusan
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
                dari <strong><?= $pagination['total'] ?></strong> jurusan
            </span>
            <div class="pagination-links">
                <?php if ($pagination['page'] > 1): ?>
                    <a href="?page=<?= $pagination['page'] - 1 ?>&search=<?= urlencode($search) ?>" class="page-link">&laquo;</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                    <a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>" class="page-link <?= $p === $pagination['page'] ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                    <a href="?page=<?= $pagination['page'] + 1 ?>&search=<?= urlencode($search) ?>" class="page-link">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Jurusan -->
<div id="modalCreateMajor" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Jurusan</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateMajor" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/majors">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <div class="form-group" style="margin-bottom:0;">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Nama Jurusan</label>
                    <input type="text" name="name" required maxlength="120" class="form-control" placeholder="Contoh: Teknik Komputer dan Jaringan">
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="min-height:48px;font-size:14.5px;margin-top:18px;">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Jurusan -->
<div id="modalEditMajor" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Jurusan</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditMajor" aria-label="Tutup">&times;</button>
        </div>
        <form id="formEditMajor" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Jurusan</label>
                    <input type="text" id="editMajorName" name="name" required maxlength="120" class="form-control">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Status</label>
                    <select id="editMajorActive" name="is_active" class="form-control">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalEditMajor">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<?php
$importTitle = 'Import Jurusan';
$importAction = '/admin/majors/import/preview';
$importFormat = 'Kode (opsional) | Nama Jurusan | Status';
$importNote = 'Kolom wajib: Nama Jurusan. Kode kosong dibuat otomatis dari nama.';
$importTemplateUrl = '/admin/majors/import/template';
require dirname(__DIR__, 1) . '/import/modal.php';
?>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    function editMajor(btn) {
        const major = JSON.parse(btn.dataset.item);
        document.getElementById('formEditMajor').action = (window.__APP_BASE || '') + '/admin/majors/' + major.id;
        document.getElementById('editMajorName').value = major.name;
        document.getElementById('editMajorActive').value = String(major.is_active);
        openModal('modalEditMajor');
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'majors';
require dirname(__DIR__, 2) . '/layouts/admin.php';
