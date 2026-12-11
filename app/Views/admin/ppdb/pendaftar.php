<?php
ob_start();
/**
 * Data Pendaftar PPDB: daftar calon siswa, pencarian, filter, detail, identitas.
 *
 * @var array $pagination
 * @var array $counts
 * @var string $search
 * @var string $statusFilter
 * @var string $csrf
 */
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
$queryBase = '&search=' . urlencode($search)
    . '&status=' . urlencode($statusFilter);
$hasFilter = $search !== '' || $statusFilter !== '';
$statusBadge = [
    'pending' => ['Menunggu', 'background:#fef4e2;color:#9a5204;border-color:#f5deb8;'],
    'verified' => ['Terverifikasi', 'background:#e8efff;color:#2f5fe0;border-color:#c3d2fb;'],
    'accepted' => ['Diterima', 'background:#e3f7ee;color:#047857;border-color:#a7e3c8;'],
    'rejected' => ['Ditolak', 'background:#fdecee;color:#be123c;border-color:#f9c4cc;'],
];
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            Data Pendaftar
        </h1>
        <p>Daftar calon siswa dengan identitas lengkap. Klik ikon mata untuk detail.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/ppdb/laporan/excel<?= $statusFilter !== '' ? '?status=' . urlencode($statusFilter) : '' ?>" class="btn btn-emerald">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
            Export Excel
        </a>
    </div>
</div>

<form method="get" action="/admin/ppdb" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(220px,2fr) minmax(150px,1fr);">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari nama, NISN, atau nomor..." aria-label="Cari pendaftar" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="status" class="filter-select" aria-label="Filter status">
            <option value="">Semua Status</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Menunggu</option>
            <option value="verified" <?= $statusFilter === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
            <option value="accepted" <?= $statusFilter === 'accepted' ? 'selected' : '' ?>>Diterima</option>
            <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table" data-stack>
            <thead>
                <tr>
                    <th style="width:64px;">NO</th>
                    <th style="width:150px;">NOMOR</th>
                    <th>NAMA / NISN</th>
                    <th style="width:120px;">LAHIR</th>
                    <th>ORANG TUA</th>
                    <th style="width:126px;">STATUS</th>
                    <th style="width:104px; text-align: right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
                                </span>
                                <h3><?= $hasFilter ? 'Pendaftar Tidak Ditemukan' : 'Belum Ada Pendaftar' ?></h3>
                                <p><?= $hasFilter ? 'Tidak ada pendaftar yang cocok dengan kata kunci atau filter yang dipilih.' : 'Buka periode pendaftaran lalu bagikan halaman publik /ppdb ke calon siswa.' ?></p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $r): ?>
                        <?php [$label, $style] = $statusBadge[$r['status']] ?? ['?', '']; ?>
                        <tr>
                            <td class="is-index" data-label="NO"><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td data-label="Nomor"><span class="cell-title" style="font-size:12.5px;"><?= htmlspecialchars((string)$r['registration_number'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="stack-lead" data-label="Nama / NISN">
                                <span class="cell-title"><?= htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="cell-sub"><?= $r['gender'] === 'M' ? 'Laki-laki' : ($r['gender'] === 'F' ? 'Perempuan' : '-') ?><?= !empty($r['nisn']) ? ' • NISN ' . htmlspecialchars((string)$r['nisn'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                            </td>
                            <td data-label="Lahir"><span class="cell-muted"><?= htmlspecialchars((string)date('d/m/Y', strtotime((string)$r['birth_date'])), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td data-label="Orang Tua">
                                <span class="cell-title" style="font-size:13px;font-weight:600;"><?= htmlspecialchars((string)$r['parent_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="cell-sub"><?= htmlspecialchars((string)$r['parent_phone'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td data-label="Status"><span class="badge" style="<?= $style ?>"><?= $label ?></span></td>
                            <td class="stack-actions" data-label="Aksi">
                                <div class="row-actions">
                                    <a href="/admin/ppdb/<?= (int)$r['id'] ?>" class="icon-link" data-tip="Detail pendaftar" aria-label="Detail">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <form method="post" action="/admin/ppdb/<?= (int)$r['id'] ?>/delete" style="margin:0;display:inline;" data-confirm="Hapus pendaftar ini beserta dokumennya?" data-confirm-title="Hapus Pendaftar?" data-confirm-ok="Hapus">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="redirect_to" value="/admin/ppdb">
                                        <button type="submit" class="icon-link danger" data-tip="Hapus" aria-label="Hapus">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                        </button>
                                    </form>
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
                Menampilkan <strong><?= $pageBase + 1 ?></strong>-<strong><?= min($pagination['total'], $pagination['page'] * $pagination['per_page']) ?></strong>
                dari <strong><?= $pagination['total'] ?></strong> pendaftar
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

<?php
$content = ob_get_clean();
$activeMenu = 'ppdb_pendaftar';
require dirname(__DIR__, 2) . '/layouts/admin.php';
