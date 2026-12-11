<?php
ob_start();
/**
 * Daftar pesan kontak.
 *
 * @var array $pagination
 * @var string $statusFilter
 * @var string $search
 * @var array $counts
 * @var string $csrf
 */

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$fmtDate = static function (?string $value): string {
    $value = trim((string)$value);
    if ($value === '' || str_starts_with($value, '0000-00-00')) {
        return '&mdash;';
    }
    $ts = strtotime($value);

    return $ts !== false ? date('d M Y, H:i', $ts) : $e($value);
};
$rows = $pagination['data'] ?? [];
$queryBase = ['status' => $statusFilter, 'search' => $search];
$statusBadge = static function (string $status): string {
    return match ($status) {
        'new' => 'badge-info',
        'archived' => 'badge-neutral',
        default => 'badge-success',
    };
};
$statusLabel = static function (string $status): string {
    return match ($status) {
        'new' => 'Baru',
        'archived' => 'Arsip',
        default => 'Dibaca',
    };
};
?>

<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </span>
            Pesan Kontak
        </h1>
        <p>Pesan yang dikirim melalui formulir kontak website. Total <?= (int)($counts['total'] ?? 0) ?> pesan, <?= (int)($counts['new'] ?? 0) ?> belum dibaca.</p>
    </div>
</div>

<form method="get" action="/admin/konten/pesan" class="filter-card">
    <div class="filter-grid" style="grid-template-columns:minmax(240px,1fr) 200px 200px auto;">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari nama, email, subjek, atau isi pesan..." value="<?= $e($search) ?>" aria-label="Cari pesan">
        </div>
        <select name="status" class="form-control" aria-label="Filter status">
            <option value="">Semua status</option>
            <option value="new" <?= $statusFilter === 'new' ? 'selected' : '' ?>>Baru</option>
            <option value="read" <?= $statusFilter === 'read' ? 'selected' : '' ?>>Dibaca</option>
            <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>Arsip</option>
        </select>
        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;font-size:12px;color:var(--ink-500);">
            <span class="badge badge-info">Baru <?= (int)($counts['new'] ?? 0) ?></span>
            <span class="badge badge-success">Dibaca <?= (int)($counts['read'] ?? 0) ?></span>
            <span class="badge badge-neutral">Arsip <?= (int)($counts['archived'] ?? 0) ?></span>
        </div>
        <button type="submit" class="btn btn-outline">Terapkan</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table table-compact" data-stack>
            <thead>
                <tr>
                    <th style="width:60px;">NO</th>
                    <th>PENGIRIM</th>
                    <th>SUBJEK</th>
                    <th style="width:110px;">STATUS</th>
                    <th style="width:150px;">DITERIMA</th>
                    <th style="width:100px; text-align:right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--ink-500);padding:34px;">
                            Belum ada pesan yang cocok dengan filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $index => $message): ?>
                        <tr>
                            <td class="is-index" data-label="NO"><?= ((int)$pagination['page'] - 1) * (int)$pagination['per_page'] + $index + 1 ?></td>
                            <td class="stack-lead" data-label="Pengirim">
                                <strong style="color:var(--ink-900);"><?= $e((string)$message['name']) ?></strong>
                                <div style="margin-top:2px;font-size:12px;color:var(--ink-500);">
                                    <?= $e((string)($message['email'] ?? '')) ?>
                                    <?php if (trim((string)($message['phone'] ?? '')) !== ''): ?>
                                        &middot; <?= $e((string)$message['phone']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Subjek">
                                <a href="/admin/konten/pesan/<?= (int)$message['id'] ?>" style="font-weight:600;color:var(--ink-900);text-decoration:none;">
                                    <?= $e((string)$message['subject']) ?>
                                </a>
                            </td>
                            <td data-label="Status"><span class="badge <?= $statusBadge((string)$message['status']) ?>"><?= $e($statusLabel((string)$message['status'])) ?></span></td>
                            <td data-label="Diterima" style="font-size:12px;color:var(--ink-500);"><?= $fmtDate((string)$message['created_at']) ?></td>
                            <td class="stack-actions" data-label="Aksi">
                                <div class="row-actions">
                                    <a href="/admin/konten/pesan/<?= (int)$message['id'] ?>" class="icon-link" data-tip="Buka pesan" aria-label="Buka pesan">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <form method="post" action="/admin/konten/pesan/<?= (int)$message['id'] ?>/delete"
                                          data-confirm="Hapus pesan ini secara permanen?"
                                          data-confirm-title="Hapus pesan?"
                                          data-confirm-ok="Ya, hapus">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="icon-link danger" data-tip="Hapus pesan" aria-label="Hapus pesan">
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

    <?php if ((int)($pagination['total_pages'] ?? 0) > 1): ?>
        <div class="table-footer">
            <span>Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['total_pages'] ?> &middot; <?= (int)$pagination['total'] ?> pesan</span>
            <div class="pagination-links">
                <?php if ((int)$pagination['page'] > 1): ?>
                    <a class="page-link" href="?<?= $e(http_build_query(array_merge($queryBase, ['page' => (int)$pagination['page'] - 1]))) ?>">&laquo;</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= (int)$pagination['total_pages']; $p++): ?>
                    <a class="page-link <?= $p === (int)$pagination['page'] ? 'active' : '' ?>" href="?<?= $e(http_build_query(array_merge($queryBase, ['page' => $p]))) ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ((int)$pagination['page'] < (int)$pagination['total_pages']): ?>
                    <a class="page-link" href="?<?= $e(http_build_query(array_merge($queryBase, ['page' => (int)$pagination['page'] + 1]))) ?>">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'content_messages';
require dirname(__DIR__, 3) . '/layouts/admin.php';
