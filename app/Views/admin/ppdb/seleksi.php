<?php
ob_start();
/**
 * Seleksi & Kelulusan PPDB: penetapan hasil penerimaan.
 *
 * @var array $pagination
 * @var string $search
 * @var string $statusFilter
 * @var string $csrf
 */
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
$queryBase = '&search=' . urlencode((string)($search ?? '')) . '&status=' . urlencode((string)($statusFilter ?? ''));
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
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/><path d="M21 12a9 9 0 1 1-6.2-8.6"/></svg>
            </span>
            Seleksi &amp; Kelulusan
        </h1>
        <p>Tetapkan hasil seleksi calon siswa. Terima membuat akun login otomatis.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/ppdb/laporan/excel" class="btn btn-emerald">Export Excel</a>
        <a href="/admin/ppdb/verifikasi" class="btn btn-secondary">Kembali ke Verifikasi</a>
    </div>
</div>

<form method="get" action="/admin/ppdb/seleksi" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(260px,2fr) minmax(160px,1fr);">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari nama, nomor, atau NISN..." aria-label="Cari pendaftar" value="<?= htmlspecialchars((string)($search ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="status" class="filter-select" aria-label="Filter status seleksi">
            <option value="">Semua Status</option>
            <option value="verified" <?= ($statusFilter ?? '') === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
            <option value="accepted" <?= ($statusFilter ?? '') === 'accepted' ? 'selected' : '' ?>>Diterima</option>
            <option value="rejected" <?= ($statusFilter ?? '') === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
            <option value="pending" <?= ($statusFilter ?? '') === 'pending' ? 'selected' : '' ?>>Menunggu</option>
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
                    <th>NAMA</th>
                    <th style="width:126px;">STATUS</th>
                    <th style="width:215px; text-align: right;">PENETAPAN</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/><path d="M21 12a9 9 0 1 1-6.2-8.6"/></svg>
                                </span>
                                <h3>Belum Ada Pendaftar</h3>
                                <p>Hasil seleksi muncul di sini setelah ada pendaftar.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $r): ?>
                        <?php [$label, $style] = $statusBadge[$r['status']] ?? ['?', '']; ?>
                        <tr>
                            <td class="is-index" data-label="NO"><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td data-label="Nomor"><span class="cell-title" style="font-size:12.5px;"><?= htmlspecialchars((string)$r['registration_number'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="stack-lead" data-label="Nama">
                                <span class="cell-title"><?= htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($r['nisn'])): ?><span class="cell-sub">NISN <?= htmlspecialchars((string)$r['nisn'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                            </td>
                            <td data-label="Status"><span class="badge" style="<?= $style ?>"><?= $label ?></span></td>
                            <td class="stack-actions" data-label="Penetapan">
                                <div class="row-actions" style="justify-content:flex-end;">
                                    <?php if ($r['status'] === 'accepted'): ?>
                                        <span class="cell-muted" style="font-size:12px;">Akun siswa dibuat</span>
                                    <?php elseif ($r['status'] === 'rejected'): ?>
                                        <form method="post" action="/admin/ppdb/<?= (int)$r['id'] ?>/status" style="margin:0;display:inline;">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="status" value="verified">
                                            <input type="hidden" name="redirect_to" value="/admin/ppdb/seleksi">
                                            <button type="submit" class="btn btn-secondary btn-sm">Batalkan Ditolak</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="/admin/ppdb/<?= (int)$r['id'] ?>/accept" style="margin:0;display:inline;" data-confirm="Terima <?= htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8') ?> sebagai siswa baru? Akun login otomatis dibuat." data-confirm-title="Terima sebagai Siswa" data-confirm-ok="Terima">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="redirect_to" value="/admin/ppdb/seleksi">
                                            <button type="submit" class="btn btn-emerald btn-sm">Terima</button>
                                        </form>
                                        <a href="/admin/ppdb/<?= (int)$r['id'] ?>" class="icon-link" data-tip="Tolak dengan catatan" aria-label="Tolak">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    <?php endif; ?>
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
            <span class="muted">Menampilkan <strong><?= $pageBase + 1 ?></strong>-<strong><?= min($pagination['total'], $pagination['page'] * $pagination['per_page']) ?></strong> dari <strong><?= $pagination['total'] ?></strong> pendaftar</span>
            <div class="pagination-links">
                <?php if ($pagination['page'] > 1): ?><a href="?page=<?= $pagination['page'] - 1 ?><?= $queryBase ?>" class="page-link">&laquo;</a><?php endif; ?>
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                    <a href="?page=<?= $p ?><?= $queryBase ?>" class="page-link <?= $p === $pagination['page'] ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pagination['page'] < $pagination['total_pages']): ?><a href="?page=<?= $pagination['page'] + 1 ?><?= $queryBase ?>" class="page-link">&raquo;</a><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'ppdb_seleksi';
require dirname(__DIR__, 2) . '/layouts/admin.php';
