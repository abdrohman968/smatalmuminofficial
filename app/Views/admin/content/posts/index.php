<?php
ob_start();
/**
 * Daftar konten berdasarkan jenis.
 *
 * @var string $type
 * @var string $typeLabel
 * @var array $pagination
 * @var string $search
 * @var string $statusFilter
 * @var int $categoryFilter
 * @var array $categories
 * @var string $csrf
 */

use App\Core\SchoolProfile;
use App\Support\ContentTypes;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$rows = $pagination['data'] ?? [];
$pageBase = ((int)$pagination['page'] - 1) * (int)$pagination['per_page'];
$queryBase = ['type' => $type, 'search' => $search, 'status' => $statusFilter, 'category' => $categoryFilter > 0 ? $categoryFilter : ''];
$types = ContentTypes::labels();
?>

<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 20H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v1m2 13a2 2 0 0 1-2-2V7m2 13a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
            </span>
            <?= $e($typeLabel) ?>
        </h1>
        <p>Kelola konten <?= $e(mb_strtolower($typeLabel)) ?> yang tampil di website sekolah.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/konten/posts/create?type=<?= $e($type) ?>" class="btn btn-primary">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah <?= $e($typeLabel) ?>
        </a>
    </div>
</div>

<div class="page-actions" style="margin-bottom:16px;gap:6px;">
    <?php foreach ($types as $key => $label): ?>
        <a href="/admin/konten/posts?type=<?= $e($key) ?>"
           class="btn btn-sm <?= $key === $type ? 'btn-primary' : 'btn-outline' ?>">
            <?= $e($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<form method="get" action="/admin/konten/posts" class="filter-card">
    <input type="hidden" name="type" value="<?= $e($type) ?>">
    <div class="filter-grid" style="grid-template-columns:minmax(220px,1fr) 180px 200px auto;">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari judul atau slug..." value="<?= $e($search) ?>" aria-label="Cari konten">
        </div>
        <select name="status" class="form-control" aria-label="Filter status">
            <option value="">Semua status</option>
            <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Terbit</option>
            <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draf</option>
            <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>Arsip</option>
        </select>
        <select name="category" class="form-control" aria-label="Filter kategori">
            <option value="">Semua kategori</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int)$category['id'] ?>" <?= (int)$category['id'] === $categoryFilter ? 'selected' : '' ?>>
                    <?= $e((string)$category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline">Terapkan</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table table-compact" data-stack>
            <thead>
                <tr>
                    <th style="width:60px;">NO</th>
                    <th>JUDUL</th>
                    <th style="width:170px;">KATEGORI</th>
                    <th style="width:110px;">STATUS</th>
                    <th style="width:150px;">TANGGAL</th>
                    <th style="width:170px; text-align:right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--ink-500);padding:34px;">
                            Belum ada <?= $e(mb_strtolower($typeLabel)) ?>. Tambahkan konten pertama untuk mulai mengisi website.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $index => $row): ?>
                        <tr>
                            <td class="is-index" data-label="NO"><?= $pageBase + $index + 1 ?></td>
                            <td class="stack-lead" data-label="Judul">
                                <strong style="color:var(--ink-900);"><?= $e((string)$row['title']) ?></strong>
                                <?php if ((int)($row['is_featured'] ?? 0) === 1): ?>
                                    <span class="badge badge-warning" style="margin-left:6px;">Unggulan</span>
                                <?php endif; ?>
                                <div style="margin-top:2px;font-size:12px;color:var(--ink-500);"><?= $e(ContentTypes::routePrefix($type)) ?>/<?= $e((string)$row['slug']) ?></div>
                            </td>
                            <td data-label="Kategori" style="font-size:12.5px;"><?= $e((string)($row['category_name'] ?? '-')) ?></td>
                            <td data-label="Status">
                                <span class="badge <?= (string)$row['status'] === 'published' ? 'badge-success' : ((string)$row['status'] === 'archived' ? 'badge-neutral' : 'badge-warning') ?>">
                                    <?= (string)$row['status'] === 'published' ? 'Terbit' : ((string)$row['status'] === 'archived' ? 'Arsip' : 'Draf') ?>
                                </span>
                            </td>
                            <td data-label="Tanggal" style="font-size:12px;color:var(--ink-500);">
                                <?= $e(SchoolProfile::formatDate((string)($row['published_at'] ?? $row['created_at'] ?? ''), 'j M Y')) ?>
                            </td>
                            <td class="stack-actions" data-label="Aksi">
                                <div class="row-actions">
                                    <?php if ((string)$row['status'] === 'published'): ?>
                                        <a href="<?= $e(ContentTypes::routePrefix($type) . '/' . (string)$row['slug']) ?>" class="icon-link neutral" target="_blank" rel="noopener" data-tip="Lihat konten" aria-label="Lihat konten">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    <?php endif; ?>
                                    <a href="/admin/konten/posts/<?= (int)$row['id'] ?>/edit" class="icon-link" data-tip="Edit konten" aria-label="Edit konten">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    </a>
                                    <?php $isPublished = (string)$row['status'] === 'published'; ?>
                                    <form method="post" action="/admin/konten/posts/<?= (int)$row['id'] ?>/toggle">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="icon-link neutral" data-tip="<?= $isPublished ? 'Jadikan draf' : 'Terbitkan konten' ?>" aria-label="<?= $isPublished ? 'Jadikan draf' : 'Terbitkan konten' ?>">
                                            <?php if ($isPublished): ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M6.61 6.61A13.5 13.5 0 0 0 2 12s3 8 10 8a9.74 9.74 0 0 0 5.39-1.61"/><path d="m2 2 20 20"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>
                                            <?php else: ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                    <form method="post" action="/admin/konten/posts/<?= (int)$row['id'] ?>/delete"
                                          data-confirm="Hapus konten ini? Tindakan ini tidak dapat dibatalkan."
                                          data-confirm-title="Hapus konten?"
                                          data-confirm-ok="Ya, hapus">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="icon-link danger" data-tip="Hapus konten" aria-label="Hapus konten">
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
            <span>Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['total_pages'] ?> &middot; <?= (int)$pagination['total'] ?> data</span>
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
$activeMenu = 'content_posts';
require dirname(__DIR__, 3) . '/layouts/admin.php';
