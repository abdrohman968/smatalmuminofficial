<?php
ob_start();
/**
 * Verifikasi Berkas PPDB: dokumen pendaftar menunggu, kelengkapan, aksi cepat.
 *
 * @var array $pagination
 * @var array $docFields
 * @var array $requiredDocs
 * @var string $search
 * @var string $csrf
 */
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];

// Ikon per jenis dokumen
$docIcons = [
    'kk' => '<rect x="4" y="5" width="16" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M13 10h4M13 14h4M6.5 17c.6-1.2 1.5-2 2.5-2s1.9.8 2.5 2"/>',
    'akta' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/>',
    'ijazah' => '<circle cx="12" cy="9" r="5"/><path d="m8.5 13-1.5 8 5-3 5 3-1.5-8"/>',
    'foto' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
];
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            </span>
            Verifikasi Berkas
        </h1>
        <p>Pemeriksaan dokumen pendaftar yang menunggu. Tandai terverifikasi atau tolak dengan catatan.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/ppdb/seleksi" class="btn btn-primary">Lanjut ke Seleksi</a>
    </div>
</div>

<div class="hint-strip" style="margin-bottom:14px;">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
    <span>
        <b><?= (int)$pagination['total'] ?></b> pendaftar menunggu.
        <?php if ($requiredDocs !== []): ?>
            Dokumen wajib: <b><?= htmlspecialchars(implode(', ', array_intersect_key($docFields, $requiredDocs)), ENT_QUOTES, 'UTF-8') ?></b>.
        <?php else: ?>
            Tidak ada dokumen yang diwajibkan (atur di menu Pengaturan).
        <?php endif; ?>
    </span>
</div>

<form method="get" action="/admin/ppdb/verifikasi" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(220px,2fr);">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari nama, nomor, atau NISN..." aria-label="Cari pendaftar" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        </div>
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
                    <th style="width:200px;">DOKUMEN</th>
                    <th style="width:200px; text-align: right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                </span>
                                <h3>Tidak Ada Berkas Menunggu</h3>
                                <p>Semua pendaftar sudah diverifikasi. Lanjutkan ke menu Seleksi &amp; Kelulusan.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $r): ?>
                        <?php
                        $lacking = [];
                        foreach ($docFields as $field => $label) {
                            if (empty($r['doc_' . $field])) {
                                $lacking[] = $label . (($requiredDocs[$field] ?? false) ? ' (wajib)' : '');
                            }
                        }
                        $docVer = \App\Repositories\PpdbRepository::decodeDocVerification($r['doc_verification'] ?? null);
                        ?>
                        <tr>
                            <td class="is-index" data-label="NO"><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td data-label="Nomor"><span class="cell-title" style="font-size:12.5px;"><?= htmlspecialchars((string)$r['registration_number'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="stack-lead" data-label="Nama">
                                <span class="cell-title"><?= htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="cell-sub"><?= $lacking !== [] ? 'Kurang: ' . htmlspecialchars(implode(', ', $lacking), ENT_QUOTES, 'UTF-8') : 'Berkas lengkap' ?></span>
                            </td>
                            <td data-label="Dokumen">
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <?php foreach ($docFields as $field => $label): ?>
                                        <?php $req = (bool)($requiredDocs[$field] ?? false); ?>
                                        <?php $verStatus = (string)($docVer[$field]['status'] ?? ''); ?>
                                        <?php if (!empty($r['doc_' . $field])): ?>
                                            <a href="/admin/ppdb/docs/<?= htmlspecialchars((string)$r['doc_' . $field], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="ppdb-doc-chip<?= in_array($verStatus, ['valid', 'invalid'], true) ? ' ' . $verStatus : '' ?>" data-tip="<?= $label ?><?= $verStatus !== '' ? ' — ' . ($verStatus === 'valid' ? 'valid' : 'tidak valid') : '' ?>" aria-label="Lihat <?= $label ?>">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $docIcons[$field] ?? $docIcons['akta'] ?></svg>
                                            </a>
                                        <?php else: ?>
                                            <span class="ppdb-doc-chip missing<?= $req ? ' req' : '' ?>" data-tip="<?= $label ?> kosong<?= $req ? ' (wajib)' : '' ?>">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $docIcons[$field] ?? $docIcons['akta'] ?></svg>
                                            </span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="stack-actions" data-label="Aksi">
                                <div class="row-actions" style="justify-content:flex-end;">
                                    <form method="post" action="/admin/ppdb/<?= (int)$r['id'] ?>/status" style="margin:0;display:inline;">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="status" value="verified">
                                        <input type="hidden" name="redirect_to" value="/admin/ppdb/verifikasi">
                                        <button type="submit" class="btn btn-emerald btn-sm" data-confirm="Tandai berkas <?= htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8') ?> sebagai terverifikasi?" data-confirm-title="Verifikasi Berkas" data-confirm-ok="Verifikasi">Terverifikasi</button>
                                    </form>
                                    <a href="/admin/ppdb/<?= (int)$r['id'] ?>" class="icon-link" data-tip="Detail &amp; tolak dengan catatan" aria-label="Detail">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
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
                <?php $qs = '&search=' . urlencode($search); ?>
                <?php if ($pagination['page'] > 1): ?><a href="?page=<?= $pagination['page'] - 1 ?><?= $qs ?>" class="page-link">&laquo;</a><?php endif; ?>
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                    <a href="?page=<?= $p ?><?= $qs ?>" class="page-link <?= $p === $pagination['page'] ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pagination['page'] < $pagination['total_pages']): ?><a href="?page=<?= $pagination['page'] + 1 ?><?= $qs ?>" class="page-link">&raquo;</a><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'ppdb_verifikasi';
require dirname(__DIR__, 2) . '/layouts/admin.php';
