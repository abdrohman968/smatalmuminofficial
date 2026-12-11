<?php
ob_start();
/**
 * Kategori konten.
 *
 * @var array $categories
 * @var string $csrf
 */

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>

<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
            </span>
            Kategori Konten
        </h1>
        <p>Kategori digunakan untuk mengelompokkan berita dan konten lain.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateCategory">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Kategori Baru
        </button>
    </div>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table table-compact" data-stack>
            <thead>
                <tr>
                    <th style="width:60px;">NO</th>
                    <th>NAMA</th>
                    <th style="width:200px;">SLUG</th>
                    <th style="width:110px;">KONTEN</th>
                    <th style="width:80px;">URUTAN</th>
                    <th style="width:100px; text-align:right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($categories === []): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--ink-500);padding:34px;">
                            Belum ada kategori. Kategori bersifat opsional, tetapi membantu mengelompokkan konten.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $index => $category): ?>
                        <tr>
                            <td class="is-index" data-label="NO"><?= $index + 1 ?></td>
                            <td class="stack-lead" data-label="Nama">
                                <strong style="color:var(--ink-900);"><?= $e((string)$category['name']) ?></strong>
                                <?php if (trim((string)($category['description'] ?? '')) !== ''): ?>
                                    <div style="margin-top:2px;font-size:12px;color:var(--ink-500);"><?= $e((string)$category['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Slug"><code style="font-size:12px;"><?= $e((string)$category['slug']) ?></code></td>
                            <td data-label="Konten"><?= (int)($category['posts_count'] ?? 0) ?></td>
                            <td data-label="Urutan"><?= (int)$category['sort_order'] ?></td>
                            <td class="stack-actions" data-label="Aksi">
                                <div class="row-actions">
                                    <button type="button" class="icon-link" data-tip="Edit kategori" aria-label="Edit kategori"
                                            data-item="<?= $e(json_encode([
                                                'id' => (int)$category['id'],
                                                'name' => (string)$category['name'],
                                                'slug' => (string)$category['slug'],
                                                'description' => (string)($category['description'] ?? ''),
                                                'sort_order' => (int)$category['sort_order'],
                                            ], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                            data-action="editCategory">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    </button>
                                    <form method="post" action="/admin/konten/kategori/<?= (int)$category['id'] ?>/delete"
                                          data-confirm="Hapus kategori ini?"
                                          data-confirm-title="Hapus kategori?"
                                          data-confirm-ok="Ya, hapus">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="icon-link danger" data-tip="Hapus kategori" aria-label="Hapus kategori">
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
</div>

<div id="modalCreateCategory" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Kategori Baru</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateCategory" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/konten/kategori">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="field-label" for="categoryName">Nama kategori</label>
                    <input type="text" id="categoryName" name="name" class="form-control" maxlength="120" required>
                </div>
                <div class="form-group">
                    <label class="field-label" for="categorySlug">Slug</label>
                    <input type="text" id="categorySlug" name="slug" class="form-control" maxlength="120">
                </div>
                <div class="form-group">
                    <label class="field-label" for="categoryDescription">Deskripsi</label>
                    <input type="text" id="categoryDescription" name="description" class="form-control" maxlength="255">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="field-label" for="categoryOrder">Urutan</label>
                    <input type="number" id="categoryOrder" name="sort_order" class="form-control" value="0">
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="min-height:48px;margin-top:18px;">Simpan kategori</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEditCategory" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Kategori</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditCategory" aria-label="Tutup">&times;</button>
        </div>
        <form id="formEditCategory" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="field-label" for="editCategoryName">Nama kategori</label>
                    <input type="text" id="editCategoryName" name="name" class="form-control" maxlength="120" required>
                </div>
                <div class="form-group">
                    <label class="field-label" for="editCategorySlug">Slug</label>
                    <input type="text" id="editCategorySlug" name="slug" class="form-control" maxlength="120">
                </div>
                <div class="form-group">
                    <label class="field-label" for="editCategoryDescription">Deskripsi</label>
                    <input type="text" id="editCategoryDescription" name="description" class="form-control" maxlength="255">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="field-label" for="editCategoryOrder">Urutan</label>
                    <input type="number" id="editCategoryOrder" name="sort_order" class="form-control" value="0">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close="modalEditCategory">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    function editCategory(button) {
        const item = JSON.parse(button.dataset.item);
        const form = document.getElementById('formEditCategory');
        form.action = (window.__APP_BASE || '') + '/admin/konten/kategori/' + item.id;
        document.getElementById('editCategoryName').value = item.name;
        document.getElementById('editCategorySlug').value = item.slug;
        document.getElementById('editCategoryDescription').value = item.description;
        document.getElementById('editCategoryOrder').value = item.sort_order;
        openModal('modalEditCategory');
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'content_categories';
require dirname(__DIR__, 3) . '/layouts/admin.php';
